<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'settings' => Setting::allValues(),
            'events' => config('helpdesk.events'),
            'soundTypes' => config('helpdesk.sound_types'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $events = array_keys(config('helpdesk.events'));
        $booleans = ['alerts.popup', 'alerts.sound', 'alerts.desktop', 'mail.enabled'];

        foreach ($events as $event) {
            $booleans[] = "alerts.ring.{$event}";
            $booleans[] = "mail.event.{$event}";
        }

        $data = $request->validate([
            'alerts_sound_type' => ['required', Rule::in(array_keys(config('helpdesk.sound_types')))],
            'alerts_volume' => ['required', 'integer', 'between:0,100'],
            'alerts_repeat' => ['required', 'integer', 'between:1,5'],
            'alerts_poll_seconds' => ['required', 'integer', 'between:5,120'],
            'mail_mailer' => ['required', Rule::in(['smtp', 'log'])],
            'mail_host' => ['required_if:mail_mailer,smtp', 'nullable', 'string', 'max:255'],
            'mail_port' => ['required_if:mail_mailer,smtp', 'nullable', 'integer', 'between:1,65535'],
            'mail_encryption' => ['required', Rule::in(['tls', 'ssl', 'none'])],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['required', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:100'],
        ], [
            'mail_host.required_if' => 'The SMTP host is required when sending through SMTP.',
            'mail_port.required_if' => 'The SMTP port is required when sending through SMTP.',
        ]);

        $values = [];

        foreach ($data as $field => $value) {
            $values[$this->keyFor($field)] = $value;
        }

        foreach ($booleans as $key) {
            $values[$key] = $request->boolean(str_replace('.', '_', $key));
        }

        // An empty password field keeps the saved password; tick "clear" to remove it.
        if (blank($values['mail.password'])) {
            unset($values['mail.password']);
        }
        if ($request->boolean('mail_password_clear')) {
            $values['mail.password'] = null;
        }

        Setting::store($values);

        return redirect()->route('admin.settings.edit', ['tab' => $request->input('tab', 'alerts')])
            ->with('success', 'Settings saved.');
    }

    /**
     * Send a test email with the saved SMTP settings and report the result.
     */
    public function testMail(Request $request): RedirectResponse
    {
        $data = $request->validate(['test_email' => ['required', 'email']]);

        Setting::applyMailConfig();

        try {
            Mail::raw(
                'This is a test email from '.config('app.name').".\n\nIf you received it, your SMTP settings are working.",
                fn ($message) => $message->to($data['test_email'])->subject(config('app.name').' — SMTP test'),
            );
        } catch (Throwable $e) {
            return redirect()->route('admin.settings.edit', ['tab' => 'smtp'])
                ->with('error', 'Test email failed: '.str($e->getMessage())->limit(300));
        }

        $where = config('mail.default') === 'smtp'
            ? "sent to {$data['test_email']} via ".config('mail.mailers.smtp.host')
            : 'written to the log file (mailer is set to "Log only")';

        return redirect()->route('admin.settings.edit', ['tab' => 'smtp'])
            ->with('success', "Test email {$where}.");
    }

    /** Form fields use underscores (alerts_volume); setting keys use dots (alerts.volume). */
    private function keyFor(string $field): string
    {
        return preg_replace('/_/', '.', $field, 1);
    }
}
