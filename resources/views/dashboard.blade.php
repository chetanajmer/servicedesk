@php
    use App\Enums\TicketStatus;

    $user = auth()->user();
    $isStaff = isset($kpis);
    $queueView = $user->isAdmin() ? 'all' : ($user->isDepartmentHead() ? 'department' : 'assigned');

    $statusParts = fn ($breakdown, ?string $view) => $breakdown->map(fn ($row) => [
        'label' => $row['status']->label(),
        'value' => $row['count'],
        'color' => $row['status']->chartColor(),
        'ink' => in_array($row['status'], [TicketStatus::OnHold, TicketStatus::Closed], true) ? '#0b0b0b' : '#ffffff',
        'href' => route('tickets.index', ['view' => $view, 'status' => $row['status']->value]),
    ])->all();

    $duration = function (?float $minutes): string {
        if ($minutes === null) {
            return '—';
        }
        if ($minutes < 60) {
            return round($minutes).'m';
        }
        if ($minutes < 60 * 24) {
            return floor($minutes / 60).'h '.str_pad((string) round(fmod($minutes, 60)), 2, '0', STR_PAD_LEFT).'m';
        }

        return round($minutes / 60 / 24, 1).' days';
    };
@endphp

<x-layouts.app title="Dashboard">
    {{-- Header --}}
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">{{ now()->format('l, j F Y') }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ strtok($user->name, ' ') }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                @if ($user->isAdmin())
                    Organisation-wide overview of every department's queue.
                @elseif ($user->isDepartmentHead())
                    Here's how the {{ $user->department->name }} queue is doing.
                @elseif ($user->isExecutive())
                    Here's your workload and the tickets assigned to you.
                @else
                    Need help with something? Raise a ticket and the right team will pick it up.
                @endif
            </p>
        </div>

        @if ($isStaff)
            <nav class="inline-flex rounded-lg bg-white p-1 shadow-sm ring-1 ring-slate-900/5" aria-label="Reporting period">
                @foreach (\App\Http\Controllers\DashboardController::RANGES as $range)
                    <a href="{{ route('dashboard', ['range' => $range]) }}"
                       @class([
                           'rounded-md px-3 py-1.5 text-sm font-medium transition',
                           'bg-indigo-600 text-white shadow-sm' => $range === $days,
                           'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => $range !== $days,
                       ])
                       @if ($range === $days) aria-current="page" @endif>Last {{ $range }} days</a>
                @endforeach
            </nav>
        @endif
    </div>

    @if ($isStaff)
        {{-- KPI tiles --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Active tickets" :value="$kpis['active']" icon="inbox" tone="indigo"
                         :href="route('tickets.index', ['view' => $queueView, 'status' => 'active'])"
                         :hint="'+'.number_format($kpis['created']).' new in '.$days.'d'" :spark="array_slice($trend['created'], -14)" />
            @if ($user->isExecutive())
                <x-stat-card label="In progress" :value="$statusBreakdown->firstWhere('status', TicketStatus::InProgress)['count']" icon="arrow-path" tone="amber"
                             :href="route('tickets.index', ['view' => 'assigned', 'status' => 'in_progress'])" hint="Tickets you're actively working" />
            @else
                <x-stat-card label="Awaiting assignment" :value="$kpis['unassigned']" icon="user-plus" tone="amber"
                             :href="route('tickets.index', ['view' => 'unassigned'])" :hint="$kpis['unassigned'] ? 'Needs a team member' : 'Everything is assigned'" />
            @endif
            <x-stat-card label="Overdue" :value="$kpis['overdue']" icon="clock" tone="red"
                         :href="route('tickets.index', ['view' => $queueView, 'overdue' => 1])" :hint="$kpis['overdue'] ? 'Past their SLA deadline' : 'No SLA breaches'" />
            <x-stat-card label="Resolved" :value="$kpis['resolved']" icon="check-circle" tone="emerald"
                         :delta="$kpis['resolvedDelta']" :up-is-good="true" :delta-label="'vs prior '.$days.'d'" :spark="array_slice($trend['resolved'], -14)" />
        </div>

        {{-- Trend + status mix --}}
        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            <section class="card xl:col-span-2">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Ticket volume</h2>
                        <p class="text-xs text-slate-500">Tickets created vs resolved per day · last {{ $days }} days</p>
                    </div>
                </div>
                <div class="px-5 py-4">
                    <x-charts.line
                        :labels="$trend['labels']"
                        :dates="$trend['dates']"
                        :caption="'Tickets created and resolved per day, last '.$days.' days'"
                        :series="[
                            ['name' => 'Created', 'color' => '#257de0', 'values' => $trend['created']],
                            ['name' => 'Resolved', 'color' => '#008a17', 'values' => $trend['resolved']],
                        ]" />
                </div>
            </section>

            <section class="card flex flex-col">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Status mix</h2>
                        <p class="text-xs text-slate-500">All {{ number_format($statusBreakdown->sum('count')) }} tickets in your scope</p>
                    </div>
                </div>
                @php
                    $activeTotal = $statusBreakdown->filter(fn ($row) => $row['status']->isActive())->sum('count');
                    $doneTotal = $statusBreakdown->sum('count') - $activeTotal;
                @endphp
                <div class="grid grid-cols-2 divide-x divide-slate-100 border-b border-slate-100">
                    <div class="px-5 py-4">
                        <p class="text-xs text-slate-500">Still active</p>
                        <p class="mt-0.5 text-2xl font-semibold text-slate-900">{{ number_format($activeTotal) }}</p>
                    </div>
                    <div class="px-5 py-4">
                        <p class="text-xs text-slate-500">Resolved or closed</p>
                        <p class="mt-0.5 text-2xl font-semibold text-slate-900">{{ number_format($doneTotal) }}</p>
                    </div>
                </div>
                <div class="px-5 py-5">
                    <x-charts.segmented :parts="$statusParts($statusBreakdown, $queueView)" />
                    <p class="mt-4 text-xs text-slate-400">Click a status to see those tickets.</p>
                </div>
            </section>
        </div>

        {{-- SLA · priority · categories --}}
        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">SLA performance</h2>
                        <p class="text-xs text-slate-500">Tickets resolved in the last {{ $days }} days</p>
                    </div>
                </div>
                <div class="space-y-5 px-5 py-5">
                    @if ($sla['resolved'] === 0)
                        <p class="py-4 text-center text-sm text-slate-500">No tickets resolved in this period yet.</p>
                    @else
                        @php
                            $slaPct = round($sla['met'] / $sla['resolved'] * 100);
                            [$slaFill, $slaTrack, $slaIcon, $slaText, $slaInk] = match (true) {
                                $slaPct >= 85 => ['#0aac23', 'bg-green-100', 'check-circle', 'On target', 'text-[#006c10]'],
                                $slaPct >= 60 => ['#fbb315', 'bg-amber-100', 'exclamation', 'At risk', 'text-amber-800'],
                                default => ['#dc3c3d', 'bg-red-100', 'exclamation', 'Breaching', 'text-red-700'],
                            };
                        @endphp
                        <div>
                            <div class="flex items-end justify-between">
                                <p class="text-4xl font-semibold tracking-tight text-slate-900">{{ $slaPct }}<span class="text-2xl text-slate-400">%</span></p>
                                <span class="inline-flex items-center gap-1 text-xs font-semibold {{ $slaInk }}"><x-icon :name="$slaIcon" class="size-4" /> {{ $slaText }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">{{ $sla['met'] }} of {{ $sla['resolved'] }} resolved within their SLA</p>
                            <div class="mt-3 h-2 overflow-hidden rounded-full {{ $slaTrack }}" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $slaPct }}" aria-label="SLA compliance">
                                <div class="h-full rounded-full" style="width: {{ $slaPct }}%; background-color: {{ $slaFill }}"></div>
                            </div>
                        </div>
                    @endif
                    <dl class="grid grid-cols-2 gap-3 border-t border-slate-100 pt-4">
                        <div class="rounded-lg bg-slate-50 px-3 py-2.5">
                            <dt class="text-xs text-slate-500">Avg. resolution time</dt>
                            <dd class="mt-0.5 text-lg font-semibold text-slate-900">{{ $duration($sla['avgResolutionHours'] !== null ? $sla['avgResolutionHours'] * 60 : null) }}</dd>
                        </div>
                        <div class="rounded-lg bg-slate-50 px-3 py-2.5">
                            <dt class="text-xs text-slate-500">Avg. time to assign</dt>
                            <dd class="mt-0.5 text-lg font-semibold text-slate-900">{{ $duration($sla['avgAssignMinutes']) }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Active by priority</h2>
                        <p class="text-xs text-slate-500">Open work, most urgent first</p>
                    </div>
                </div>
                <div class="px-5 py-5">
                    <x-charts.hbar empty="No active tickets." :rows="$priorityBreakdown->map(fn ($row) => [
                        'label' => $row['priority']->label(),
                        'value' => $row['count'],
                        'tip' => 'SLA '.$row['priority']->slaHours().'h',
                        'href' => route('tickets.index', ['view' => $queueView, 'status' => 'active', 'priority' => $row['priority']->value]),
                    ])->all()" />
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Top categories</h2>
                        <p class="text-xs text-slate-500">Tickets raised in the last {{ $days }} days</p>
                    </div>
                </div>
                <div class="px-5 py-5">
                    <x-charts.hbar :rows="$categoryBreakdown->all()" empty="No tickets raised in this period." />
                </div>
            </section>
        </div>

        {{-- Queue + team / departments --}}
        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            <section class="card {{ isset($workload) || isset($departments) ? 'xl:col-span-2' : 'xl:col-span-3' }}">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Priority queue</h2>
                        <p class="text-xs text-slate-500">Oldest, most urgent active tickets first</p>
                    </div>
                    <a href="{{ route('tickets.index', ['view' => $queueView, 'status' => 'active']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">View all</a>
                </div>
                @if ($queue->isEmpty())
                    <x-empty-state icon="check-circle" title="Queue is clear" description="There are no active tickets right now. Nice work!" />
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($queue as $ticket)
                            @include('tickets.partials.row', ['ticket' => $ticket, 'showDepartment' => $user->isAdmin()])
                        @endforeach
                    </ul>
                @endif
            </section>

            @isset($workload)
                <section class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Team workload</h2>
                            <p class="text-xs text-slate-500">Active tickets per member · balance new assignments</p>
                        </div>
                    </div>
                    <div class="px-5 py-5">
                        <x-charts.hbar empty="No executives in your department yet." :rows="$workload->map(fn ($member) => [
                            'label' => $member->name,
                            'value' => $member->active_count,
                            'tip' => $member->overdue_count.' overdue · '.$member->resolved_count.' resolved in '.$days.'d',
                        ])->all()" />
                        <p class="mt-4 text-xs text-slate-400">Hover a bar for overdue and resolved counts.</p>
                    </div>
                </section>
            @endisset

            @isset($departments)
                <section class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Load by department</h2>
                            <p class="text-xs text-slate-500">Active tickets per department</p>
                        </div>
                        <a href="{{ route('admin.departments.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Manage</a>
                    </div>
                    <div class="px-5 py-5">
                        <x-charts.hbar empty="No active tickets." :rows="$departments->map(fn ($department) => [
                            'label' => $department->name,
                            'value' => $department->active_count,
                            'tip' => $department->unassigned_count.' unassigned · '.$department->overdue_count.' overdue · '.$department->created_count.' new in '.$days.'d',
                            'href' => route('tickets.index', ['view' => 'all', 'department' => $department->id, 'status' => 'active']),
                        ])->all()" />
                        <p class="mt-4 text-xs text-slate-400">Hover a bar for unassigned, overdue and new tickets.</p>
                    </div>
                </section>
            @endisset
        </div>

        @if ($myRecent->isNotEmpty())
            <section class="card mt-6">
                <div class="card-header">
                    <h2 class="card-title">My own requests</h2>
                    <a href="{{ route('tickets.index', ['view' => 'mine']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">View all</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @foreach ($myRecent as $ticket)
                        @include('tickets.partials.row', ['ticket' => $ticket, 'showDepartment' => true, 'requesterView' => true])
                    @endforeach
                </ul>
            </section>
        @endif
    @else
        {{-- Employee dashboard --}}
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 to-indigo-800 p-6 text-white shadow-sm sm:p-8">
            <div class="relative max-w-xl">
                <h2 class="text-lg font-semibold">What do you need help with?</h2>
                <p class="mt-1 text-sm text-indigo-100">Pick a department to raise a ticket. Its head will assign it to the right person and you'll be notified at every step.</p>
            </div>
            <div class="relative mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($quickDepartments as $department)
                    <a href="{{ route('tickets.create', ['department' => $department->id]) }}" class="group rounded-xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur transition hover:bg-white/20">
                        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-200">{{ $department->code }}</p>
                        <p class="mt-1 font-semibold">{{ $department->name }}</p>
                        <p class="mt-1 line-clamp-2 text-xs text-indigo-100">{{ $department->description }}</p>
                        <p class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-white">Raise ticket <span class="transition group-hover:translate-x-0.5">→</span></p>
                    </a>
                @endforeach
            </div>
        </section>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card label="Open requests" :value="$myStats['open']" icon="inbox" tone="indigo" :href="route('tickets.index', ['view' => 'mine', 'status' => 'active'])" hint="Being worked on or waiting" />
            <x-stat-card label="Awaiting assignment" :value="$myStats['awaiting']" icon="clock" tone="amber" :href="route('tickets.index', ['view' => 'mine', 'status' => 'open'])" hint="Not picked up yet" />
            <x-stat-card label="Resolved / closed" :value="$myStats['resolved']" icon="check-circle" tone="emerald" :href="route('tickets.index', ['view' => 'mine', 'status' => 'resolved'])" hint="Completed requests" />
            <x-stat-card label="Total raised" :value="$myStats['total']" icon="ticket" tone="slate" :href="route('tickets.index', ['view' => 'mine'])" hint="All time" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            <section class="card xl:col-span-2">
                <div class="card-header">
                    <h2 class="card-title">My recent requests</h2>
                    <a href="{{ route('tickets.index', ['view' => 'mine']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">View all</a>
                </div>
                @if ($myRecent->isEmpty())
                    <x-empty-state icon="ticket" title="You haven't raised any tickets" description="When something isn't working — your laptop, email, payroll, access cards — raise a ticket with the right department.">
                        <a href="{{ route('tickets.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Raise your first ticket</a>
                    </x-empty-state>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($myRecent as $ticket)
                            @include('tickets.partials.row', ['ticket' => $ticket, 'showDepartment' => true, 'requesterView' => true])
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">My tickets by status</h2>
                        <p class="text-xs text-slate-500">{{ $myStats['total'] }} {{ str('ticket')->plural($myStats['total']) }} raised</p>
                    </div>
                </div>
                <div class="px-5 py-5">
                    <x-charts.segmented :parts="$statusParts($myStatus, 'mine')" empty="Your tickets will show up here." />
                </div>
            </section>
        </div>
    @endif
</x-layouts.app>
