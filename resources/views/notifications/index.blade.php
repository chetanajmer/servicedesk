<x-layouts.app title="Notifications">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Notifications</h1>
            <p class="mt-1 text-sm text-slate-500">Updates on tickets you raised or work on.</p>
        </div>
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="btn btn-secondary"><x-icon name="check" class="size-4" /> Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="card overflow-hidden">
        @if ($notifications->isEmpty())
            <x-empty-state icon="bell" title="No notifications yet" description="You'll be notified here when tickets are created, assigned, replied to or resolved." />
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($notifications as $notification)
                    <li>
                        <a href="{{ route('notifications.show', $notification->id) }}" @class(['flex gap-4 px-5 py-4 hover:bg-slate-50', 'bg-indigo-50/40' => ! $notification->read_at])>
                            <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-indigo-500' => ! $notification->read_at, 'bg-transparent' => $notification->read_at])></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-slate-900">{{ $notification->data['title'] ?? 'Update' }} <span class="ml-1 tabular-nums text-xs font-normal text-slate-400">{{ $notification->data['ticket_number'] ?? '' }}</span></p>
                                <p class="mt-0.5 text-sm text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            @if ($notifications->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">{{ $notifications->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
