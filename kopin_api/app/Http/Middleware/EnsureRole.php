<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Memastikan pengguna aktif dan memiliki salah satu role yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Anda harus login terlebih dahulu.', 401);
        }

        if (! $user->isActive()) {
            return ApiResponse::error('Akun Anda tidak aktif atau diblokir.', 403);
        }

        $user->loadMissing('role');

        if (! $user->hasRole($roles)) {
            return ApiResponse::error('Anda tidak memiliki izin untuk mengakses fitur ini.', 403);
        }

        return $next($request);
    }
}
