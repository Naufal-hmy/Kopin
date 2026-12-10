<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DecidePinjamanRequest;
use App\Http\Requests\Api\V1\StorePinjamanRequest;
use App\Http\Resources\Api\V1\PinjamanResource;
use App\Services\PinjamanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PinjamanController extends Controller
{
    public function __construct(
        private readonly PinjamanService $pinjamanService
    ) {}

    public function policies(): JsonResponse
    {
        return ApiResponse::success(
            $this->pinjamanService->listPolicies(),
            'Kebijakan pinjaman aktif berhasil diambil.'
        );
    }

    public function simulate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pengaturan_pinjaman_id' => ['nullable', 'integer', 'exists:pengaturan_pinjaman,id'],
            'nominal_pokok' => ['required', 'integer', 'min:1'],
            'tenor_bulan' => ['required', 'integer', 'min:1'],
        ]);

        return ApiResponse::success(
            $this->pinjamanService->simulate($validated),
            'Simulasi pinjaman berhasil dihitung.'
        );
    }

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->pinjamanService->listLoans(
            $request->user(),
            $request->only(['anggota_id', 'status_pengajuan', 'status_pinjaman', 'per_page'])
        );

        return ApiResponse::success(
            PinjamanResource::collection($paginator->items()),
            'Daftar pinjaman berhasil diambil.',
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
        $pinjaman = $this->pinjamanService->getLoanDetail($request->user(), $id);

        return ApiResponse::success(new PinjamanResource($pinjaman), 'Detail pinjaman berhasil diambil.');
    }

    public function store(StorePinjamanRequest $request): JsonResponse
    {
        $pinjaman = $this->pinjamanService->ajukanPinjaman(
            $request->user(),
            $request->validated(),
            $request->header('Idempotency-Key'),
            $request
        );

        return ApiResponse::success(
            new PinjamanResource($pinjaman),
            'Pengajuan pinjaman berhasil dikirim.',
            201
        );
    }

    public function decision(DecidePinjamanRequest $request, int $id): JsonResponse
    {
        $pinjaman = $this->pinjamanService->putuskanPinjaman(
            $id,
            $request->user(),
            $request->validated(),
            $request
        );

        $pesan = $pinjaman->status_pengajuan->value === 'APPROVED'
            ? 'Pengajuan pinjaman disetujui.'
            : 'Pengajuan pinjaman ditolak.';

        return ApiResponse::success(new PinjamanResource($pinjaman), $pesan);
    }

    public function disburse(Request $request, int $id): JsonResponse
    {
        $pinjaman = $this->pinjamanService->cairkanPinjaman($id, $request->user(), $request);

        return ApiResponse::success(
            new PinjamanResource($pinjaman),
            'Pinjaman berhasil dicairkan dan jadwal angsuran telah dibuat.'
        );
    }
}
