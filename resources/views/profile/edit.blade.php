<x-layouts.app title="My profile">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">My profile</h1>
        <p class="mt-1 text-sm text-slate-500">
            {{ $user->role->label() }}{{ $user->department ? ' · '.$user->department->name : '' }}
        </p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('profile.update') }}" class="card space-y-5 p-6">
            @csrf
            @method('PATCH')
            <h2 class="card-title">Personal details</h2>
            <x-field label="Full name" name="name" required>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="form-input">
            </x-field>
            <x-field label="Email" name="email" required>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="form-input">
            </x-field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Designation" name="designation">
                    <input id="designation" name="designation" value="{{ old('designation', $user->designation) }}" class="form-input">
                </x-field>
                <x-field label="Phone / extension" name="phone">
                    <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-input">
                </x-field>
            </div>
            <button class="btn btn-primary">Save details</button>
        </form>

        <form method="POST" action="{{ route('profile.password') }}" class="card space-y-5 p-6">
            @csrf
            @method('PUT')
            <h2 class="card-title">Change password</h2>
            <x-field label="Current password" name="current_password" required>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="form-input">
            </x-field>
            <x-field label="New password" name="password" required>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="form-input">
            </x-field>
            <x-field label="Confirm new password" name="password_confirmation" required>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input">
            </x-field>
            <button class="btn btn-primary">Update password</button>
        </form>
    </div>
</x-layouts.app>
