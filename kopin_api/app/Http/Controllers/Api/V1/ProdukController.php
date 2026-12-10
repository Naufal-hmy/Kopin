<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ProdukResource;
use App\Services\ProdukService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProdukController extends Controller
{
    public function __construct(
        private readonly ProdukService $produkService
    ) {}

    public function categories(): JsonResponse
    {
        return ApiResponse::success(
            $this->produkService->listCategories(),
            'Daftar kategori produk berhasil diambil.'
        );
    }

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->produkService->listProducts(
            $request->user(),
            $request->only(['status', 'kategori_id', 'q', 'per_page'])
        );

        return ApiResponse::success(
            ProdukResource::collection($paginator->items()),
            'Daftar produk berhasil diambil.',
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
        $produk = $this->produkService->getProduct($request->user(), $id);

        return ApiResponse::success(new ProdukResource($produk), 'Detail produk berhasil diambil.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kategori_produk_id' => ['required', 'integer', 'exists:kategori_produk,id'],
            'sku' => ['required', 'string', 'max:40', 'unique:produk,sku'],
            'nama' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_awal' => ['nullable', 'integer', 'min:0'],
            'stok_minimum' => ['nullable', 'integer', 'min:0'],
            'satuan' => ['required', 'string', 'max:20'],
            'status' => ['nullable', 'in:ACTIVE,INACTIVE'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $produk = $this->produkService->createProduct(
            $request->user(),
            $validated,
            $request,
            $request->file('foto')
        );

        return ApiResponse::success(new ProdukResource($produk), 'Produk berhasil ditambahkan.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'kategori_produk_id' => ['sometimes', 'integer', 'exists:kategori_produk,id'],
            'nama' => ['sometimes', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string'],
            'harga_jual' => ['sometimes', 'numeric', 'min:0'],
            'stok_minimum' => ['sometimes', 'integer', 'min:0'],
            'satuan' => ['sometimes', 'string', 'max:20'],
            'status' => ['sometimes', 'in:ACTIVE,INACTIVE'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $produk = $this->produkService->updateProduct(
            $id,
            $request->user(),
            $validated,
            $request,
            $request->file('foto')
        );

        return ApiResponse::success(new ProdukResource($produk), 'Produk berhasil diperbarui.');
    }

    public function storeStockMovement(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'jenis_mutasi' => ['required', 'in:MASUK,KELUAR,PENYESUAIAN,RETUR'],
            'jumlah' => ['required', 'integer', 'min:0'],
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        $mutasi = $this->produkService->catatMutasiStok($id, $request->user(), $validated, $request);

        return ApiResponse::success($mutasi, 'Mutasi stok berhasil dicatat.', 201);
    }

    public function stockMovements(Request $request): JsonResponse
    {
        $paginator = $this->produkService->listStockMovements($request->only(['produk_id', 'per_page']));

        return ApiResponse::success(
            $paginator->items(),
            'Riwayat mutasi stok berhasil diambil.',
            200,
            [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]
        );
    }
}
