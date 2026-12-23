<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case OnHold = 'on_hold';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Assigned => 'Assigned',
            self::InProgress => 'In Progress',
            self::OnHold => 'On Hold',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'bg-blue-50 text-blue-700 ring-blue-600/20',
            self::Assigned => 'bg-orange-50 text-orange-700 ring-orange-600/20',
            self::InProgress => 'bg-violet-50 text-violet-700 ring-violet-600/20',
            self::OnHold => 'bg-yellow-50 text-yellow-800 ring-yellow-600/20',
            self::Resolved => 'bg-green-50 text-green-700 ring-green-600/20',
            self::Closed => 'bg-gray-100 text-gray-600 ring-gray-500/20',
        };
    }

    /**
     * Chart / dot color. Lifecycle order validated for colour-blind separation;
     * Closed is a neutral context gray. Shared by badges and dashboard charts.
     */
    public function chartColor(): string
    {
        return match ($this) {
            self::Open => '#257de0',
            self::Assigned => '#f47230',
            self::InProgress => '#6a4ce2',
            self::OnHold => '#f2a600',
            self::Resolved => '#008a17',
            self::Closed => '#a3a3a3',
        };
    }

    public function isActive(): bool
    {
        return ! in_array($this, [self::Resolved, self::Closed], true);
    }

    /** @return array<int, self> */
    public static function active(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => $s->isActive()));
    }

    /** Statuses a staff member can move a ticket to manually. */
    public static function staffSelectable(): array
    {
        return [self::InProgress, self::OnHold, self::Resolved, self::Closed];
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
