<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class Authenticate extends Middleware
{
    /**
     * Tentukan URL redirect saat user belum terautentikasi.
     * - Request JSON/AJAX -> return null (Laravel balas 401)
     * - Prefix "api/*"     -> return null (Laravel balas 401 JSON)
     * - Web biasa          -> redirect ke route('login') jika tersedia
     */
    protected function redirectTo(Request $request): ?string
    {
        // Jika request mengharapkan JSON (AJAX, fetch, dll.) -> 401 tanpa redirect
        if ($request->expectsJson()) {
            return null;
        }

        // Jika endpoint API -> 401 tanpa redirect
        if ($request->is('api/*')) {
            return null;
        }

        // Untuk web biasa, arahkan ke halaman login jika rutenya ada
        if (Route::has('login')) {
            return route('login');
        }

        // Fallback: 401 tanpa redirect
        return null;
    }
}
