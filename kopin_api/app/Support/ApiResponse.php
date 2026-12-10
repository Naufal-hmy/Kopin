<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    /**
     * Format respons sukses standar KOPIN.
     */
    public static function success(
        mixed $data = null,
        string $message = 'Berhasil.',
        int $status = 200,
        mixed $meta = null
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
        ], $status);
    }

    /**
     * Format respons error standar KOPIN.
     */
    public static function error(
        string $message = 'Terjadi kesalahan.',
        int $status = 400,
        mixed $errors = null
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}
