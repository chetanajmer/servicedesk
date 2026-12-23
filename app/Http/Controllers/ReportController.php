<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketComment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Performance reporting by department and by person.
 *
 * Metric definitions (also shown on the page):
 *  - Received:        tickets raised in the period.
 *  - Cleared:         tickets resolved in the period (credited to `resolved_by`).
 *  - Assigned:        tickets whose current assignment to the person happened in the period.
 *  - SLA met:         share of cleared tickets resolved before their due time.
 *  - First response:  time from creation (department) / assignment (person) to the first public staff reply.
 *  - Resolution:      creation → resolution (department); Handling time: assignment → resolution (person).
 *  - Reopened:        reopen events in the period on tickets the person/department had cleared.
 */
class ReportController extends Controller
{
    public const PRESETS = [
        '7d' => 'Last 7 days',
        '30d' => 'Last 30 days',
        '90d' => 'Last 90 days',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'this_year' => 'This year',
        'custom' => 'Custom range',
    ];

    /** Leaderboard columns that can be sorted on. */
    private const SORTABLE = ['name', 'assigned', 'resolved', 'active', 'overdue', 'sla', 'handling', 'first_response', 'replies', 'reopened'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $period = $this->period($request);
        $departmentId = $this->departmentScope($request);
        $data = $this->gather($departmentId, $period['from'], $period['to']);

        $previous = $this->previousPeriodCounts($departmentId, $period['from'], $period['to']);

        $people = $this->people($departmentId, $data);
        [$sort, $direction] = $this->sorting($request);
        $people = $people->sortBy(
            fn (array $row) => $sort === 'name' ? mb_strtolower($row['user']->name) : ($row[$sort] ?? -1),
            SORT_REGULAR,
            $direction === 'desc',
        )->values();

        return view('reports.index', [
            'period' => $period,
            'departmentId' => $departmentId,
            'departments' => $user->isAdmin() ? Department::orderBy('name')->get() : collect(),
            'department' => $departmentId ? Department::find($departmentId) : null,
            'summary' => $this->summarize($data['created'], $data['resolved'], $data['active'], $data['reopens']->count()),
            'previous' => $previous,
            'trend' => $this->trend($period['from'], $period['to'], [
                'Received' => $data['created']->pluck('created_at'),
                'Cleared' => $data['resolved']->pluck('resolved_at'),
            ]),
            'departmentRows' => $departmentId ? collect() : $this->departmentRows($data),
            'people' => $people,
            'sort' => $sort,
            'direction' => $direction,
            'categories' => $this->categoryRows($data),
            'priorities' => $this->priorityRows($data),
        ]);
    }

    public function show(Request $request, User $person): View
    {
        abort_unless($this->canViewPerson($request->user(), $person), 403);

        $period = $this->period($request);
        [$from, $to] = [$period['from'], $period['to']];

        $resolved = Ticket::where('resolved_by', $person->id)
            ->whereBetween('resolved_at', [$from, $to])
            ->with(['department', 'category', 'requester'])
            ->latest('resolved_at')
            ->get();
        $assigned = Ticket::where('assigned_to', $person->id)->whereBetween('assigned_at', [$from, $to])->get();
        $active = Ticket::where('assigned_to', $person->id)->active()->with(['department', 'requester'])->orderBy('due_at')->get();
        $replies = TicketComment::where('user_id', $person->id)->whereBetween('created_at', [$from, $to])->count();
        $reopens = $this->reopens(null, $from, $to);

        $row = $this->personRow($person, $resolved, $assigned, $active, $reopens, collect([$person->id => $replies]));

        return view('reports.show', [
            'person' => $person->load('department'),
            'period' => $period,
            'row' => $row,
            'trend' => $this->trend($from, $to, [
                'Assigned' => $assigned->pluck('assigned_at'),
                'Cleared' => $resolved->pluck('resolved_at'),
            ]),
            'resolved' => $resolved,
            'active' => $active,
            'byPriority' => collect(TicketPriority::cases())->reverse()->values()->map(fn (TicketPriority $p) => [
                'label' => $p->label(),
                'value' => $resolved->where('priority', $p)->count(),
            ])->all(),
            'byCategory' => $resolved->groupBy(fn (Ticket $t) => $t->category?->name ?? 'Uncategorised')
                ->map(fn (Collection $group, string $label) => ['label' => $label, 'value' => $group->count()])
                ->sortByDesc('value')->take(6)->values()->all(),
            'canSeeTeam' => $request->user()->isAdmin() || $request->user()->isDepartmentHead(),
        ]);
    }

    /**
     * CSV downloads: departments, people, or a ticket-level detail list (optionally for one person).
     */
    public function export(Request $request, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['departments', 'people', 'tickets'], true), 404);

        $period = $this->period($request);
        [$from, $to] = [$period['from'], $period['to']];
        $person = $request->filled('person') ? User::findOrFail($request->integer('person')) : null;

        if ($person) {
            abort_unless($this->canViewPerson($request->user(), $person), 403);
        } else {
            abort_unless($request->user()->isAdmin() || $request->user()->isDepartmentHead(), 403);
        }

        $departmentId = $person ? null : $this->departmentScope($request);
        $filename = sprintf('%s-%s-to-%s.csv', $person ? str($person->name)->slug().'-tickets' : $type, $from->toDateString(), $to->toDateString());

        [$headers, $rows] = match ($type) {
            'departments' => $this->departmentCsv($this->gather($departmentId, $from, $to)),
            'people' => $this->peopleCsv($this->people($departmentId, $this->gather($departmentId, $from, $to))),
            'tickets' => $this->ticketCsv($departmentId, $from, $to, $person),
        };

        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens it correctly
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{from: CarbonImmutable, to: CarbonImmutable, preset: string, label: string, days: int}
     */
    private function period(Request $request): array
    {
        $preset = array_key_exists((string) $request->query('period'), self::PRESETS) ? (string) $request->query('period') : '30d';
        $today = CarbonImmutable::today();
        $parse = fn (?string $value, CarbonImmutable $fallback) => rescue(fn () => CarbonImmutable::parse((string) $value), $fallback, report: false);

        [$from, $to] = match ($preset) {
            '7d' => [$today->subDays(6), $today],
            '90d' => [$today->subDays(89), $today],
            'this_month' => [$today->startOfMonth(), $today],
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            'this_year' => [$today->startOfYear(), $today],
            'custom' => [$parse($request->query('from'), $today->subDays(29)), $parse($request->query('to'), $today)],
            default => [$today->subDays(29), $today],
        };

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $from = $from->startOfDay();
        $to = $to->endOfDay();

        return [
            'from' => $from,
            'to' => $to,
            'preset' => $preset,
            'label' => $from->format('j M Y').' – '.$to->format('j M Y'),
            'days' => (int) $from->diffInDays($to) + 1,
        ];
    }

    /** Heads always report on their own department; admins may pick one or see all. */
    private function departmentScope(Request $request): ?int
    {
        $user = $request->user();

        if ($user->isDepartmentHead()) {
            return $user->department_id;
        }

        return $request->integer('department') ?: null;
    }

    private function canViewPerson(User $viewer, User $person): bool
    {
        return $viewer->isAdmin()
            || $viewer->id === $person->id
            || ($viewer->isDepartmentHead() && $viewer->department_id === $person->department_id);
    }

    /**
     * Load everything the overview needs in a handful of queries.
     *
     * @return array{created: Collection<int, Ticket>, resolved: Collection<int, Ticket>, assigned: Collection<int, Ticket>, active: Collection<int, Ticket>, reopens: Collection<int, TicketActivity>, replies: Collection<int, int>}
     */
    private function gather(?int $departmentId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $scope = fn (): Builder => Ticket::query()->when($departmentId, fn (Builder $q) => $q->where('department_id', $departmentId));

        return [
            'created' => $scope()->whereBetween('created_at', [$from, $to])
                ->get(['id', 'department_id', 'category_id', 'priority', 'created_at', 'first_response_at']),
            'resolved' => $scope()->whereBetween('resolved_at', [$from, $to])
                ->get(['id', 'department_id', 'category_id', 'priority', 'created_at', 'assigned_at', 'resolved_at', 'due_at', 'resolved_by']),
            'assigned' => $scope()->whereBetween('assigned_at', [$from, $to])->whereNotNull('assigned_to')
                ->get(['id', 'department_id', 'assigned_to', 'assigned_at', 'first_response_at']),
            'active' => $scope()->active()->get(['id', 'department_id', 'assigned_to', 'due_at', 'status']),
            'reopens' => $this->reopens($departmentId, $from, $to),
            'replies' => TicketComment::query()
                ->whereBetween('created_at', [$from, $to])
                ->when($departmentId, fn (Builder $q) => $q->whereHas('ticket', fn (Builder $t) => $t->where('department_id', $departmentId)))
                ->selectRaw('user_id, count(*) as total')->groupBy('user_id')->pluck('total', 'user_id'),
        ];
    }

    /**
     * @return Collection<int, TicketActivity>
     */
    private function reopens(?int $departmentId, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return TicketActivity::query()
            ->where('action', 'reopened')
            ->whereBetween('created_at', [$from, $to])
            ->when($departmentId, fn (Builder $q) => $q->whereHas('ticket', fn (Builder $t) => $t->where('department_id', $departmentId)))
            ->with('ticket:id,department_id,resolved_by')
            ->get(['id', 'ticket_id']);
    }

    /**
     * @return array{received: int, resolved: int}
     */
    private function previousPeriodCounts(?int $departmentId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $length = (int) $from->diffInDays($to) + 1;
        $prevFrom = $from->subDays($length);
        $prevTo = $from->subSecond();
        $scope = fn (): Builder => Ticket::query()->when($departmentId, fn (Builder $q) => $q->where('department_id', $departmentId));

        return [
            'received' => $scope()->whereBetween('created_at', [$prevFrom, $prevTo])->count(),
            'resolved' => $scope()->whereBetween('resolved_at', [$prevFrom, $prevTo])->count(),
        ];
    }

    /**
     * @param  Collection<int, Ticket>  $created
     * @param  Collection<int, Ticket>  $resolved
     * @param  Collection<int, Ticket>  $active
     * @return array<string, int|float|null>
     */
    private function summarize(Collection $created, Collection $resolved, Collection $active, int $reopened): array
    {
        return [
            'received' => $created->count(),
            'resolved' => $resolved->count(),
            'active' => $active->count(),
            'unassigned' => $active->whereNull('assigned_to')->count(),
            'overdue' => $active->filter(fn (Ticket $t) => $t->due_at?->isPast())->count(),
            'sla' => $this->slaPercent($resolved),
            'first_response' => $this->avgMinutes($created, fn (Ticket $t) => $t->created_at, fn (Ticket $t) => $t->first_response_at),
            'resolution' => $this->avgMinutes($resolved, fn (Ticket $t) => $t->created_at, fn (Ticket $t) => $t->resolved_at),
            'reopened' => $reopened,
        ];
    }

    /**
     * @param  array<string, Collection>  $data
     * @return Collection<int, array<string, mixed>>
     */
    private function departmentRows(array $data): Collection
    {
        $staff = User::whereIn('role', [Role::DepartmentHead->value, Role::Executive->value])
            ->active()->selectRaw('department_id, count(*) as total')->groupBy('department_id')->pluck('total', 'department_id');

        return Department::orderBy('name')->get()->map(fn (Department $department) => [
            'department' => $department,
            'staff' => (int) ($staff[$department->id] ?? 0),
            ...$this->summarize(
                $data['created']->where('department_id', $department->id),
                $data['resolved']->where('department_id', $department->id),
                $data['active']->where('department_id', $department->id),
                $data['reopens']->filter(fn (TicketActivity $a) => (int) $a->ticket?->department_id === $department->id)->count(),
            ),
        ]);
    }

    /**
     * Everyone who works tickets in scope, plus anyone who cleared or was assigned one.
     *
     * @param  array<string, Collection>  $data
     * @return Collection<int, array<string, mixed>>
     */
    private function people(?int $departmentId, array $data): Collection
    {
        $involved = $data['resolved']->pluck('resolved_by')
            ->merge($data['assigned']->pluck('assigned_to'))
            ->merge($data['active']->pluck('assigned_to'))
            ->filter()->unique();

        $users = User::query()
            ->with('department')
            ->where(function (Builder $q) use ($departmentId, $involved): void {
                $q->where(function (Builder $q) use ($departmentId): void {
                    $q->active()
                        ->whereIn('role', [Role::DepartmentHead->value, Role::Executive->value])
                        ->when($departmentId, fn (Builder $q) => $q->where('department_id', $departmentId));
                })->orWhereIn('id', $involved);
            })
            ->get();

        return $users->map(fn (User $person) => $this->personRow(
            $person,
            $data['resolved']->where('resolved_by', $person->id),
            $data['assigned']->where('assigned_to', $person->id),
            $data['active']->where('assigned_to', $person->id),
            $data['reopens'],
            $data['replies'],
        ));
    }

    /**
     * @param  Collection<int, Ticket>  $resolved  Tickets this person cleared in the period.
     * @param  Collection<int, Ticket>  $assigned  Tickets assigned to this person in the period.
     * @param  Collection<int, Ticket>  $active  Tickets currently open on this person.
     * @param  Collection<int, TicketActivity>  $reopens
     * @param  Collection<int, int>  $replies  Reply counts keyed by user id.
     * @return array<string, mixed>
     */
    private function personRow(User $person, Collection $resolved, Collection $assigned, Collection $active, Collection $reopens, Collection $replies): array
    {
        return [
            'user' => $person,
            'assigned' => $assigned->count(),
            'resolved' => $resolved->count(),
            'active' => $active->count(),
            'overdue' => $active->filter(fn (Ticket $t) => $t->due_at?->isPast())->count(),
            'sla' => $this->slaPercent($resolved),
            'handling' => $this->avgMinutes($resolved, fn (Ticket $t) => $t->assigned_at ?? $t->created_at, fn (Ticket $t) => $t->resolved_at),
            'first_response' => $this->avgMinutes($assigned, fn (Ticket $t) => $t->assigned_at, fn (Ticket $t) => $t->first_response_at),
            'replies' => (int) ($replies[$person->id] ?? 0),
            'reopened' => $reopens->filter(fn (TicketActivity $a) => (int) $a->ticket?->resolved_by === $person->id)->count(),
        ];
    }

    /**
     * @param  array<string, Collection>  $data
     * @return Collection<int, array<string, mixed>>
     */
    private function categoryRows(array $data): Collection
    {
        $ids = $data['created']->pluck('category_id')->merge($data['resolved']->pluck('category_id'))->unique();
        $categories = Category::with('department:id,code')->whereIn('id', $ids->filter())->get()->keyBy('id');

        return $ids->map(function ($id) use ($data, $categories) {
            $resolved = $data['resolved']->where('category_id', $id);

            return [
                'label' => $id ? ($categories[$id]->name ?? 'Deleted category') : 'Uncategorised',
                'department' => $id ? ($categories[$id]->department->code ?? '') : '',
                'received' => $data['created']->where('category_id', $id)->count(),
                'resolved' => $resolved->count(),
                'resolution' => $this->avgMinutes($resolved, fn (Ticket $t) => $t->created_at, fn (Ticket $t) => $t->resolved_at),
            ];
        })->sortByDesc('received')->values();
    }

    /**
     * @param  array<string, Collection>  $data
     * @return Collection<int, array<string, mixed>>
     */
    private function priorityRows(array $data): Collection
    {
        return collect(TicketPriority::cases())->reverse()->values()->map(function (TicketPriority $priority) use ($data) {
            $resolved = $data['resolved']->where('priority', $priority);

            return [
                'priority' => $priority,
                'received' => $data['created']->where('priority', $priority)->count(),
                'resolved' => $resolved->count(),
                'sla' => $this->slaPercent($resolved),
                'resolution' => $this->avgMinutes($resolved, fn (Ticket $t) => $t->created_at, fn (Ticket $t) => $t->resolved_at),
            ];
        });
    }

    /**
     * Bucket dates per day (≤ 62 days) or per week, one series per name.
     *
     * @param  array<string, Collection<int, CarbonInterface|null>>  $series
     * @return array{labels: array<int, string>, dates: array<int, string>, series: array<string, array<int, int>>, weekly: bool}
     */
    private function trend(CarbonImmutable $from, CarbonImmutable $to, array $series): array
    {
        $weekly = $from->diffInDays($to) > 62;
        $key = fn (CarbonInterface $d) => $weekly ? $d->toImmutable()->startOfWeek()->toDateString() : $d->toDateString();

        $buckets = [];
        for ($cursor = $weekly ? $from->startOfWeek() : $from->startOfDay(); $cursor->lte($to); $cursor = $weekly ? $cursor->addWeek() : $cursor->addDay()) {
            $buckets[$cursor->toDateString()] = $cursor;
        }

        $result = [
            'labels' => array_values(array_map(fn ($d) => $d->format('j M'), $buckets)),
            'dates' => array_values(array_map(fn ($d) => $weekly ? 'Week of '.$d->format('j M Y') : $d->format('D, j M Y'), $buckets)),
            'series' => [],
            'weekly' => $weekly,
        ];

        foreach ($series as $name => $dates) {
            $counts = array_fill_keys(array_keys($buckets), 0);
            foreach ($dates->filter() as $date) {
                $k = $key($date);
                if (isset($counts[$k])) {
                    $counts[$k]++;
                }
            }
            $result['series'][$name] = array_values($counts);
        }

        return $result;
    }

    /**
     * @param  Collection<int, Ticket>  $resolved
     */
    private function slaPercent(Collection $resolved): ?int
    {
        $measured = $resolved->filter(fn (Ticket $t) => $t->due_at !== null);

        return $measured->isEmpty() ? null : (int) round($measured->filter(fn (Ticket $t) => $t->resolved_at->lte($t->due_at))->count() / $measured->count() * 100);
    }

    /**
     * Average minutes between two timestamps (negative gaps count as zero); null if nothing to measure.
     *
     * @param  Collection<int, Ticket>  $tickets
     * @param  \Closure(Ticket): ?CarbonInterface  $start
     * @param  \Closure(Ticket): ?CarbonInterface  $end
     */
    private function avgMinutes(Collection $tickets, \Closure $start, \Closure $end): ?float
    {
        $values = $tickets
            ->filter(fn (Ticket $t) => $start($t) !== null && $end($t) !== null)
            ->map(fn (Ticket $t) => max(0, $start($t)->diffInMinutes($end($t), false)));

        return $values->isEmpty() ? null : round($values->avg(), 1);
    }

    /**
     * @param  array<string, Collection>  $data
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>}
     */
    private function departmentCsv(array $data): array
    {
        $rows = $this->departmentRows($data)->map(fn (array $r) => [
            $r['department']->name, $r['department']->code, $r['staff'], $r['received'], $r['resolved'], $r['active'],
            $r['unassigned'], $r['overdue'], $r['sla'] ?? '', $this->hours($r['first_response']), $this->hours($r['resolution']), $r['reopened'],
        ]);

        return [['Department', 'Code', 'Staff', 'Received', 'Cleared', 'Active now', 'Unassigned now', 'Overdue now', 'SLA met %', 'Avg first response (h)', 'Avg resolution (h)', 'Reopened'], $rows->all()];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $people
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>}
     */
    private function peopleCsv(Collection $people): array
    {
        $rows = $people->sortByDesc('resolved')->map(fn (array $r) => [
            $r['user']->name, $r['user']->email, $r['user']->department?->name ?? '', $r['user']->role->label(),
            $r['assigned'], $r['resolved'], $r['active'], $r['overdue'], $r['sla'] ?? '',
            $this->hours($r['handling']), $this->hours($r['first_response']), $r['replies'], $r['reopened'],
        ]);

        return [['Name', 'Email', 'Department', 'Role', 'Assigned', 'Cleared', 'Active now', 'Overdue now', 'SLA met %', 'Avg handling (h)', 'Avg first response (h)', 'Replies', 'Reopened'], $rows->values()->all()];
    }

    /**
     * @return array{0: array<int, string>, 1: iterable<int, array<int, mixed>>}
     */
    private function ticketCsv(?int $departmentId, CarbonImmutable $from, CarbonImmutable $to, ?User $person): array
    {
        $tickets = Ticket::query()
            ->with(['department', 'category', 'requester', 'assignee', 'resolver'])
            ->when($departmentId, fn (Builder $q) => $q->where('department_id', $departmentId))
            ->when($person, fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('resolved_by', $person->id)->orWhere('assigned_to', $person->id)))
            ->where(fn (Builder $q) => $q->whereBetween('created_at', [$from, $to])->orWhereBetween('resolved_at', [$from, $to]))
            ->orderBy('id')
            ->lazy();

        $format = fn (?CarbonInterface $d) => $d?->format('Y-m-d H:i') ?? '';

        $rows = $tickets->map(fn (Ticket $t) => [
            $t->ticket_number, $t->subject, $t->department->name, $t->category?->name ?? '', $t->priority->label(), $t->status->label(),
            $t->requester->name, $t->assignee?->name ?? '', $t->resolver?->name ?? '',
            $format($t->created_at), $format($t->assigned_at), $format($t->first_response_at), $format($t->resolved_at), $format($t->closed_at), $format($t->due_at),
            match ($t->metSla()) {
                true => 'Yes', false => 'No', null => ''
            },
            $t->first_response_at ? $this->hours(max(0, $t->created_at->diffInMinutes($t->first_response_at, false))) : '',
            $t->resolved_at ? $this->hours(max(0, $t->created_at->diffInMinutes($t->resolved_at, false))) : '',
            $t->reopen_count,
        ]);

        return [[
            'Ticket', 'Subject', 'Department', 'Category', 'Priority', 'Status', 'Requester', 'Assigned to', 'Cleared by',
            'Created', 'Assigned', 'First response', 'Resolved', 'Closed', 'Due', 'SLA met', 'First response (h)', 'Resolution (h)', 'Reopened',
        ], $rows];
    }

    private function hours(?float $minutes): string
    {
        return $minutes === null ? '' : (string) round($minutes / 60, 2);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function sorting(Request $request): array
    {
        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? (string) $request->query('sort') : 'resolved';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        return [$sort, $direction];
    }
}
