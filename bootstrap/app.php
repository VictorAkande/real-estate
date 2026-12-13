<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\EnsureErpPermission;
use App\Http\Middleware\EnsureErpStaffIsActive;
use App\Http\Middleware\EnsureIsTwoFactorAuthority;
use App\Http\Middleware\EnsureTwoFactorAuthenticationIsEnabled;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Worlden Settlers ERP: its own login, guard and staff accounts.
            Route::middleware('web')
                ->prefix('erp')
                ->name('erp.')
                ->group(base_path('routes/erp.php'));

            // Post-deploy hook for the GitHub FTP deploy (no session or CSRF; token-gated).
            Route::post('/_deploy/post-deploy', \App\Http\Controllers\DeployHookController::class)
                ->middleware('throttle:5,1')
                ->name('deploy.post-deploy');
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'two_factor' => EnsureTwoFactorAuthenticationIsEnabled::class,
            'two_factor_authority' => EnsureIsTwoFactorAuthority::class,
            'erp.can' => EnsureErpPermission::class,
            'erp.active' => EnsureErpStaffIsActive::class,
            'erp.password' => \App\Http\Middleware\EnsureErpPasswordIsChanged::class,
        ]);

        // Send signed-out ERP visitors to the ERP login, everyone else to the site login.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('erp', 'erp/*') ? route('erp.login') : route('login')
        );

        $middleware->redirectUsersTo(
            fn (Request $request) => $request->is('erp', 'erp/*') ? route('erp.dashboard') : route('dashboard')
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
