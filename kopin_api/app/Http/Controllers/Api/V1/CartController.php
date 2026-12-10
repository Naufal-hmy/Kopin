<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\KeranjangResource;
use App\Services\BelanjaService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        private readonly BelanjaService $belanjaService
    ) {}

    public function show(Request $request): JsonResponse
    {
        $cart = $this->belanjaService->getCart($request->user());

        return ApiResponse::success(new KeranjangResource($cart), 'Keranjang berhasil diambil.');
    }

    public function addItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'produk_id' => ['required', 'integer', 'exists:produk,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $this->belanjaService->addCartItem(
            $request->user(),
            (int) $validated['produk_id'],
            (int) $validated['jumlah']
        );

        return ApiResponse::success(new KeranjangResource($cart), 'Item ditambahkan ke keranjang.', 201);
    }

    public function updateItem(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $this->belanjaService->updateCartItem($request->user(), $id, (int) $validated['jumlah']);

        return ApiResponse::success(new KeranjangResource($cart), 'Jumlah item keranjang diperbarui.');
    }

    public function removeItem(Request $request, int $id): JsonResponse
    {
        $cart = $this->belanjaService->removeCartItem($request->user(), $id);

        return ApiResponse::success(new KeranjangResource($cart), 'Item dihapus dari keranjang.');
    }
}
