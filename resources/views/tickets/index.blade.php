<x-layouts.app :title="$views[$currentView]">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $views[$currentView] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ number_format($tickets->total()) }} {{ str('ticket')->plural($tickets->total()) }}</p>
        </div>
        <a href="{{ route('tickets.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> New Ticket</a>
    </div>

    {{-- View tabs --}}
    @if (count($views) > 1)
        <div class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200">
            @foreach ($views as $key => $label)
                <a href="{{ route('tickets.index', ['view' => $key]) }}"
                   @class([
                       '-mb-px whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition',
                       'border-indigo-600 text-indigo-600' => $key === $currentView,
                       'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700' => $key !== $currentView,
                   ])>{{ $label }}</a>
            @endforeach
        </div>
    @endif

    {{-- Filters --}}
    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <input type="hidden" name="view" value="{{ $currentView }}">
        <x-field label="Search" for="search" class="min-w-48 flex-1">
            <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Ticket # or subject" class="form-input">
        </x-field>
        <x-field label="Status" for="status" class="w-40">
            <select id="status" name="status" class="form-input">
                <option value="">Any status</option>
                <option value="active" @selected(request('status') === 'active')>All active</option>
                @foreach (\App\Enums\TicketStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="Priority" for="priority" class="w-36">
            <select id="priority" name="priority" class="form-input">
                <option value="">Any priority</option>
                @foreach (\App\Enums\TicketPriority::cases() as $priority)
                    <option value="{{ $priority->value }}" @selected(request('priority') === $priority->value)>{{ $priority->label() }}</option>
                @endforeach
            </select>
        </x-field>
        @if ($departments->isNotEmpty())
            <x-field label="Department" for="department" class="w-44">
                <select id="department" name="department" class="form-input">
                    <option value="">All departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((int) request('department') === $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </x-field>
        @endif
        <label class="flex items-center gap-2 pb-2 text-sm text-slate-600">
            <input type="checkbox" name="overdue" value="1" @checked(request()->boolean('overdue')) class="size-4 rounded border-slate-300 text-indigo-600">
            Overdue only
        </label>
        <div class="flex gap-2">
            <button class="btn btn-primary">Apply</button>
            @if (request()->hasAny(['search', 'status', 'priority', 'department', 'overdue']))
                <a href="{{ route('tickets.index', ['view' => $currentView]) }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    <div class="card overflow-hidden">
        @if ($tickets->isEmpty())
            <x-empty-state icon="inbox" title="No tickets found" description="Try changing the filters, or raise a new ticket if you need help." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50/60">
                        <tr>
                            <th class="table-th">Ticket</th>
                            <th class="table-th">Department</th>
                            <th class="table-th">Requester</th>
                            <th class="table-th">Assignee</th>
                            <th class="table-th">Priority</th>
                            <th class="table-th">Status</th>
                            <th class="table-th">Due</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tickets as $ticket)
                            <tr class="group cursor-pointer hover:bg-slate-50" onclick="window.location='{{ route('tickets.show', $ticket) }}'">
                                <td class="table-td max-w-md">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="block">
                                        <span class="font-medium tabular-nums text-xs text-slate-400">{{ $ticket->ticket_number }}</span>
                                        <span class="block truncate font-medium text-slate-900 group-hover:text-indigo-600">{{ $ticket->subject }}</span>
                                        @if ($ticket->category)
                                            <span class="text-xs text-slate-500">{{ $ticket->category->name }}</span>
                                        @endif
                                    </a>
                                </td>
                                <td class="table-td whitespace-nowrap">{{ $ticket->department->name }}</td>
                                <td class="table-td whitespace-nowrap">{{ $ticket->requester->name }}</td>
                                <td class="table-td whitespace-nowrap">
                                    @if ($ticket->assignee)
                                        <span class="flex items-center gap-2"><x-avatar :user="$ticket->assignee" size="size-6 text-[10px]" />{{ $ticket->assignee->name }}</span>
                                    @else
                                        <span class="text-xs italic text-slate-400">Unassigned</span>
                                    @endif
                                </td>
                                <td class="table-td"><x-priority-badge :priority="$ticket->priority" /></td>
                                <td class="table-td"><x-status-badge :status="$ticket->status" /></td>
                                <td class="table-td whitespace-nowrap text-xs">
                                    @if (! $ticket->status->isActive())
                                        <span class="text-slate-400">—</span>
                                    @elseif ($ticket->isOverdue())
                                        <span class="font-semibold text-red-600" title="{{ $ticket->due_at->format('j M Y, H:i') }}">{{ $ticket->due_at->diffForHumans(short: true) }} overdue</span>
                                    @else
                                        <span title="{{ $ticket->due_at?->format('j M Y, H:i') }}">{{ $ticket->due_at?->diffForHumans(short: true) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($tickets->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">{{ $tickets->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
