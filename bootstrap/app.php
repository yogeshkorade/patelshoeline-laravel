<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.auth' => \App\Http\Middleware\AdminAuth::class,
            'admin.full' => \App\Http\Middleware\EnsureAdminFull::class,
            'customer.auth' => \App\Http\Middleware\CustomerAuth::class,
            'api.admin' => \App\Http\Middleware\EnsureApiAdmin::class,
            'api.staff' => \App\Http\Middleware\EnsureApiStaff::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(function () {
            $user = auth()->user();
            if ($user && $user->isStaff()) {
                return $user->isSalesExecutive()
                    ? route('admin.orders.index')
                    : route('admin.dashboard');
            }

            return route('account.orders');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
