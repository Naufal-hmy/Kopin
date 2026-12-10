<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PenjualanResource;
use App\Services\BelanjaService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly BelanjaService $belanjaService
    ) {}

    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'metode_bayar' => ['required', 'in:CASH,TRANSFER'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->belanjaService->checkout(
            $request->user(),
            $validated,
            $request->header('Idempotency-Key'),
            $request
        );

        return ApiResponse::success(
            new PenjualanResource($order),
            'Checkout berhasil dibuat.',
            201
        );
    }

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->belanjaService->listOrders(
            $request->user(),
            $request->only(['anggota_id', 'status_pesanan', 'per_page'])
        );

        return ApiResponse::success(
            PenjualanResource::collection($paginator->items()),
            'Daftar pesanan berhasil diambil.',
            200,
            [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $order = $this->belanjaService->getOrder($request->user(), $id);

        return ApiResponse::success(new PenjualanResource($order), 'Detail pesanan berhasil diambil.');
    }

    public function pay(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'metode' => ['required', 'in:CASH,TRANSFER'],
        ]);

        $pembayaran = $this->belanjaService->payOrder(
            $id,
            $request->user(),
            $validated,
            $request->header('Idempotency-Key'),
            $request
        );

        return ApiResponse::success($pembayaran, 'Pembayaran pesanan dicatat dan menunggu verifikasi.', 201);
    }

    public function verifyPayment(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:VERIFIED,REJECTED'],
        ]);

        $pembayaran = $this->belanjaService->verifyOrderPayment($id, $request->user(), $validated, $request);

        return ApiResponse::success($pembayaran, 'Verifikasi pembayaran pesanan selesai.');
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status_pesanan' => ['required', 'in:PROCESSING,COMPLETED,CANCELLED'],
            'alasan' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->belanjaService->updateOrderStatus(
            $id,
            $request->user(),
            $validated['status_pesanan'],
            $validated['alasan'] ?? null,
            $request
        );

        return ApiResponse::success(new PenjualanResource($order), 'Status pesanan berhasil diperbarui.');
    }
}
