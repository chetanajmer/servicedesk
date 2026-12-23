@php
    $scopeName = $department?->name ?? 'All departments';
    $query = fn (array $extra = []) => array_filter([...request()->only(['period', 'from', 'to', 'department']), ...$extra], fn ($v) => $v !== null && $v !== '');
    $sortLink = function (string $column, string $label, string $align = 'right') use ($sort, $direction, $query) {
        $active = $sort === $column;
        $next = $active && $direction === 'desc' ? 'asc' : 'desc';
        $arrow = $active ? ($direction === 'desc' ? '↓' : '↑') : '';
        $url = route('reports.index', $query(['sort' => $column, 'direction' => $next]));

        return '<a href="'.e($url).'" class="inline-flex items-center gap-1 hover:text-slate-900 '.($active ? 'text-slate-900' : '').'">'.e($label).'<span class="w-2">'.$arrow.'</span></a>';
    };
    $slaBadge = fn (?int $sla) => match (true) {
        $sla === null => 'text-slate-400',
        $sla >= 85 => 'bg-green-50 text-[#006c10] ring-green-600/20',
        $sla >= 60 => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        default => 'bg-red-50 text-red-700 ring-red-600/20',
    };
    $topPeople = $people->where('resolved', '>', 0)->sortByDesc('resolved')->take(8);
@endphp

<x-layouts.app title="Reports">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Reports</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $scopeName }} · {{ $period['label'] }} ({{ $period['days'] }} {{ str('day')->plural($period['days']) }})</p>
        </div>
    </div>

    @include('reports.partials.filters', [
        'exports' => [
            'People performance' => route('reports.export', ['type' => 'people', ...$query()]),
            'Ticket-level detail' => route('reports.export', ['type' => 'tickets', ...$query()]),
        ] + (auth()->user()->isAdmin() ? ['Department summary' => route('reports.export', ['type' => 'departments', ...$query()])] : []),
    ])

    {{-- KPIs --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Tickets received" :value="$summary['received']" icon="inbox" tone="indigo"
                     :delta="$summary['received'] - $previous['received']" :up-is-good="null" delta-label="vs previous period" />
        <x-stat-card label="Tickets cleared" :value="$summary['resolved']" icon="check-circle" tone="emerald"
                     :delta="$summary['resolved'] - $previous['resolved']" :up-is-good="true" delta-label="vs previous period" />
        <x-stat-card label="Active right now" :value="$summary['active']" icon="arrow-path" tone="sky"
                     :hint="$summary['unassigned'].' unassigned · '.$summary['overdue'].' overdue'" />
        <x-stat-card label="SLA met" :value="$summary['sla'] === null ? '—' : $summary['sla'].'%'" icon="clock" :tone="$summary['sla'] !== null && $summary['sla'] < 60 ? 'red' : 'emerald'"
                     hint="Cleared within the priority's deadline" />
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <div class="card flex items-center justify-between gap-4 px-5 py-4">
            <div><p class="text-sm text-slate-500">Avg. first response</p><p class="text-xs text-slate-400">Raised → first public reply</p></div>
            <x-duration :minutes="$summary['first_response']" class="text-xl font-semibold text-slate-900" />
        </div>
        <div class="card flex items-center justify-between gap-4 px-5 py-4">
            <div><p class="text-sm text-slate-500">Avg. resolution time</p><p class="text-xs text-slate-400">Raised → resolved</p></div>
            <x-duration :minutes="$summary['resolution']" class="text-xl font-semibold text-slate-900" />
        </div>
        <div class="card flex items-center justify-between gap-4 px-5 py-4">
            <div><p class="text-sm text-slate-500">Reopened</p><p class="text-xs text-slate-400">Came back after being cleared</p></div>
            <span class="text-xl font-semibold text-slate-900">{{ $summary['reopened'] }}</span>
        </div>
    </div>

    {{-- Trend + top performers --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Received vs cleared</h2>
                    <p class="text-xs text-slate-500">Tickets per {{ $trend['weekly'] ? 'week' : 'day' }}</p>
                </div>
            </div>
            <div class="px-5 py-4">
                <x-charts.line :labels="$trend['labels']" :dates="$trend['dates']" caption="Tickets received and cleared over the period"
                               :series="[
                                   ['name' => 'Received', 'color' => '#257de0', 'values' => $trend['series']['Received']],
                                   ['name' => 'Cleared', 'color' => '#008a17', 'values' => $trend['series']['Cleared']],
                               ]" />
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Top performers</h2>
                    <p class="text-xs text-slate-500">Tickets cleared in the period</p>
                </div>
            </div>
            <div class="px-5 py-5">
                <x-charts.hbar color="#008a17" empty="Nobody has cleared a ticket in this period yet." :rows="$topPeople->map(fn ($row) => [
                    'label' => $row['user']->name,
                    'value' => $row['resolved'],
                    'tip' => ($row['sla'] === null ? 'SLA —' : 'SLA met '.$row['sla'].'%').' · '.$row['active'].' active now',
                    'href' => route('reports.people', [$row['user'], ...$query()]),
                ])->values()->all()" />
            </div>
        </section>
    </div>

    {{-- Departments --}}
    @if ($departmentRows->isNotEmpty())
        <section class="card mt-6 overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">By department</h2>
                    <p class="text-xs text-slate-500">Click a department to see its team</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/60">
                        <tr>
                            <th class="table-th">Department</th>
                            <th class="table-th text-right">Staff</th>
                            <th class="table-th text-right">Received</th>
                            <th class="table-th text-right">Cleared</th>
                            <th class="table-th text-right">Active</th>
                            <th class="table-th text-right">Unassigned</th>
                            <th class="table-th text-right">Overdue</th>
                            <th class="table-th text-right">SLA met</th>
                            <th class="table-th text-right">First response</th>
                            <th class="table-th text-right">Resolution</th>
                            <th class="table-th text-right">Reopened</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                        @foreach ($departmentRows as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="table-td"><a href="{{ route('reports.index', $query(['department' => $row['department']->id])) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $row['department']->name }}</a></td>
                                <td class="table-td text-right">{{ $row['staff'] }}</td>
                                <td class="table-td text-right">{{ $row['received'] }}</td>
                                <td class="table-td text-right font-semibold text-slate-900">{{ $row['resolved'] }}</td>
                                <td class="table-td text-right">{{ $row['active'] }}</td>
                                <td class="table-td text-right">{{ $row['unassigned'] }}</td>
                                <td @class(['table-td text-right', 'font-semibold text-red-600' => $row['overdue'] > 0])>{{ $row['overdue'] }}</td>
                                <td class="table-td text-right">@if ($row['sla'] === null)<span class="text-slate-400">—</span>@else<x-badge :color="$slaBadge($row['sla'])">{{ $row['sla'] }}%</x-badge>@endif</td>
                                <td class="table-td text-right"><x-duration :minutes="$row['first_response']" /></td>
                                <td class="table-td text-right"><x-duration :minutes="$row['resolution']" /></td>
                                <td class="table-td text-right">{{ $row['reopened'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- People leaderboard --}}
    <section class="card mt-6 overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="card-title">Team performance</h2>
                <p class="text-xs text-slate-500">Who handled what in the period · click a column to sort, a name for details</p>
            </div>
        </div>
        @if ($people->isEmpty())
            <x-empty-state icon="users" title="No team members yet" description="Add department heads and executives under Users to see their performance here." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/60">
                        <tr>
                            <th class="table-th">{!! $sortLink('name', 'Person', 'left') !!}</th>
                            <th class="table-th text-right" title="Tickets assigned to them in the period">{!! $sortLink('assigned', 'Assigned') !!}</th>
                            <th class="table-th text-right" title="Tickets they resolved in the period">{!! $sortLink('resolved', 'Cleared') !!}</th>
                            <th class="table-th text-right" title="Open tickets on them right now">{!! $sortLink('active', 'Active') !!}</th>
                            <th class="table-th text-right" title="Their open tickets past the deadline">{!! $sortLink('overdue', 'Overdue') !!}</th>
                            <th class="table-th text-right" title="Share of their cleared tickets resolved on time">{!! $sortLink('sla', 'SLA met') !!}</th>
                            <th class="table-th text-right" title="Average time from assignment to resolution">{!! $sortLink('handling', 'Avg. handling') !!}</th>
                            <th class="table-th text-right" title="Average time from assignment to first public reply">{!! $sortLink('first_response', 'First response') !!}</th>
                            <th class="table-th text-right" title="Replies and notes they posted">{!! $sortLink('replies', 'Replies') !!}</th>
                            <th class="table-th text-right" title="Tickets they cleared that were reopened">{!! $sortLink('reopened', 'Reopened') !!}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                        @foreach ($people as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="table-td max-w-60">
                                    <a href="{{ route('reports.people', [$row['user'], ...$query()]) }}" class="group flex items-center gap-3">
                                        <x-avatar :user="$row['user']" />
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-slate-900 group-hover:text-indigo-600">{{ $row['user']->name }}</span>
                                            <span class="block truncate text-xs text-slate-500">{{ $row['user']->role->label() }}{{ $row['user']->department ? ' · '.$row['user']->department->name : '' }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="table-td text-right">{{ $row['assigned'] }}</td>
                                <td class="table-td text-right text-base font-semibold text-slate-900">{{ $row['resolved'] }}</td>
                                <td class="table-td text-right">{{ $row['active'] }}</td>
                                <td @class(['table-td text-right', 'font-semibold text-red-600' => $row['overdue'] > 0])>{{ $row['overdue'] }}</td>
                                <td class="table-td text-right">@if ($row['sla'] === null)<span class="text-slate-400">—</span>@else<x-badge :color="$slaBadge($row['sla'])">{{ $row['sla'] }}%</x-badge>@endif</td>
                                <td class="table-td text-right"><x-duration :minutes="$row['handling']" /></td>
                                <td class="table-td text-right"><x-duration :minutes="$row['first_response']" /></td>
                                <td class="table-td text-right">{{ $row['replies'] }}</td>
                                <td @class(['table-td text-right', 'font-semibold text-amber-700' => $row['reopened'] > 0])>{{ $row['reopened'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Priority & category --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="card overflow-hidden">
            <div class="card-header"><h2 class="card-title">By priority</h2></div>
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50/60">
                    <tr><th class="table-th">Priority</th><th class="table-th text-right">Received</th><th class="table-th text-right">Cleared</th><th class="table-th text-right">SLA met</th><th class="table-th text-right">Avg. resolution</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100 tabular-nums">
                    @foreach ($priorities as $row)
                        <tr>
                            <td class="table-td"><x-priority-badge :priority="$row['priority']" /> <span class="ml-1 text-xs text-slate-400">{{ $row['priority']->slaHours() }}h SLA</span></td>
                            <td class="table-td text-right">{{ $row['received'] }}</td>
                            <td class="table-td text-right font-semibold text-slate-900">{{ $row['resolved'] }}</td>
                            <td class="table-td text-right">@if ($row['sla'] === null)<span class="text-slate-400">—</span>@else<x-badge :color="$slaBadge($row['sla'])">{{ $row['sla'] }}%</x-badge>@endif</td>
                            <td class="table-td text-right"><x-duration :minutes="$row['resolution']" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="card overflow-hidden">
            <div class="card-header"><h2 class="card-title">By category</h2></div>
            @if ($categories->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-slate-500">No tickets in this period.</p>
            @else
                <div class="max-h-80 overflow-y-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="sticky top-0 bg-slate-50">
                            <tr><th class="table-th">Category</th><th class="table-th text-right">Received</th><th class="table-th text-right">Cleared</th><th class="table-th text-right">Avg. resolution</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 tabular-nums">
                            @foreach ($categories as $row)
                                <tr>
                                    <td class="table-td">{{ $row['label'] }} @if ($row['department'] && ! $department)<span class="ml-1 text-xs text-slate-400">{{ $row['department'] }}</span>@endif</td>
                                    <td class="table-td text-right">{{ $row['received'] }}</td>
                                    <td class="table-td text-right font-semibold text-slate-900">{{ $row['resolved'] }}</td>
                                    <td class="table-td text-right"><x-duration :minutes="$row['resolution']" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <details class="card mt-6 p-5 text-sm text-slate-600">
        <summary class="cursor-pointer font-medium text-slate-900">How are these numbers calculated?</summary>
        <dl class="mt-4 grid gap-x-8 gap-y-3 md:grid-cols-2">
            <div><dt class="font-medium text-slate-900">Received</dt><dd>Tickets raised during the period.</dd></div>
            <div><dt class="font-medium text-slate-900">Cleared</dt><dd>Tickets resolved during the period. Credit goes to the person who marked it resolved (or the staff member who closed it).</dd></div>
            <div><dt class="font-medium text-slate-900">Assigned</dt><dd>Tickets currently assigned to the person, where the assignment happened in the period. Reassigned tickets count for the new owner.</dd></div>
            <div><dt class="font-medium text-slate-900">Active / Overdue / Unassigned</dt><dd>Right now, regardless of the period.</dd></div>
            <div><dt class="font-medium text-slate-900">SLA met</dt><dd>Share of cleared tickets resolved before their deadline (Critical 4h, High 8h, Medium 24h, Low 72h).</dd></div>
            <div><dt class="font-medium text-slate-900">First response</dt><dd>Department: raised → first public reply by staff. Person: assigned → first public reply.</dd></div>
            <div><dt class="font-medium text-slate-900">Resolution / Handling</dt><dd>Resolution: raised → resolved. Handling (per person): assigned → resolved.</dd></div>
            <div><dt class="font-medium text-slate-900">Reopened</dt><dd>Times a cleared ticket was reopened during the period, charged to whoever cleared it.</dd></div>
        </dl>
    </details>
</x-layouts.app>
