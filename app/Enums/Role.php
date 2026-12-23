<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case DepartmentHead = 'head';
    case Executive = 'executive';
    case Employee = 'employee';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::DepartmentHead => 'Department Head',
            self::Executive => 'Department Executive',
            self::Employee => 'Employee',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'bg-purple-50 text-purple-700 ring-purple-600/20',
            self::DepartmentHead => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::Executive => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::Employee => 'bg-slate-50 text-slate-700 ring-slate-600/20',
        };
    }

    /** Roles that belong to (and work inside) a department. */
    public function requiresDepartment(): bool
    {
        return in_array($this, [self::DepartmentHead, self::Executive], true);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
