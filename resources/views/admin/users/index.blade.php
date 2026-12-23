<x-layouts.app title="Users">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Users</h1>
            <p class="mt-1 text-sm text-slate-500">Manage accounts, roles and department membership.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-icon name="user-plus" class="size-4" /> New user</a>
    </div>

    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <x-field label="Search" for="search" class="min-w-48 flex-1">
            <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Name or email" class="form-input">
        </x-field>
        <x-field label="Role" for="role" class="w-48">
            <select id="role" name="role" class="form-input">
                <option value="">All roles</option>
                @foreach (\App\Enums\Role::options() as $value => $label)
                    <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="Department" for="department" class="w-48">
            <select id="department" name="department" class="form-input">
                <option value="">All departments</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected((int) request('department') === $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
        </x-field>
        <button class="btn btn-primary">Filter</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/60">
                    <tr>
                        <th class="table-th">User</th>
                        <th class="table-th">Role</th>
                        <th class="table-th">Department</th>
                        <th class="table-th text-right">Open assigned</th>
                        <th class="table-th">Status</th>
                        <th class="table-th"><span class="sr-only">Edit</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $member)
                        <tr class="hover:bg-slate-50">
                            <td class="table-td">
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$member" />
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $member->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $member->email }}{{ $member->designation ? ' · '.$member->designation : '' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td"><x-badge :color="$member->role->color()">{{ $member->role->label() }}</x-badge></td>
                            <td class="table-td">{{ $member->department?->name ?? '—' }}</td>
                            <td class="table-td text-right">{{ $member->isStaff() ? $member->active_assigned_count : '—' }}</td>
                            <td class="table-td">
                                @if ($member->is_active)
                                    <x-badge color="bg-emerald-50 text-emerald-700 ring-emerald-600/20">Active</x-badge>
                                @else
                                    <x-badge color="bg-red-50 text-red-700 ring-red-600/20">Disabled</x-badge>
                                @endif
                            </td>
                            <td class="table-td text-right"><a href="{{ route('admin.users.edit', $member) }}" class="font-medium text-indigo-600 hover:text-indigo-500">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty-state icon="users" title="No users match your filters" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $users->links() }}</div>
        @endif
    </div>
</x-layouts.app>
