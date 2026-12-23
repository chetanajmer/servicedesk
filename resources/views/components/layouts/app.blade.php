@props(['title' => null])

@php
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $recentNotifications = $user->unreadNotifications()->limit(6)->get();

    $nav = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'home', 'active' => request()->routeIs('dashboard')],
        ['label' => 'New Ticket', 'route' => 'tickets.create', 'icon' => 'plus', 'active' => request()->routeIs('tickets.create')],
        ['label' => 'My Requests', 'url' => route('tickets.index', ['view' => 'mine']), 'icon' => 'ticket', 'active' => request()->routeIs('tickets.index') && request('view') === 'mine'],
    ];

    $work = [];
    if ($user->isExecutive() || $user->isDepartmentHead()) {
        $work[] = ['label' => 'Assigned to Me', 'url' => route('tickets.index', ['view' => 'assigned']), 'icon' => 'inbox', 'active' => request('view') === 'assigned' || (request()->routeIs('tickets.index') && ! request('view') && $user->isExecutive())];
    }
    if ($user->isDepartmentHead()) {
        $work[] = ['label' => 'Department Queue', 'url' => route('tickets.index', ['view' => 'department']), 'icon' => 'folder', 'active' => request('view') === 'department' || (request()->routeIs('tickets.index') && ! request('view'))];
        $work[] = ['label' => 'Unassigned', 'url' => route('tickets.index', ['view' => 'unassigned']), 'icon' => 'user-plus', 'active' => request('view') === 'unassigned'];
    }
    if ($user->isAdmin()) {
        $work[] = ['label' => 'All Tickets', 'url' => route('tickets.index', ['view' => 'all']), 'icon' => 'folder', 'active' => request('view') === 'all' || (request()->routeIs('tickets.index') && ! request('view'))];
        $work[] = ['label' => 'Unassigned', 'url' => route('tickets.index', ['view' => 'unassigned']), 'icon' => 'user-plus', 'active' => request('view') === 'unassigned'];
    }

    if ($user->isAdmin() || $user->isDepartmentHead()) {
        $work[] = ['label' => 'Reports', 'route' => 'reports.index', 'icon' => 'chart', 'active' => request()->routeIs('reports.*')];
    } elseif ($user->isExecutive()) {
        $work[] = ['label' => 'My Performance', 'url' => route('reports.people', $user), 'icon' => 'chart', 'active' => request()->routeIs('reports.*')];
    }

    $admin = $user->isAdmin() ? [
        ['label' => 'Departments', 'route' => 'admin.departments.index', 'icon' => 'building', 'active' => request()->routeIs('admin.departments.*')],
        ['label' => 'Users', 'route' => 'admin.users.index', 'icon' => 'users', 'active' => request()->routeIs('admin.users.*')],
        ['label' => 'Settings', 'route' => 'admin.settings.edit', 'icon' => 'cog', 'active' => request()->routeIs('admin.settings.*')],
    ] : [];

    $sections = array_filter(['' => $nav, 'Workspace' => $work, 'Administration' => $admin]);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-700 antialiased"
      data-alerts='@json(\App\Models\Setting::alertConfig())'
      data-poll-url="{{ route('notifications.poll') }}"
      data-since="{{ now()->toIso8601String() }}">
<div class="min-h-full">
    {{-- Mobile backdrop --}}
    <div class="fixed inset-0 z-40 hidden bg-slate-900/50 lg:hidden" data-sidebar-backdrop></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col bg-slate-900 transition-transform lg:translate-x-0" data-sidebar>
        <div class="flex h-16 items-center gap-2.5 px-6">
            <span class="flex size-8 items-center justify-center rounded-lg bg-indigo-500 text-white">
                <x-icon name="support" class="size-5" />
            </span>
            <span class="text-base font-semibold tracking-tight text-white">{{ config('app.name') }}</span>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
            @foreach ($sections as $heading => $items)
                <div>
                    @if ($heading)
                        <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $heading }}</p>
                    @endif
                    <ul class="space-y-1">
                        @foreach ($items as $item)
                            <li>
                                <a href="{{ $item['url'] ?? route($item['route']) }}"
                                   @class([
                                       'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                                       'bg-slate-800 text-white' => $item['active'],
                                       'text-slate-400 hover:bg-slate-800/60 hover:text-white' => ! $item['active'],
                                   ])>
                                    <x-icon :name="$item['icon']" />
                                    {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-slate-800 p-4">
            <div class="flex items-center gap-3">
                <x-avatar :user="$user" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-white">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-400">{{ $user->role->label() }}{{ $user->department ? ' · '.$user->department->code : '' }}</p>
                </div>
            </div>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Top bar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
            <button type="button" class="-m-2 p-2 text-slate-500 lg:hidden" data-sidebar-open aria-label="Open menu">
                <x-icon name="menu" class="size-6" />
            </button>

            <form action="{{ route('tickets.index') }}" method="GET" class="relative flex-1 max-w-md">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                @if (request('view'))
                    <input type="hidden" name="view" value="{{ request('view') }}">
                @endif
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search tickets by number or subject…"
                       class="w-full rounded-lg border-0 bg-slate-100 py-2 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-indigo-500">
            </form>

            <div class="ml-auto flex items-center gap-2">
                <a href="{{ route('tickets.create') }}" class="btn btn-primary hidden sm:inline-flex">
                    <x-icon name="plus" class="size-4" /> New Ticket
                </a>

                {{-- Notifications --}}
                <div class="relative" data-dropdown>
                    <button type="button" class="relative rounded-full p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700" data-dropdown-toggle aria-label="Notifications">
                        <span class="block" data-bell><x-icon name="bell" class="size-6" /></span>
                        <span data-bell-count @class(['absolute right-1 top-1 flex min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-semibold leading-4 text-white', 'hidden' => ! $unread])>{{ $unread > 9 ? '9+' : $unread }}</span>
                    </button>
                    <div class="absolute right-0 mt-2 hidden w-80 origin-top-right overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-slate-900/10" data-dropdown-menu>
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">Notifications</p>
                            @if ($unread)
                                <form method="POST" action="{{ route('notifications.read-all') }}">
                                    @csrf
                                    <button class="text-xs font-medium text-indigo-600 hover:text-indigo-500">Mark all read</button>
                                </form>
                            @endif
                        </div>
                        <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                            @forelse ($recentNotifications as $notification)
                                <li>
                                    <a href="{{ route('notifications.show', $notification->id) }}" class="block px-4 py-3 hover:bg-slate-50">
                                        <p class="text-sm font-medium text-slate-900">{{ $notification->data['title'] ?? 'Update' }}</p>
                                        <p class="mt-0.5 line-clamp-2 text-xs text-slate-500">{{ $notification->data['ticket_number'] ?? '' }} — {{ $notification->data['message'] ?? '' }}</p>
                                        <p class="mt-1 text-[11px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</p>
                                    </a>
                                </li>
                            @empty
                                <li class="px-4 py-8 text-center text-sm text-slate-500">You're all caught up.</li>
                            @endforelse
                        </ul>
                        <div class="flex items-center justify-between gap-2 border-t border-slate-100 px-4 py-2.5">
                            <a href="{{ route('notifications.index') }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">View all</a>
                            <div class="flex items-center gap-3">
                                <button type="button" class="hidden text-xs font-medium text-indigo-600 hover:text-indigo-500" data-enable-desktop>Enable desktop alerts</button>
                                <button type="button" class="inline-flex items-center gap-1 text-xs font-medium text-slate-600 hover:text-slate-900" data-test-sound>
                                    <x-icon name="speaker" class="size-4" /> Test sound
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- User menu --}}
                <div class="relative" data-dropdown>
                    <button type="button" class="flex items-center gap-2 rounded-full p-1 hover:bg-slate-100" data-dropdown-toggle>
                        <x-avatar :user="$user" />
                        <x-icon name="chevron-down" class="hidden size-4 text-slate-400 sm:block" />
                    </button>
                    <div class="absolute right-0 mt-2 hidden w-56 origin-top-right rounded-xl bg-white py-1 shadow-lg ring-1 ring-slate-900/10" data-dropdown-menu>
                        <div class="border-b border-slate-100 px-4 py-3">
                            <p class="truncate text-sm font-medium text-slate-900">{{ $user->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                            <x-icon name="user" class="size-4" /> My profile
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="flex w-full items-center gap-2 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <x-icon name="logout" class="size-4" /> Sign out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="px-4 py-8 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl">
                <x-flash />
                {{ $slot }}
            </div>
        </main>
    </div>
</div>
</body>
</html>
