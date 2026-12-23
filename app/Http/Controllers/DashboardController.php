<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Selectable reporting windows, in days. */
    public const RANGES = [7, 30, 90];

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $days = in_array($request->integer('range'), self::RANGES, true) ? $request->integer('range') : 30;
        $from = CarbonImmutable::today()->subDays($days - 1);

        $mine = fn (): Builder => Ticket::where('requester_id', $user->id);

        $data = [
            'days' => $days,
            'myStats' => [
                'open' => $mine()->active()->count(),
                'awaiting' => $mine()->whereIn('status', [TicketStatus::Open])->count(),
                'resolved' => $mine()->whereIn('status', [TicketStatus::Resolved, TicketStatus::Closed])->count(),
                'total' => $mine()->count(),
            ],
            'myStatus' => $this->statusBreakdown($mine),
            'myRecent' => $mine()->with(['department', 'assignee'])->latest()->limit(6)->get(),
            'quickDepartments' => $user->isStaff() ? collect() : Department::active()->orderBy('name')->get(),
        ];

        if ($user->isStaff()) {
            $data = [...$data, ...$this->staffData($user, $from, $days)];
        }

        return view('dashboard', $data);
    }

    /**
     * Queue statistics and chart series for the tickets a staff member is responsible for.
     *
     * @return array<string, mixed>
     */
    private function staffData(User $user, CarbonImmutable $from, int $days): array
    {
        $scope = fn (): Builder => Ticket::query()
            ->when($user->isDepartmentHead(), fn (Builder $q) => $q->where('department_id', $user->department_id))
            ->when($user->isExecutive(), fn (Builder $q) => $q->where('assigned_to', $user->id));

        $previousFrom = $from->subDays($days);

        $createdNow = $scope()->where('created_at', '>=', $from)->count();
        $resolvedNow = $scope()->where('resolved_at', '>=', $from)->count();
        $resolvedBefore = $scope()->whereBetween('resolved_at', [$previousFrom, $from])->count();

        $resolvedTickets = $scope()->where('resolved_at', '>=', $from)->get(['created_at', 'resolved_at', 'due_at']);
        $assignedTickets = $scope()->where('created_at', '>=', $from)->whereNotNull('assigned_at')->get(['created_at', 'assigned_at']);

        $priorityCounts = $scope()->active()->selectRaw('priority, count(*) as total')->groupBy('priority')->pluck('total', 'priority');

        $trend = $this->trend($scope, $from, $days);

        $data = [
            'kpis' => [
                'active' => $scope()->active()->count(),
                'unassigned' => $scope()->active()->whereNull('assigned_to')->count(),
                'overdue' => $scope()->overdue()->count(),
                'created' => $createdNow,
                'resolved' => $resolvedNow,
                'resolvedDelta' => $resolvedNow - $resolvedBefore,
            ],
            'trend' => $trend,
            'sla' => [
                'resolved' => $resolvedTickets->count(),
                'met' => $resolvedTickets->filter(fn (Ticket $t) => $t->due_at === null || $t->resolved_at->lte($t->due_at))->count(),
                'avgResolutionHours' => $resolvedTickets->isEmpty() ? null : $resolvedTickets->avg(fn (Ticket $t) => $t->created_at->diffInMinutes($t->resolved_at)) / 60,
                'avgAssignMinutes' => $assignedTickets->isEmpty() ? null : $assignedTickets->avg(fn (Ticket $t) => $t->created_at->diffInMinutes($t->assigned_at)),
            ],
            'statusBreakdown' => $this->statusBreakdown($scope),
            'priorityBreakdown' => collect(TicketPriority::cases())->reverse()->values()->map(fn (TicketPriority $p) => [
                'priority' => $p,
                'count' => (int) ($priorityCounts[$p->value] ?? 0),
            ]),
            'categoryBreakdown' => $this->categoryBreakdown($scope, $from),
            'queue' => $scope()->active()
                ->with(['department', 'requester', 'assignee'])
                ->orderByRaw("case priority when 'critical' then 0 when 'high' then 1 when 'medium' then 2 else 3 end")
                ->oldest()
                ->limit(6)
                ->get(),
        ];

        if ($user->isDepartmentHead()) {
            $data['workload'] = User::assignableIn($user->department_id)
                ->withCount(['assignedTickets as active_count' => fn (Builder $q) => $q->active()])
                ->withCount(['assignedTickets as overdue_count' => fn (Builder $q) => $q->overdue()])
                ->withCount(['assignedTickets as resolved_count' => fn (Builder $q) => $q->where('resolved_at', '>=', $from)])
                ->orderByDesc('active_count')
                ->orderBy('name')
                ->get();
        }

        if ($user->isAdmin()) {
            $data['departments'] = Department::query()
                ->withCount(['tickets as active_count' => fn (Builder $q) => $q->active()])
                ->withCount(['tickets as overdue_count' => fn (Builder $q) => $q->overdue()])
                ->withCount(['tickets as unassigned_count' => fn (Builder $q) => $q->active()->whereNull('assigned_to')])
                ->withCount(['tickets as created_count' => fn (Builder $q) => $q->where('created_at', '>=', $from)])
                ->orderByDesc('active_count')
                ->orderBy('name')
                ->get();
        }

        return $data;
    }

    /**
     * Tickets created and resolved per day over the window.
     *
     * @param  \Closure(): Builder<Ticket>  $scope
     * @return array{labels: array<int, string>, dates: array<int, string>, created: array<int, int>, resolved: array<int, int>}
     */
    private function trend(\Closure $scope, CarbonImmutable $from, int $days): array
    {
        $created = $scope()->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, count(*) as total')->groupBy('day')->pluck('total', 'day');
        $resolved = $scope()->where('resolved_at', '>=', $from)
            ->selectRaw('DATE(resolved_at) as day, count(*) as total')->groupBy('day')->pluck('total', 'day');

        $trend = ['labels' => [], 'dates' => [], 'created' => [], 'resolved' => []];

        for ($i = 0; $i < $days; $i++) {
            $day = $from->addDays($i);
            $key = $day->toDateString();
            $trend['dates'][] = $day->format('D, j M');
            $trend['labels'][] = $day->format('j M');
            $trend['created'][] = (int) ($created[$key] ?? 0);
            $trend['resolved'][] = (int) ($resolved[$key] ?? 0);
        }

        return $trend;
    }

    /**
     * @param  \Closure(): Builder<Ticket>  $scope
     * @return Collection<int, array{status: TicketStatus, count: int}>
     */
    private function statusBreakdown(\Closure $scope): Collection
    {
        $counts = $scope()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(TicketStatus::cases())->map(fn (TicketStatus $s) => [
            'status' => $s,
            'count' => (int) ($counts[$s->value] ?? 0),
        ]);
    }

    /**
     * Top categories of tickets raised in the window; the long tail folds into "Other".
     *
     * @param  \Closure(): Builder<Ticket>  $scope
     * @return Collection<int, array{label: string, value: int}>
     */
    private function categoryBreakdown(\Closure $scope, CarbonImmutable $from): Collection
    {
        $counts = $scope()->where('created_at', '>=', $from)
            ->selectRaw('category_id, count(*) as total')->groupBy('category_id')
            ->orderByDesc('total')->pluck('total', 'category_id');

        $names = Category::whereIn('id', $counts->keys()->filter())->pluck('name', 'id');

        $rows = $counts->map(fn ($total, $categoryId) => [
            'label' => $names[$categoryId] ?? 'Uncategorised',
            'value' => (int) $total,
        ])->values();

        if ($rows->count() > 6) {
            $rows = $rows->take(5)->push(['label' => 'Other', 'value' => $rows->slice(5)->sum('value')]);
        }

        return $rows;
    }
}
