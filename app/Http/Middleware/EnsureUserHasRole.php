<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\RoleEnum;
use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserHasRole
{
    use ApiResponse;

    /**
     * @param  Closure(Request): Response  $next
     * @param  string  ...$roles  RoleEnum values, e.g. Admin, Manager
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $this->errorResponse('Please login to continue.', [], 401);
        }

        $userRole = $user->role instanceof RoleEnum ? $user->role->value : (string) $user->role;

        if (! in_array($userRole, $roles, true)) {
            return $this->errorResponse('You do not have permission to access this resource.', [], 403);
        }

        return $next($request);
    }
}
