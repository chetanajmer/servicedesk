<x-layouts.guest title="Create account">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Create your account</h1>
    <p class="mt-2 text-sm text-slate-500">
        Already registered? <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">Sign in</a>
    </p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
        @csrf

        <x-field label="Full name" name="name" required>
            <input id="name" name="name" value="{{ old('name') }}" required autofocus class="form-input">
        </x-field>

        <x-field label="Work email" name="email" required>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" class="form-input">
        </x-field>

        <div class="grid grid-cols-2 gap-4">
            <x-field label="Your department" name="department_id">
                <select id="department_id" name="department_id" class="form-input">
                    <option value="">—</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Designation" name="designation">
                <input id="designation" name="designation" value="{{ old('designation') }}" class="form-input" placeholder="e.g. Accountant">
            </x-field>
        </div>

        <x-field label="Password" name="password" required>
            <input id="password" name="password" type="password" required autocomplete="new-password" class="form-input">
        </x-field>

        <x-field label="Confirm password" name="password_confirmation" required>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input">
        </x-field>

        <button type="submit" class="btn btn-primary w-full py-2.5">Create account</button>
    </form>
</x-layouts.guest>
