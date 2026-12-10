<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    /**
     * Memastikan akun pengguna berstatus ACTIVE untuk memakai API privat.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Anda harus login terlebih dahulu.', 401);
        }

        if (! $user->isActive()) {
            return ApiResponse::error('Akun Anda tidak aktif atau diblokir.', 403);
        }

        return $next($request);
    }
}
