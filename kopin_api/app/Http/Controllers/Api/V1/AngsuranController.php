<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PayAngsuranRequest;
use App\Http\Requests\Api\V1\VerifyPembayaranRequest;
use App\Http\Resources\Api\V1\AngsuranResource;
use App\Http\Resources\Api\V1\PembayaranAngsuranResource;
use App\Services\PinjamanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AngsuranController extends Controller
{
    public function __construct(
        private readonly PinjamanService $pinjamanService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->pinjamanService->listInstallments(
            $request->user(),
            $request->only(['pinjaman_id', 'status', 'per_page'])
        );

        return ApiResponse::success(
            AngsuranResource::collection($paginator->items()),
            'Daftar angsuran berhasil diambil.',
            200,
            [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]
        );
    }

    public function pay(PayAngsuranRequest $request, int $id): JsonResponse
    {
        $pembayaran = $this->pinjamanService->bayarAngsuran(
            $id,
            $request->user(),
            $request->validated(),
            $request->header('Idempotency-Key'),
            $request
        );

        return ApiResponse::success(
            new PembayaranAngsuranResource($pembayaran),
            'Pembayaran angsuran berhasil dicatat dan menunggu verifikasi.',
            201
        );
    }

    public function verify(VerifyPembayaranRequest $request, int $id): JsonResponse
    {
        $pembayaran = $this->pinjamanService->verifikasiPembayaran(
            $id,
            $request->user(),
            $request->validated(),
            $request
        );

        $pesan = $pembayaran->status->value === 'VERIFIED'
            ? 'Pembayaran angsuran berhasil diverifikasi.'
            : 'Pembayaran angsuran ditolak.';

        return ApiResponse::success(new PembayaranAngsuranResource($pembayaran), $pesan);
    }
}
