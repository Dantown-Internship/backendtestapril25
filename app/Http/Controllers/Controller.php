<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use App\Traits\LogActivity;

abstract class Controller
{
    use ApiResponse, LogActivity;
}
