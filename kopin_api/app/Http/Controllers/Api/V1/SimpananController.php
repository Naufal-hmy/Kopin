<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ReversalSimpananRequest;
use App\Http\Requests\Api\V1\StoreSimpananRequest;
use App\Http\Requests\Api\V1\VerifySimpananRequest;
use App\Http\Resources\Api\V1\JenisSimpananResource;
use App\Http\Resources\Api\V1\SimpananResource;
use App\Services\SimpananService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SimpananController extends Controller
{
    public function __construct(
        private readonly SimpananService $simpananService
    ) {}

    public function types(): JsonResponse
    {
        $types = $this->simpananService->listJenisAktif();

        return ApiResponse::success(
            JenisSimpananResource::collection($types),
            'Daftar jenis simpanan berhasil diambil.'
        );
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing(['role', 'anggota']);
        $paginator = $this->simpananService->listSimpanan(
            $user,
            $request->only(['anggota_id', 'status', 'jenis_simpanan_id', 'per_page'])
        );

        $saldo = null;
        if ($user->hasRole(RoleName::ANGGOTA->value) && $user->anggota) {
            $saldo = $this->simpananService->hitungSaldoAnggota($user->anggota->id);
        } elseif ($request->filled('anggota_id')) {
            $saldo = $this->simpananService->hitungSaldoAnggota((int) $request->input('anggota_id'));
        }

        return ApiResponse::success(
            SimpananResource::collection($paginator->items()),
            'Riwayat simpanan berhasil diambil.',
            200,
            [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'saldo' => $saldo,
            ]
        );
    }

    public function store(StoreSimpananRequest $request): JsonResponse
    {
        $simpanan = $this->simpananService->buatSetoran(
            $request->user(),
            $request->validated(),
            $request->header('Idempotency-Key'),
            $request
        );

        return ApiResponse::success(
            new SimpananResource($simpanan),
            'Permintaan setoran simpanan berhasil dibuat.',
            201
        );
    }

    public function verify(VerifySimpananRequest $request, int $id): JsonResponse
    {
        $simpanan = $this->simpananService->verifikasiSetoran(
            $id,
            $request->user(),
            $request->validated(),
            $request
        );

        $pesan = $simpanan->status->value === 'POSTED'
            ? 'Setoran simpanan berhasil diverifikasi dan diposting.'
            : 'Setoran simpanan ditolak.';

        return ApiResponse::success(new SimpananResource($simpanan), $pesan);
    }

    public function reversal(ReversalSimpananRequest $request, int $id): JsonResponse
    {
        $reversal = $this->simpananService->reversalSetoran(
            $id,
            $request->user(),
            $request->validated(),
            $request
        );

        return ApiResponse::success(
            new SimpananResource($reversal),
            'Reversal simpanan berhasil diposting.',
            201
        );
    }
}
