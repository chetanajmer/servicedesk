<?php

namespace App\Enums;

enum TicketPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Critical = 'critical';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Low => 'bg-slate-50 text-slate-600 ring-slate-500/20',
            self::Medium => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::High => 'bg-orange-50 text-orange-700 ring-orange-600/20',
            self::Critical => 'bg-red-50 text-red-700 ring-red-600/20',
        };
    }

    /** Target resolution time (SLA) in hours. */
    public function slaHours(): int
    {
        return match ($this) {
            self::Low => 72,
            self::Medium => 24,
            self::High => 8,
            self::Critical => 4,
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Low => 'General request, no immediate impact (resolve within 3 days)',
            self::Medium => 'Work is affected but a workaround exists (resolve within 24h)',
            self::High => 'Work is blocked for me (resolve within 8h)',
            self::Critical => 'Business-wide outage or many users blocked (resolve within 4h)',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $p) => [$p->value => $p->label()])->all();
    }
}
