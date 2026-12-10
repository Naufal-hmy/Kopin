<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateProfileRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load(['role', 'anggota']);

        return ApiResponse::success(new UserResource($user), 'Profil berhasil diambil.');
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->authService->updateProfile($request->user(), $request->validated(), $request);

        return ApiResponse::success(new UserResource($user), 'Profil berhasil diperbarui.');
    }
}
