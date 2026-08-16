<?php

namespace App;

enum PermissionsEnum: string
{
    case ViewExpenses = 'view_expenses';
    case CreateExpenses = 'create_expenses';
    case UpdateExpenses = 'update_expenses';
    case DeleteExpenses = 'delete_expenses';

    case ViewUsers = 'view_users';
    case CreateUsers = 'create_users';
    case UpdateUsers = 'update_users';

    case ViewAuditLogs = 'view_audit_logs';

    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
