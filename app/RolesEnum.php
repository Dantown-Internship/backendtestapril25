<?php

namespace App;

enum RolesEnum: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Employee = 'employee';

    public static function labels(): array
    {
        return [
            self::Admin->value => 'Admin',
            self::Manager->value => 'Manager',
            self::Employee->value => 'Employee',
        ];
    }

    public static function values(): array
    {
        return [
            self::Admin->value,
            self::Manager->value,
            self::Employee->value,
        ];
    }
}
