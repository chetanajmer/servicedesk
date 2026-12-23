<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    /**
     * Available list views and who may use them.
     *
     * @return array<string, string>
     */
    private function viewsFor(User $user): array
    {
        $views = ['mine' => 'My Requests'];

        if ($user->isExecutive() || $user->isDepartmentHead()) {
            $views['assigned'] = 'Assigned to Me';
        }

        if ($user->isDepartmentHead()) {
            $views['department'] = 'Department Queue';
            $views['unassigned'] = 'Unassigned';
        }

        if ($user->isAdmin()) {
            $views['all'] = 'All Tickets';
            $views['unassigned'] = 'Unassigned';
        }

        return $views;
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $views = $this->viewsFor($user);
        $view = array_key_exists((string) $request->query('view'), $views)
            ? (string) $request->query('view')
            : match (true) {
                $user->isAdmin() => 'all',
                $user->isDepartmentHead() => 'department',
                $user->isExecutive() => 'assigned',
                default => 'mine',
            };

        $tickets = Ticket::query()
            ->visibleTo($user)
            ->with(['department', 'category', 'requester', 'assignee'])
            ->when($view === 'mine', fn (Builder $q) => $q->where('requester_id', $user->id))
            ->when($view === 'assigned', fn (Builder $q) => $q->where('assigned_to', $user->id))
            ->when($view === 'department', fn (Builder $q) => $q->where('department_id', $user->department_id))
            ->when($view === 'unassigned', fn (Builder $q) => $q->whereNull('assigned_to')->active()
                ->when($user->isDepartmentHead(), fn (Builder $q) => $q->where('department_id', $user->department_id)))
            ->when($request->filled('search'), function (Builder $q) use ($request): void {
                $term = '%'.$request->string('search')->trim().'%';
                $q->where(fn (Builder $q) => $q->where('subject', 'like', $term)->orWhere('ticket_number', 'like', $term));
            })
            ->when($request->query('status') === 'active', fn (Builder $q) => $q->active())
            ->when(TicketStatus::tryFrom((string) $request->query('status')), fn (Builder $q, TicketStatus $s) => $q->where('status', $s))
            ->when(TicketPriority::tryFrom((string) $request->query('priority')), fn (Builder $q, TicketPriority $p) => $q->where('priority', $p))
            ->when($request->integer('department'), fn (Builder $q, int $id) => $q->where('department_id', $id))
            ->when($request->boolean('overdue'), fn (Builder $q) => $q->overdue())
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('tickets.index', [
            'tickets' => $tickets,
            'views' => $views,
            'currentView' => $view,
            'departments' => $user->isAdmin() || $view === 'mine' ? Department::orderBy('name')->get() : collect(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Ticket::class);

        $departments = Department::active()
            ->with(['categories' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('tickets.create', ['departments' => $departments]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $user = $request->user();

        $ticket = DB::transaction(function () use ($request, $user): Ticket {
            $ticket = Ticket::create([
                ...$request->safe()->only(['subject', 'description', 'department_id', 'category_id', 'priority']),
                'status' => TicketStatus::Open,
                'requester_id' => $user->id,
            ]);

            TicketAttachment::storeFor($ticket, $request->file('attachments', []), $user);
            $ticket->logActivity('created', 'created the ticket', $user);

            return $ticket;
        });

        $ticket->notifyUsers(
            $ticket->department->heads()->get(),
            'New ticket in '.$ticket->department->name,
            "{$user->name} raised a new {$ticket->priority->label()} priority ticket that needs to be assigned.",
            'new_ticket',
        );

        return redirect()->route('tickets.show', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} has been created. The {$ticket->department->name} team has been notified.");
    }

    public function show(Request $request, Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $user = $request->user();
        $canSeeInternal = $user->can('viewInternalNotes', $ticket);

        $ticket->load([
            'department', 'category', 'requester.department', 'assignee', 'assigner',
            'attachments' => fn ($q) => $q->whereNull('ticket_comment_id'),
            'activities.user',
        ]);

        $comments = $ticket->comments()
            ->with(['user', 'attachments'])
            ->when(! $canSeeInternal, fn ($q) => $q->where('is_internal', false))
            ->get();

        $canManage = $user->can('manage', $ticket);

        return view('tickets.show', [
            'ticket' => $ticket,
            'comments' => $comments,
            'canManage' => $canManage,
            'canWork' => $user->can('work', $ticket),
            'canSeeInternal' => $canSeeInternal,
            'assignees' => $canManage ? User::assignableIn($ticket->department_id)->orderBy('name')->get() : collect(),
            'departments' => $canManage ? Department::active()->orderBy('name')->get() : collect(),
            'categories' => $canManage ? Category::where('department_id', $ticket->department_id)->where('is_active', true)->orderBy('name')->get() : collect(),
        ]);
    }

    /**
     * Update priority, category or transfer the ticket to another department (department head / admin).
     */
    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('manage', $ticket);

        $transferred = $request->integer('department_id') !== $ticket->department_id;

        $data = $request->validate([
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'department_id' => ['required', Rule::exists('departments', 'id')->where('is_active', true)],
            'category_id' => [Rule::excludeIf($transferred), 'nullable', Rule::exists('categories', 'id')->where('department_id', $ticket->department_id)],
        ]);

        $changes = [];

        if ($data['priority'] !== $ticket->priority->value) {
            $new = TicketPriority::from($data['priority']);
            $changes[] = "changed priority from {$ticket->priority->label()} to {$new->label()}";
            $ticket->priority = $new;
            $ticket->due_at = $ticket->created_at->copy()->addHours($new->slaHours());
        }

        if ($transferred) {
            $from = $ticket->department->name;
            $ticket->department_id = $data['department_id'];
            $ticket->category_id = null;
            $ticket->assigned_to = null;
            $ticket->assigned_by = null;
            $ticket->assigned_at = null;

            if ($ticket->status->isActive()) {
                $ticket->status = TicketStatus::Open;
            }

            $ticket->load('department');
            $changes[] = "transferred the ticket from {$from} to {$ticket->department->name}";
        } elseif ((int) ($data['category_id'] ?? 0) !== (int) $ticket->category_id) {
            $ticket->category_id = $data['category_id'] ?? null;
            $changes[] = 'changed the category to '.($ticket->category()->value('name') ?? 'none');
        }

        if ($changes === []) {
            return back()->with('info', 'Nothing was changed.');
        }

        $ticket->save();

        foreach ($changes as $change) {
            $ticket->logActivity('updated', $change);
        }

        if ($transferred) {
            $ticket->notifyUsers(
                $ticket->department->heads()->get(),
                'Ticket transferred to '.$ticket->department->name,
                "{$request->user()->name} transferred this ticket to your department. It needs to be assigned.",
                'new_ticket',
            );
        }

        return back()->with('success', 'Ticket details updated.');
    }
}
