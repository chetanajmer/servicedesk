<x-layouts.guest title="Sign in">
    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Sign in to your account</h1>
    <p class="mt-2 text-sm text-slate-500">
        Use your work email to raise and track support requests.
        @if (config('helpdesk.allow_registration'))
            New here? <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-500">Create an account</a>
        @endif
    </p>

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <x-field label="Email address" name="email">
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-input">
        </x-field>

        <x-field label="Password" name="password">
            <input id="password" name="password" type="password" required autocomplete="current-password" class="form-input">
        </x-field>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-600">
            Keep me signed in
        </label>

        <button type="submit" class="btn btn-primary w-full py-2.5">Sign in</button>
    </form>

    @if (app()->isLocal())
        <div class="mt-10 rounded-lg bg-slate-50 p-4 text-xs text-slate-500 ring-1 ring-slate-200">
            <p class="font-semibold text-slate-700">Demo accounts (password: <code>password</code>)</p>
            <ul class="mt-2 space-y-1">
                <li><code>admin@company.test</code> — Administrator</li>
                <li><code>it.head@company.test</code> — IT Department Head</li>
                <li><code>it.exec1@company.test</code> — IT Executive</li>
                <li><code>employee@company.test</code> — Employee</li>
            </ul>
        </div>
    @endif
</x-layouts.guest>
