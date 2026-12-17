<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
        then: function () {
            // Module Vault — route riêng, KHÔNG nằm trong routes/api.php để giữ
            // module hoàn toàn tách biệt (auth guard riêng, không thừa hưởng
            // middleware/group của site chính).
            Illuminate\Support\Facades\Route::middleware('api')
                ->group(__DIR__ . '/../routes/vault.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectTo(guests: '/landing/ctv');
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'nova.staff' => \App\Http\Middleware\EnsureNovaStaffAccess::class,
            'extension.device' => \App\Http\Middleware\AuthenticateExtensionDevice::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
