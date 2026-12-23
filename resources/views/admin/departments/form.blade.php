@php($editing = $department->exists)

<x-layouts.app :title="$editing ? $department->name : 'New department'">
    <div class="mb-6">
        <a href="{{ route('admin.departments.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700"><x-icon name="chevron-left" class="size-4" /> Departments</a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ $editing ? $department->name : 'New department' }}</h1>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ $editing ? route('admin.departments.update', $department) : route('admin.departments.store') }}" class="card space-y-5 p-6 lg:col-span-2">
            @csrf
            @if ($editing) @method('PUT') @endif

            <h2 class="card-title">Department details</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-field label="Name" name="name" required class="sm:col-span-2">
                    <input id="name" name="name" value="{{ old('name', $department->name) }}" required class="form-input" placeholder="Information Technology">
                </x-field>
                <x-field label="Code" name="code" required hint="Prefix for ticket numbers, e.g. IT-000123">
                    <input id="code" name="code" value="{{ old('code', $department->code) }}" required maxlength="10" class="form-input uppercase" placeholder="IT">
                </x-field>
            </div>
            <x-field label="Shared mailbox" name="email">
                <input id="email" name="email" type="email" value="{{ old('email', $department->email) }}" class="form-input" placeholder="it-support@company.com">
            </x-field>
            <x-field label="Description" name="description" hint="Shown to employees when choosing a department.">
                <textarea id="description" name="description" rows="3" class="form-input" placeholder="Hardware, software, network, email and access issues">{{ old('description', $department->description) }}</textarea>
            </x-field>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $department->is_active)) class="size-4 rounded border-slate-300 text-indigo-600">
                Active — employees can raise tickets with this department
            </label>
            <div class="flex gap-2">
                <button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create department' }}</button>
                <a href="{{ route('admin.departments.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>

        @if ($editing)
            <section class="card">
                <div class="card-header"><h2 class="card-title">Ticket categories</h2></div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($department->categories as $category)
                        <li class="flex items-center gap-2 px-5 py-2.5 text-sm">
                            <span @class(['flex-1', 'text-slate-900' => $category->is_active, 'text-slate-400 line-through' => ! $category->is_active])>{{ $category->name }}</span>
                            <span class="text-xs text-slate-400">{{ $category->tickets_count }}</span>
                            <form method="POST" action="{{ route('admin.categories.update', $category) }}">
                                @csrf @method('PATCH')
                                <button class="text-xs font-medium text-indigo-600 hover:text-indigo-500">{{ $category->is_active ? 'Disable' : 'Enable' }}</button>
                            </form>
                            @if ($category->tickets_count === 0)
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete this category?">
                                    @csrf @method('DELETE')
                                    <button class="text-slate-400 hover:text-red-600" aria-label="Delete"><x-icon name="trash" class="size-4" /></button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-sm text-slate-500">No categories yet.</li>
                    @endforelse
                </ul>
                <form method="POST" action="{{ route('admin.categories.store', $department) }}" class="flex gap-2 border-t border-slate-100 p-4">
                    @csrf
                    <input name="name" required class="form-input" placeholder="e.g. Hardware">
                    <button class="btn btn-secondary"><x-icon name="plus" class="size-4" /></button>
                </form>
            </section>

            <section class="card lg:col-span-2">
                <div class="card-header">
                    <h2 class="card-title">Team members</h2>
                    <a href="{{ route('admin.users.create') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Add user</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($department->users as $member)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <x-avatar :user="$member" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-slate-900">{{ $member->name }}</p>
                                <p class="text-xs text-slate-500">{{ $member->email }}</p>
                            </div>
                            <x-badge :color="$member->role->color()">{{ $member->role->label() }}</x-badge>
                            <a href="{{ route('admin.users.edit', $member) }}" class="text-slate-400 hover:text-indigo-600" aria-label="Edit"><x-icon name="pencil" class="size-4" /></a>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-sm text-slate-500">No users in this department yet.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card p-6">
                <h2 class="card-title text-red-700">Danger zone</h2>
                <p class="mt-2 text-sm text-slate-500">A department can only be deleted if it has never received a ticket. Otherwise, deactivate it.</p>
                <form method="POST" action="{{ route('admin.departments.destroy', $department) }}" class="mt-4" data-confirm="Delete {{ $department->name }}? This cannot be undone.">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger"><x-icon name="trash" class="size-4" /> Delete department</button>
                </form>
            </section>
        @endif
    </div>
</x-layouts.app>
