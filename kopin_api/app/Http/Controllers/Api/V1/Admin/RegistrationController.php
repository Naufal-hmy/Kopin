<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\VerifyRegistrationRequest;
use App\Http\Resources\Api\V1\AnggotaResource;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->authService->listRegistrations($request->only(['status', 'per_page']));

        return ApiResponse::success(
            AnggotaResource::collection($paginator->items()),
            'Daftar pendaftaran berhasil diambil.',
            200,
            [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]
        );
    }

    public function update(VerifyRegistrationRequest $request, int $id): JsonResponse
    {
        $anggota = $this->authService->verifyRegistration(
            $id,
            $request->validated(),
            $request->user(),
            $request
        );

        $pesan = $anggota->status_keanggotaan->value === 'ACTIVE'
            ? 'Pendaftaran anggota berhasil disetujui.'
            : 'Pendaftaran anggota berhasil ditolak.';

        return ApiResponse::success(new AnggotaResource($anggota), $pesan);
    }
}
