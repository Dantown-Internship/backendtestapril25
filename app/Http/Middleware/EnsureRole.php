<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Allow only the given roles through.
     *
     * Usage: ->middleware('role:Admin') or ->middleware('role:Manager,Admin')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(
            $request->user() && in_array($request->user()->role->value, $roles, true),
            403,
            'You do not have permission to perform this action.'
        );

        return $next($request);
    }
}
