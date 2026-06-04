<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'Admin';
    case Manager = 'Manager';
    case Employee = 'Employee';

    /**
     * Returns all role values as a plain array (useful for validation rules).
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Check if this role can manage expenses (update).
     */
    public function canManageExpenses(): bool
    {
        return in_array($this, [self::Admin, self::Manager]);
    }

    /**
     * Check if this role can delete expenses or manage users.
     */
    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }
}
