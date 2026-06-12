<?php

namespace App\Enums;

use App\Traits\EnumHelper;

enum AuditActionEnum: string
{
    use EnumHelper;

    case UPDATED = 'UPDATED';

    case DELETED = 'DELETED';
}
