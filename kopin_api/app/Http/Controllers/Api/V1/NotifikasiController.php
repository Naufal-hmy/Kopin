<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 50);

        $paginator = Notifikasi::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate($perPage);

        $unreadCount = Notifikasi::where('user_id', $request->user()->id)
            ->whereNull('dibaca_pada')
            ->count();

        return ApiResponse::success(
            $paginator->items(),
            'Daftar notifikasi berhasil diambil.',
            200,
            [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'unread_count' => $unreadCount,
            ]
        );
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        $notif = Notifikasi::where('user_id', $request->user()->id)->findOrFail($id);

        if ($notif->dibaca_pada === null) {
            $notif->update(['dibaca_pada' => now()]);
        }

        return ApiResponse::success($notif, 'Notifikasi ditandai sudah dibaca.');
    }
}
