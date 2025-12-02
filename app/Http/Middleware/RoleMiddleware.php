<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    /**
     * Pakai: ->middleware('role:admin') atau ->middleware('role:admin,lc')
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();

        // Belum login
        if (!$user) {
            return $this->deny($request, 401, 'Silakan login untuk mengakses halaman ini.');
        }

        // Normalisasi argumen roles:
        // - Bisa datang sebagai ['admin','lc'] atau ['admin,lc'] (tergantung cara pemanggilan)
        if (count($roles) === 1 && str_contains($roles[0] ?? '', ',')) {
            $roles = explode(',', $roles[0]);
        }

        $roles = array_values(array_filter(array_map(function ($r) {
            return strtolower(trim((string) $r));
        }, $roles)));

        // Jika tidak ada role yang diminta, lanjutkan saja (fail-open by design)
        if (empty($roles)) {
            return $next($request);
        }

        // Pastikan relasi roles termuat (hemat query)
        if (method_exists($user, 'roles')) {
            $user->loadMissing('roles:id,slug');
        }

        // Cek akses
        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole($roles)) {
            return $next($request);
        }

        return $this->deny($request, 403, 'Anda tidak memiliki hak akses yang diperlukan.');
    }

    /**
     * Balasan yang konsisten untuk web vs API/AJAX.
     */
    private function deny(Request $request, int $status, string $message)
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message], $status);
        }
        abort($status, $message);
    }
}
