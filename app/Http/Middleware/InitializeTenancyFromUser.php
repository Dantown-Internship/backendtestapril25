<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Tenancy;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * This API has no subdomains or per-tenant URLs - a request identifies its
 * company through the Sanctum token, not the domain. So instead of one of
 * stancl/tenancy's built-in domain/path identification middleware, tenancy
 * gets initialized here from the authenticated user's company, right after
 * auth:sanctum runs.
 */
class InitializeTenancyFromUser
{
    public function __construct(protected Tenancy $tenancy) {}

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || ! $user->company) {
            throw new UnauthorizedHttpException('', 'No company associated with this account.');
        }

        $this->tenancy->initialize($user->company);

        return $next($request);
    }
}
