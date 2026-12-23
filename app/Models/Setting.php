<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Application-wide key/value settings managed by administrators
 * (alerts, email notifications and the SMTP server).
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    private const CACHE_KEY = 'app-settings';

    /** Keys whose values are stored encrypted. */
    private const ENCRYPTED = ['mail.password'];

    /**
     * All saved values merged over the config defaults.
     *
     * @return array<string, mixed>
     */
    public static function allValues(): array
    {
        try {
            $saved = Cache::rememberForever(self::CACHE_KEY, fn (): array => static::query()->pluck('value', 'key')->all());
        } catch (Throwable) {
            $saved = []; // e.g. before migrations have run
        }

        $values = config('helpdesk.defaults');

        foreach ($saved as $key => $raw) {
            $values[$key] = self::decode($key, $raw, $values[$key] ?? null);
        }

        return $values;
    }

    public static function value(string $key, mixed $default = null): mixed
    {
        return static::allValues()[$key] ?? $default;
    }

    /**
     * Persist several settings at once.
     *
     * @param  array<string, mixed>  $values
     */
    public static function store(array $values): void
    {
        foreach ($values as $key => $value) {
            if (in_array($key, self::ENCRYPTED, true) && filled($value)) {
                $value = Crypt::encryptString((string) $value);
            }

            static::updateOrCreate(['key' => $key], ['value' => is_bool($value) ? ($value ? '1' : '0') : $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    public static function mailEnabledFor(string $event): bool
    {
        return (bool) static::value('mail.enabled') && (bool) static::value("mail.event.{$event}", true);
    }

    /**
     * Alert configuration handed to the browser.
     *
     * @return array{popup: bool, sound: bool, soundType: string, volume: int, repeat: int, pollSeconds: int, desktop: bool, ringEvents: array<int, string>}
     */
    public static function alertConfig(): array
    {
        $values = static::allValues();

        return [
            'popup' => (bool) $values['alerts.popup'],
            'sound' => (bool) $values['alerts.sound'],
            'soundType' => (string) $values['alerts.sound_type'],
            'volume' => (int) $values['alerts.volume'],
            'repeat' => (int) $values['alerts.repeat'],
            'pollSeconds' => (int) $values['alerts.poll_seconds'],
            'desktop' => (bool) $values['alerts.desktop'],
            'ringEvents' => collect(array_keys(config('helpdesk.events')))
                ->filter(fn (string $event) => (bool) ($values["alerts.ring.{$event}"] ?? false))
                ->values()
                ->all(),
        ];
    }

    /**
     * Point Laravel's mailer at the SMTP server configured by the administrator.
     */
    public static function applyMailConfig(): void
    {
        $values = static::allValues();

        if (in_array($values['mail.mailer'], ['smtp', 'log'], true)) {
            config(['mail.default' => $values['mail.mailer']]);
        }

        config([
            'mail.mailers.smtp.host' => $values['mail.host'],
            'mail.mailers.smtp.port' => (int) $values['mail.port'],
            'mail.mailers.smtp.scheme' => $values['mail.encryption'] === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => $values['mail.username'],
            'mail.mailers.smtp.password' => $values['mail.password'],
            'mail.mailers.smtp.timeout' => 10,
            'mail.from.address' => $values['mail.from_address'],
            'mail.from.name' => $values['mail.from_name'],
        ]);
    }

    private static function decode(string $key, ?string $raw, mixed $default): mixed
    {
        if ($raw === null) {
            return null;
        }

        if (in_array($key, self::ENCRYPTED, true)) {
            try {
                return Crypt::decryptString($raw);
            } catch (Throwable) {
                return null;
            }
        }

        return match (true) {
            is_bool($default) => $raw === '1',
            is_int($default) => (int) $raw,
            default => $raw,
        };
    }
}
