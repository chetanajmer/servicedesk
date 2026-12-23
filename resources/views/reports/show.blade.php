@php
    $query = array_filter(request()->only(['period', 'from', 'to']), fn ($v) => filled($v));
    $isSelf = auth()->id() === $person->id;
@endphp

<x-layouts.app :title="$isSelf ? 'My performance' : $person->name.' · Performance'">
    <div class="mb-6">
        @if ($canSeeTeam)
            <a href="{{ route('reports.index', $query) }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700"><x-icon name="chevron-left" class="size-4" /> Reports</a>
        @endif
        <div class="mt-2 flex flex-wrap items-center gap-4">
            <x-avatar :user="$person" size="size-14 text-lg" />
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $isSelf ? 'My performance' : $person->name }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    {{ collect([$isSelf ? $person->name : null, $person->designation, $person->department?->name])->filter()->implode(' · ') }}
                    · {{ $period['label'] }}
                </p>
            </div>
        </div>
    </div>

    @include('reports.partials.filters', [
        'exports' => ['Tickets for '.$person->name => route('reports.export', ['type' => 'tickets', 'person' => $person->id, ...$query])],
    ])

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Tickets cleared" :value="$row['resolved']" icon="check-circle" tone="emerald" hint="Resolved in the period" />
        <x-stat-card label="Tickets assigned" :value="$row['assigned']" icon="user-plus" tone="indigo" hint="Assigned in the period" />
        <x-stat-card label="Active right now" :value="$row['active']" icon="inbox" tone="sky" :hint="$row['overdue'] ? $row['overdue'].' overdue' : 'Nothing overdue'" />
        <x-stat-card label="SLA met" :value="$row['sla'] === null ? '—' : $row['sla'].'%'" icon="clock" :tone="$row['sla'] !== null && $row['sla'] < 60 ? 'red' : 'emerald'" hint="Cleared within deadline" />
    </div>
    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card flex items-center justify-between gap-4 px-5 py-4">
            <div><p class="text-sm text-slate-500">Avg. handling time</p><p class="text-xs text-slate-400">Assigned → resolved</p></div>
            <x-duration :minutes="$row['handling']" class="text-xl font-semibold text-slate-900" />
        </div>
        <div class="card flex items-center justify-between gap-4 px-5 py-4">
            <div><p class="text-sm text-slate-500">Avg. first response</p><p class="text-xs text-slate-400">Assigned → first reply</p></div>
            <x-duration :minutes="$row['first_response']" class="text-xl font-semibold text-slate-900" />
        </div>
        <div class="card flex items-center justify-between gap-4 px-5 py-4">
            <div><p class="text-sm text-slate-500">Replies posted</p><p class="text-xs text-slate-400">Including internal notes</p></div>
            <span class="text-xl font-semibold text-slate-900">{{ $row['replies'] }}</span>
        </div>
        <div class="card flex items-center justify-between gap-4 px-5 py-4">
            <div><p class="text-sm text-slate-500">Reopened</p><p class="text-xs text-slate-400">Cleared tickets that came back</p></div>
            <span @class(['text-xl font-semibold', 'text-amber-700' => $row['reopened'] > 0, 'text-slate-900' => ! $row['reopened']])>{{ $row['reopened'] }}</span>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Assigned vs cleared</h2>
                    <p class="text-xs text-slate-500">Per {{ $trend['weekly'] ? 'week' : 'day' }}</p>
                </div>
            </div>
            <div class="px-5 py-4">
                <x-charts.line :labels="$trend['labels']" :dates="$trend['dates']" caption="Tickets assigned to and cleared by {{ $person->name }}"
                               :series="[
                                   ['name' => 'Assigned', 'color' => '#257de0', 'values' => $trend['series']['Assigned']],
                                   ['name' => 'Cleared', 'color' => '#008a17', 'values' => $trend['series']['Cleared']],
                               ]" />
            </div>
        </section>

        <div class="space-y-6">
            <section class="card">
                <div class="card-header"><h2 class="card-title">Cleared by priority</h2></div>
                <div class="px-5 py-5"><x-charts.hbar color="#008a17" :rows="$byPriority" empty="Nothing cleared in this period." /></div>
            </section>
            <section class="card">
                <div class="card-header"><h2 class="card-title">Cleared by category</h2></div>
                <div class="px-5 py-5"><x-charts.hbar color="#008a17" :rows="$byCategory" empty="Nothing cleared in this period." /></div>
            </section>
        </div>
    </div>

    {{-- Currently open --}}
    <section class="card mt-6">
        <div class="card-header">
            <div>
                <h2 class="card-title">Open tickets now</h2>
                <p class="text-xs text-slate-500">Soonest deadline first</p>
            </div>
            <span class="text-sm text-slate-500">{{ $active->count() }}</span>
        </div>
        @if ($active->isEmpty())
            <x-empty-state icon="check-circle" title="No open tickets" description="Everything assigned has been cleared." />
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($active as $ticket)
                    @include('tickets.partials.row', ['ticket' => $ticket, 'showDepartment' => true])
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Cleared list --}}
    <section class="card mt-6 overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="card-title">Tickets cleared in this period</h2>
                <p class="text-xs text-slate-500">{{ $resolved->count() }} {{ str('ticket')->plural($resolved->count()) }}</p>
            </div>
        </div>
        @if ($resolved->isEmpty())
            <x-empty-state icon="ticket" title="Nothing cleared in this period" description="Try a longer date range." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50/60">
                        <tr>
                            <th class="table-th">Ticket</th>
                            <th class="table-th">Requester</th>
                            <th class="table-th">Priority</th>
                            <th class="table-th">Resolved</th>
                            <th class="table-th text-right">Handling time</th>
                            <th class="table-th text-right">SLA</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($resolved as $ticket)
                            <tr class="hover:bg-slate-50">
                                <td class="table-td max-w-sm">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="block">
                                        <span class="text-xs font-medium tabular-nums text-slate-400">{{ $ticket->ticket_number }}</span>
                                        <span class="block truncate font-medium text-slate-900 hover:text-indigo-600">{{ $ticket->subject }}</span>
                                        <span class="text-xs text-slate-500">{{ $ticket->department->name }}{{ $ticket->category ? ' › '.$ticket->category->name : '' }}</span>
                                    </a>
                                </td>
                                <td class="table-td whitespace-nowrap">{{ $ticket->requester->name }}</td>
                                <td class="table-td"><x-priority-badge :priority="$ticket->priority" /></td>
                                <td class="table-td whitespace-nowrap text-xs">{{ $ticket->resolved_at->format('j M Y, H:i') }}</td>
                                <td class="table-td text-right"><x-duration :minutes="max(0, ($ticket->assigned_at ?? $ticket->created_at)->diffInMinutes($ticket->resolved_at, false))" /></td>
                                <td class="table-td text-right">
                                    @php($met = $ticket->metSla())
                                    @if ($met === true)
                                        <x-badge color="bg-green-50 text-[#006c10] ring-green-600/20"><x-icon name="check" class="size-3" /> Met</x-badge>
                                    @elseif ($met === false)
                                        <x-badge color="bg-red-50 text-red-700 ring-red-600/20"><x-icon name="clock" class="size-3" /> Missed</x-badge>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>
