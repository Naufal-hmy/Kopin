<?php

namespace App\Services;

use App\Enums\JenisMutasi;
use App\Enums\ProdukStatus;
use App\Enums\RoleName;
use App\Models\KategoriProduk;
use App\Models\MutasiStok;
use App\Models\Produk;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProdukService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function listCategories()
    {
        return KategoriProduk::where('aktif', true)->orderBy('nama')->get();
    }

    public function listProducts(User $user, array $filters): LengthAwarePaginator
    {
        $user->loadMissing('role');
        $perPage = min((int) ($filters['per_page'] ?? 15), 50);

        $query = Produk::query()->with('kategori');

        if ($user->hasRole(RoleName::ANGGOTA->value)) {
            $query->where('status', ProdukStatus::ACTIVE->value);
        } elseif (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['kategori_id'])) {
            $query->where('kategori_produk_id', (int) $filters['kategori_id']);
        }

        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $query->where(function ($sub) use ($q) {
                $sub->where('nama', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%");
            });
        }

        return $query->orderBy('nama')->paginate($perPage);
    }

    public function getProduct(User $user, int $id): Produk
    {
        $user->loadMissing('role');
        $produk = Produk::with('kategori')->findOrFail($id);

        if ($user->hasRole(RoleName::ANGGOTA->value) && $produk->status !== ProdukStatus::ACTIVE) {
            throw new HttpResponseException(
                ApiResponse::error('Produk tidak ditemukan.', 404)
            );
        }

        return $produk;
    }

    public function createProduct(User $aktor, array $data, Request $request, ?UploadedFile $foto = null): Produk
    {
        return DB::transaction(function () use ($aktor, $data, $request, $foto) {
            $stokAwal = (int) ($data['stok_awal'] ?? 0);
            $fotoPath = $foto ? $foto->store('produk', 'public') : null;

            $produk = Produk::create([
                'kategori_produk_id' => (int) $data['kategori_produk_id'],
                'sku' => strtoupper(trim($data['sku'])),
                'nama' => trim($data['nama']),
                'deskripsi' => $data['deskripsi'] ?? null,
                'foto_path' => $fotoPath,
                'harga_jual' => number_format((float) $data['harga_jual'], 2, '.', ''),
                'stok_saat_ini' => $stokAwal,
                'stok_minimum' => (int) ($data['stok_minimum'] ?? 0),
                'satuan' => trim($data['satuan']),
                'status' => ProdukStatus::from($data['status'] ?? ProdukStatus::ACTIVE->value),
            ]);

            if ($stokAwal > 0) {
                MutasiStok::create([
                    'nomor_mutasi' => $this->generateNomorMutasi(),
                    'produk_id' => $produk->id,
                    'jenis_mutasi' => JenisMutasi::MASUK,
                    'jumlah' => $stokAwal,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $stokAwal,
                    'sumber_tipe' => 'PRODUK_BARU',
                    'sumber_id' => $produk->id,
                    'alasan' => 'Stok awal produk',
                    'dibuat_oleh' => $aktor->id,
                    'created_at' => now(),
                ]);
            }

            $this->auditService->catatLog(
                'CREATE_PRODUCT',
                'produk',
                $produk->id,
                $aktor->id,
                null,
                ['sku' => $produk->sku, 'nama' => $produk->nama, 'stok_awal' => $stokAwal],
                $request
            );

            return $produk->load('kategori');
        });
    }

    public function updateProduct(int $id, User $aktor, array $data, Request $request, ?UploadedFile $foto = null): Produk
    {
        return DB::transaction(function () use ($id, $aktor, $data, $request, $foto) {
            $produk = Produk::lockForUpdate()->findOrFail($id);
            $sebelum = $produk->only(['nama', 'harga_jual', 'stok_minimum', 'satuan', 'status', 'foto_path']);

            $payload = [];
            foreach (['kategori_produk_id', 'nama', 'deskripsi', 'stok_minimum', 'satuan'] as $field) {
                if (array_key_exists($field, $data)) {
                    $payload[$field] = $data[$field];
                }
            }
            if (array_key_exists('harga_jual', $data)) {
                $payload['harga_jual'] = number_format((float) $data['harga_jual'], 2, '.', '');
            }
            if (array_key_exists('status', $data)) {
                $payload['status'] = ProdukStatus::from($data['status']);
            }
            if ($foto) {
                if ($produk->foto_path) {
                    Storage::disk('public')->delete($produk->foto_path);
                }
                $payload['foto_path'] = $foto->store('produk', 'public');
            }

            $produk->update($payload);

            $this->auditService->catatLog(
                'UPDATE_PRODUCT',
                'produk',
                $produk->id,
                $aktor->id,
                $sebelum,
                $produk->only(['nama', 'harga_jual', 'stok_minimum', 'satuan', 'status']),
                $request
            );

            return $produk->fresh('kategori');
        });
    }

    public function catatMutasiStok(int $produkId, User $aktor, array $data, Request $request): MutasiStok
    {
        return DB::transaction(function () use ($produkId, $aktor, $data, $request) {
            $produk = Produk::lockForUpdate()->findOrFail($produkId);
            $jenis = JenisMutasi::from($data['jenis_mutasi']);
            $jumlah = (int) $data['jumlah'];
            $stokSebelum = $produk->stok_saat_ini;

            if ($jenis !== JenisMutasi::PENYESUAIAN && $jumlah <= 0) {
                throw new HttpResponseException(
                    ApiResponse::error('Jumlah mutasi harus lebih besar dari 0.', 422)
                );
            }

            if ($jenis === JenisMutasi::KELUAR) {
                $stokSesudah = $stokSebelum - $jumlah;
            } elseif ($jenis === JenisMutasi::PENYESUAIAN) {
                $stokSesudah = $jumlah;
                if ($stokSesudah === $stokSebelum) {
                    throw new HttpResponseException(
                        ApiResponse::error('Stok penyesuaian sama dengan stok saat ini.', 422)
                    );
                }
                $jumlah = abs($stokSesudah - $stokSebelum);
            } else {
                $stokSesudah = $stokSebelum + $jumlah;
            }

            if ($stokSesudah < 0) {
                throw new HttpResponseException(
                    ApiResponse::error('Stok tidak mencukupi (stok tidak boleh negatif).', 422)
                );
            }

            $produk->update(['stok_saat_ini' => $stokSesudah]);

            $mutasi = MutasiStok::create([
                'nomor_mutasi' => $this->generateNomorMutasi(),
                'produk_id' => $produk->id,
                'jenis_mutasi' => $jenis,
                'jumlah' => $jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'sumber_tipe' => 'MANUAL',
                'alasan' => $data['alasan'],
                'dibuat_oleh' => $aktor->id,
                'created_at' => now(),
            ]);

            $this->auditService->catatLog(
                'STOCK_MOVEMENT',
                'mutasi_stok',
                $mutasi->id,
                $aktor->id,
                ['stok' => $stokSebelum],
                ['stok' => $stokSesudah, 'jenis' => $jenis->value],
                $request
            );

            return $mutasi->load(['produk', 'pembuat:id,nama']);
        });
    }

    public function listStockMovements(array $filters): LengthAwarePaginator
    {
        $perPage = min((int) ($filters['per_page'] ?? 15), 50);

        return MutasiStok::query()
            ->with(['produk:id,sku,nama', 'pembuat:id,nama'])
            ->when(! empty($filters['produk_id']), fn ($q) => $q->where('produk_id', (int) $filters['produk_id']))
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    private function generateNomorMutasi(): string
    {
        $tahun = now()->format('Y');
        $count = MutasiStok::whereYear('created_at', $tahun)->count() + 1;

        return sprintf('MUT-%s-%06d', $tahun, $count);
    }
}
