@php($editing = $user->exists)

<x-layouts.app :title="$editing ? $user->name : 'New user'">
    <div class="mb-6">
        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-700"><x-icon name="chevron-left" class="size-4" /> Users</a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ $editing ? 'Edit '.$user->name : 'New user' }}</h1>
    </div>

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="card space-y-5 p-6 lg:col-span-2">
            <h2 class="card-title">Account</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Full name" name="name" required>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="form-input">
                </x-field>
                <x-field label="Email" name="email" required>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="form-input">
                </x-field>
                <x-field label="Designation" name="designation">
                    <input id="designation" name="designation" value="{{ old('designation', $user->designation) }}" class="form-input" placeholder="e.g. System Administrator">
                </x-field>
                <x-field label="Phone / extension" name="phone">
                    <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-input">
                </x-field>
                <x-field label="{{ $editing ? 'New password' : 'Password' }}" name="password" :required="! $editing" :hint="$editing ? 'Leave blank to keep the current password.' : null">
                    <input id="password" name="password" type="password" @required(! $editing) autocomplete="new-password" class="form-input">
                </x-field>
                <x-field label="Confirm password" name="password_confirmation">
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-input">
                </x-field>
            </div>
        </section>

        <aside class="space-y-6">
            <section class="card space-y-5 p-6">
                <h2 class="card-title">Role & department</h2>
                <x-field label="Role" name="role" required>
                    <select id="role" name="role" class="form-input">
                        @foreach (\App\Enums\Role::cases() as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Department" name="department_id" hint="Required for department heads and executives. Heads see and assign all tickets in their department; executives work the tickets assigned to them.">
                    <select id="department_id" name="department_id" class="form-input">
                        <option value="">— None —</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((int) old('department_id', $user->department_id) === $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="size-4 rounded border-slate-300 text-indigo-600">
                    Account active (can sign in)
                </label>
            </section>
            <div class="flex gap-2">
                <button class="btn btn-primary flex-1">{{ $editing ? 'Save changes' : 'Create user' }}</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </aside>
    </form>
</x-layouts.app>
