<?php

namespace App\Enums;

use App\Traits\EnumHelper;

enum UserRoleEnum: string
{
    use EnumHelper;

    case ADMIN = 'ADMIN';

    case MANAGER = 'MANAGER';

    case EMPLOYEE = 'EMPLOYEE';
}
