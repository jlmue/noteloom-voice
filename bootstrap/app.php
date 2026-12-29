<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Fortify offers no limiter for these and names its routes after adding them, so names are looked up afresh.
            Route::getRoutes()->refreshNameLookups();

            foreach (['register.store', 'password.email', 'password.update'] as $name) {
                Route::getRoutes()->getByName($name)?->middleware('throttle:accounts');
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Both are written by the browser: the colour theme and the chosen language.
        $middleware->encryptCookies(except: ['appearance', 'locale']);

        // The language is decided before a guest is sent to the login page.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, SetLocale::class);

        $middleware->web(append: [
            SetLocale::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            AddSecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
