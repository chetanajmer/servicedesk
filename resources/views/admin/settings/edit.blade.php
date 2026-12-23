@php
    $tab = in_array(request('tab'), ['alerts', 'email', 'smtp'], true) ? request('tab') : 'alerts';
    $s = fn (string $key) => old(str_replace('.', '_', $key), $settings[$key] ?? null);
    $tabs = ['alerts' => ['Alerts & sound', 'bell'], 'email' => ['Email notifications', 'envelope'], 'smtp' => ['SMTP server', 'server']];
@endphp

<x-layouts.app title="Settings">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Settings</h1>
        <p class="mt-1 text-sm text-slate-500">Control live alerts, the ring sound, which events send email, and the SMTP server used to send it.</p>
    </div>

    {{-- Lives outside the main form (forms can't be nested); its fields use form="test-mail-form". --}}
    <form id="test-mail-form" method="POST" action="{{ route('admin.settings.test-mail') }}">@csrf</form>

    <form method="POST" action="{{ route('admin.settings.update') }}" data-tabs>
        @csrf
        @method('PUT')
        <input type="hidden" name="tab" value="{{ $tab }}" data-tab-input>

        <div class="mb-6 flex gap-1 overflow-x-auto border-b border-slate-200">
            @foreach ($tabs as $key => [$label, $icon])
                <button type="button" data-tab="{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                        class="-mb-px inline-flex items-center gap-2 whitespace-nowrap border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-slate-500 hover:text-slate-700 aria-selected:border-indigo-600 aria-selected:text-indigo-600">
                    <x-icon :name="$icon" class="size-4" /> {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Alerts & sound --}}
        <div data-tab-panel="alerts" @class(['grid gap-6 lg:grid-cols-3', 'hidden' => $tab !== 'alerts'])>
            <section class="card p-6 lg:col-span-2">
                <h2 class="card-title">Live alerts</h2>
                <p class="mt-1 text-xs text-slate-500">Signed-in users get an on-screen alert within a few seconds of a new notification, without refreshing the page.</p>
                <div class="mt-3 divide-y divide-slate-100">
                    <x-toggle name="alerts_popup" :checked="$s('alerts.popup')" label="Show pop-up alert" description="A card slides in at the top right with the ticket and a View button." />
                    <x-toggle name="alerts_sound" :checked="$s('alerts.sound')" label="Play ring sound" description="Rings for the events ticked under “Ring for these events”." />
                    <x-toggle name="alerts_desktop" :checked="$s('alerts.desktop')" label="Desktop notifications" description="Shows a system notification when the app is open in a background tab. Each user allows it once from the bell menu." />
                </div>

                <h3 class="mt-6 text-sm font-semibold text-slate-900">Ring for these events</h3>
                <div class="mt-1 divide-y divide-slate-100">
                    @foreach ($events as $key => $event)
                        <x-toggle :name="'alerts_ring_'.$key" :checked="$s('alerts.ring.'.$key)" :label="$event['label']" :description="$event['description']" />
                    @endforeach
                </div>
            </section>

            <section class="card space-y-5 p-6">
                <h2 class="card-title">Sound</h2>
                <x-field label="Ring tone" name="alerts_sound_type">
                    <select id="alerts_sound_type" name="alerts_sound_type" class="form-input">
                        @foreach ($soundTypes as $value => $label)
                            <option value="{{ $value }}" @selected($s('alerts.sound_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Volume" name="alerts_volume">
                    <div class="flex items-center gap-3">
                        <input id="alerts_volume" type="range" name="alerts_volume" min="0" max="100" step="5" value="{{ $s('alerts.volume') }}" class="w-full accent-indigo-600"
                               oninput="this.nextElementSibling.textContent = this.value + '%'">
                        <span class="w-10 text-right text-sm tabular-nums text-slate-700">{{ $s('alerts.volume') }}%</span>
                    </div>
                </x-field>
                <x-field label="Ring how many times" name="alerts_repeat" hint="Critical-priority tickets always ring at least 3 times.">
                    <select id="alerts_repeat" name="alerts_repeat" class="form-input">
                        @foreach (range(1, 5) as $n)
                            <option value="{{ $n }}" @selected((int) $s('alerts.repeat') === $n)>{{ $n }} {{ str('time')->plural($n) }}</option>
                        @endforeach
                    </select>
                </x-field>
                <button type="button" class="btn btn-secondary w-full" data-test-sound><x-icon name="speaker" class="size-4" /> Test sound</button>

                <x-field label="Check for new notifications every" name="alerts_poll_seconds" hint="Lower is faster but adds server load. 10–30 seconds suits most teams.">
                    <div class="flex items-center gap-2">
                        <input id="alerts_poll_seconds" type="number" name="alerts_poll_seconds" min="5" max="120" value="{{ $s('alerts.poll_seconds') }}" class="form-input w-24">
                        <span class="text-sm text-slate-500">seconds</span>
                    </div>
                </x-field>
            </section>
        </div>

        {{-- Email notifications --}}
        <div data-tab-panel="email" @class(['grid gap-6 lg:grid-cols-3', 'hidden' => $tab !== 'email'])>
            <section class="card p-6 lg:col-span-2">
                <h2 class="card-title">Email notifications</h2>
                <div class="mt-1 divide-y divide-slate-100">
                    <x-toggle name="mail_enabled" :checked="$s('mail.enabled')" label="Send email notifications" description="Master switch. When off, notifications are only shown inside the app." />
                </div>

                <h3 class="mt-6 text-sm font-semibold text-slate-900">Email these events</h3>
                <div class="mt-1 divide-y divide-slate-100">
                    @foreach ($events as $key => $event)
                        <x-toggle :name="'mail_event_'.$key" :checked="$s('mail.event.'.$key)" :label="$event['label']" :description="$event['description']" />
                    @endforeach
                </div>
            </section>
            <aside class="card h-fit p-6 text-sm text-slate-600">
                <h2 class="card-title">How email is sent</h2>
                <p class="mt-2">Emails go out right after the page responds, so a slow mail server never slows anyone down. If sending fails, the error is written to <code class="text-xs">storage/logs/laravel.log</code> and the in-app alert still arrives.</p>
                <p class="mt-3">Configure the server on the <button type="button" class="font-medium text-indigo-600 hover:text-indigo-500" data-tab="smtp">SMTP server</button> tab.</p>
            </aside>
        </div>

        {{-- SMTP --}}
        <div data-tab-panel="smtp" @class(['grid gap-6 lg:grid-cols-3', 'hidden' => $tab !== 'smtp'])>
            <section class="card space-y-5 p-6 lg:col-span-2">
                <h2 class="card-title">Mail server</h2>

                <x-field label="Delivery method" name="mail_mailer">
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (['smtp' => ['SMTP server', 'Send real emails through your mail server (Gmail, Office 365, etc.).'], 'log' => ['Log only (testing)', 'Don’t send — write emails to the log file.']] as $value => [$label, $hint])
                            <label class="flex cursor-pointer gap-3 rounded-lg p-3 ring-1 ring-slate-200 hover:ring-indigo-300 has-[:checked]:bg-indigo-50/50 has-[:checked]:ring-2 has-[:checked]:ring-indigo-600">
                                <input type="radio" name="mail_mailer" value="{{ $value }}" @checked($s('mail.mailer') === $value) class="mt-0.5 size-4 text-indigo-600">
                                <span><span class="block text-sm font-semibold text-slate-900">{{ $label }}</span><span class="block text-xs text-slate-500">{{ $hint }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </x-field>

                <div class="grid gap-4 sm:grid-cols-6">
                    <x-field label="SMTP host" name="mail_host" class="sm:col-span-3">
                        <input id="mail_host" name="mail_host" value="{{ $s('mail.host') }}" class="form-input" placeholder="smtp.gmail.com">
                    </x-field>
                    <x-field label="Port" name="mail_port" class="sm:col-span-1">
                        <input id="mail_port" type="number" name="mail_port" value="{{ $s('mail.port') }}" class="form-input" placeholder="587">
                    </x-field>
                    <x-field label="Encryption" name="mail_encryption" class="sm:col-span-2">
                        <select id="mail_encryption" name="mail_encryption" class="form-input">
                            @foreach (['tls' => 'TLS / STARTTLS (587)', 'ssl' => 'SSL (465)', 'none' => 'None (25)'] as $value => $label)
                                <option value="{{ $value }}" @selected($s('mail.encryption') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field label="Username" name="mail_username" class="sm:col-span-3">
                        <input id="mail_username" name="mail_username" value="{{ $s('mail.username') }}" autocomplete="off" class="form-input" placeholder="helpdesk@company.com">
                    </x-field>
                    <x-field label="Password" name="mail_password" class="sm:col-span-3"
                             :hint="filled($settings['mail.password']) ? 'A password is saved (stored encrypted). Leave blank to keep it.' : 'For Gmail / Office 365 use an app password.'">
                        <input id="mail_password" type="password" name="mail_password" autocomplete="new-password" class="form-input" placeholder="{{ filled($settings['mail.password']) ? '••••••••' : '' }}">
                        @if (filled($settings['mail.password']))
                            <label class="mt-1.5 flex items-center gap-2 text-xs text-slate-600">
                                <input type="checkbox" name="mail_password_clear" value="1" class="size-3.5 rounded border-slate-300"> Remove saved password
                            </label>
                        @endif
                    </x-field>
                    <x-field label="From address" name="mail_from_address" class="sm:col-span-3">
                        <input id="mail_from_address" type="email" name="mail_from_address" value="{{ $s('mail.from_address') }}" required class="form-input">
                    </x-field>
                    <x-field label="From name" name="mail_from_name" class="sm:col-span-3">
                        <input id="mail_from_name" name="mail_from_name" value="{{ $s('mail.from_name') }}" required class="form-input">
                    </x-field>
                </div>
            </section>

            <aside class="card h-fit space-y-4 p-6">
                <h2 class="card-title">Send a test email</h2>
                <p class="text-sm text-slate-500">Save your settings first, then send a test to confirm they work.</p>
                <input type="email" name="test_email" form="test-mail-form" value="{{ old('test_email', auth()->user()->email) }}" required class="form-input" placeholder="you@company.com">
                <button type="submit" form="test-mail-form" class="btn btn-secondary w-full"><x-icon name="envelope" class="size-4" /> Send test email</button>
            </aside>
        </div>

        <div class="sticky bottom-0 z-10 mt-6 -mx-4 flex items-center justify-end gap-3 border-t border-slate-200 bg-slate-50/90 px-4 py-4 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
            <p class="mr-auto text-xs text-slate-500">Alert changes reach each user on their next page load — no re-login needed.</p>
            <button type="submit" class="btn btn-primary">Save settings</button>
        </div>
    </form>
</x-layouts.app>
