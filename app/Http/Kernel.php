<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * Global middleware yang selalu dieksekusi untuk setiap request.
     * (Susunan ini mengikuti standar Laravel modern.)
     */
    protected $middleware = [
        \App\Http\Middleware\TrustProxies::class,
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    /**
     * Kelompok middleware untuk web & api.
     */
    protected $middlewareGroups = [
        'web' => [
            // Cookies + Session (WAJIB untuk login/flash/CSRF)
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,

            // Opsional: auth session (mis. untuk rotate password/session)
            // \Illuminate\Session\Middleware\AuthenticateSession::class,

            // Share error dari session ke view (validasi form, dll.)
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,

            // Proteksi CSRF untuk form POST/PUT/PATCH/DELETE
            \App\Http\Middleware\VerifyCsrfToken::class,

            // Route model binding & implisit binding
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],

        'api' => [
            // Rate limit default API (aktifkan jika perlu)
            \Illuminate\Routing\Middleware\ThrottleRequests::class.':api',

            // Route model binding
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    /**
     * Alias middleware per-route.
     * Contoh pemakaian: ->middleware('auth'), ->middleware('role:admin,lc')
     */
    protected $middlewareAliases = [
        'auth'       => \App\Http\Middleware\Authenticate::class,
        'verified'   => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'role'       => \App\Http\Middleware\RoleMiddleware::class,

        // Tambahan umum (pakai bila perlu di route):
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'signed'           => \Illuminate\Routing\Middleware\ValidateSignature::class,
        'throttle'         => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'cache.headers'    => \Illuminate\Http\Middleware\SetCacheHeaders::class,
    ];
}
