<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\InitializeTenancyFromUser;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'tenant' => InitializeTenancyFromUser::class,
            'role' => EnsureUserHasRole::class,
        ]);

        // Tenancy has to be initialized before route model binding resolves
        // {expense}/{user} - otherwise SubstituteBindings runs first, the
        // TenantScope global scope is a no-op (tenancy not initialized yet),
        // and a valid ID from another company binds just fine.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: InitializeTenancyFromUser::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
