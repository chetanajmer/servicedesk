{{-- Compact ticket row used in dashboard lists. --}}
@php
    $showDepartment ??= false;
    $requesterView ??= false;
@endphp

<li>
    <a href="{{ route('tickets.show', $ticket) }}" class="group flex items-center gap-4 px-5 py-3.5 transition hover:bg-slate-50">
        <span class="hidden h-10 w-1 shrink-0 rounded-full sm:block" style="background-color: {{ $ticket->status->chartColor() }}" aria-hidden="true"></span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium tabular-nums text-slate-400">{{ $ticket->ticket_number }}</span>
                @if ($ticket->isOverdue())
                    <x-badge color="bg-red-50 text-red-700 ring-red-600/20"><x-icon name="clock" class="size-3" /> Overdue</x-badge>
                @endif
            </div>
            <p class="mt-0.5 truncate text-sm font-medium text-slate-900 group-hover:text-indigo-600">{{ $ticket->subject }}</p>
            <p class="mt-0.5 truncate text-xs text-slate-500">
                @if ($requesterView)
                    {{ $ticket->department->name }} · {{ $ticket->assignee ? 'Handled by '.$ticket->assignee->name : 'Waiting for assignment' }} · updated {{ $ticket->updated_at->diffForHumans() }}
                @else
                    {{ $ticket->requester->name }}{{ $showDepartment ? ' · '.$ticket->department->name : '' }} · {{ $ticket->created_at->diffForHumans() }}
                @endif
            </p>
        </div>
        <div class="hidden shrink-0 items-center gap-2 sm:flex">
            <x-priority-badge :priority="$ticket->priority" />
            <x-status-badge :status="$ticket->status" />
        </div>
        @unless ($requesterView)
            <x-avatar :user="$ticket->assignee" class="hidden md:inline-flex" />
        @endunless
    </a>
</li>
