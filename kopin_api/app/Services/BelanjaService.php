<?php

namespace App\Services;

use App\Enums\JenisMutasi;
use App\Enums\KasArah;
use App\Enums\KeranjangStatus;
use App\Enums\MembershipStatus;
use App\Enums\PembayaranStatus;
use App\Enums\ProdukStatus;
use App\Enums\RoleName;
use App\Enums\StatusPembayaranPenjualan;
use App\Enums\StatusPesanan;
use App\Models\Anggota;
use App\Models\DetailKeranjang;
use App\Models\DetailPenjualan;
use App\Models\KasTransaksi;
use App\Models\Keranjang;
use App\Models\MutasiStok;
use App\Models\Notifikasi;
use App\Models\PembayaranPenjualan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BelanjaService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function getCart(User $user): Keranjang
    {
        $anggota = $this->requireActiveAnggota($user);

        return $this->getOrCreateActiveCart($anggota->id)->load('items.produk');
    }

    public function addCartItem(User $user, int $produkId, int $jumlah): Keranjang
    {
        $anggota = $this->requireActiveAnggota($user);

        return DB::transaction(function () use ($anggota, $produkId, $jumlah) {
            $produk = Produk::lockForUpdate()->findOrFail($produkId);
            if ($produk->status !== ProdukStatus::ACTIVE) {
                throw new HttpResponseException(
                    ApiResponse::error('Produk tidak aktif dan tidak dapat ditambahkan ke keranjang.', 422)
                );
            }

            $cart = $this->getOrCreateActiveCart($anggota->id);
            $item = DetailKeranjang::where('keranjang_id', $cart->id)
                ->where('produk_id', $produk->id)
                ->first();

            $totalJumlah = $jumlah + ($item?->jumlah ?? 0);
            if ($totalJumlah > $produk->stok_saat_ini) {
                throw new HttpResponseException(
                    ApiResponse::error("Stok {$produk->nama} tidak mencukupi (tersedia: {$produk->stok_saat_ini}).", 422)
                );
            }

            if ($item) {
                $item->update(['jumlah' => $totalJumlah]);
            } else {
                DetailKeranjang::create([
                    'keranjang_id' => $cart->id,
                    'produk_id' => $produk->id,
                    'jumlah' => $jumlah,
                ]);
            }

            return $cart->fresh('items.produk');
        });
    }

    public function updateCartItem(User $user, int $itemId, int $jumlah): Keranjang
    {
        $anggota = $this->requireActiveAnggota($user);

        return DB::transaction(function () use ($anggota, $itemId, $jumlah) {
            $item = DetailKeranjang::with('keranjang')->findOrFail($itemId);
            if ($item->keranjang->anggota_id !== $anggota->id
                || $item->keranjang->status !== KeranjangStatus::ACTIVE
            ) {
                throw new HttpResponseException(
                    ApiResponse::error('Item keranjang tidak ditemukan.', 404)
                );
            }

            $produk = Produk::lockForUpdate()->findOrFail($item->produk_id);
            if ($jumlah > $produk->stok_saat_ini) {
                throw new HttpResponseException(
                    ApiResponse::error("Stok {$produk->nama} tidak mencukupi (tersedia: {$produk->stok_saat_ini}).", 422)
                );
            }

            $item->update(['jumlah' => $jumlah]);

            return $item->keranjang->fresh('items.produk');
        });
    }

    public function removeCartItem(User $user, int $itemId): Keranjang
    {
        $anggota = $this->requireActiveAnggota($user);
        $item = DetailKeranjang::with('keranjang')->findOrFail($itemId);

        if ($item->keranjang->anggota_id !== $anggota->id
            || $item->keranjang->status !== KeranjangStatus::ACTIVE
        ) {
            throw new HttpResponseException(
                ApiResponse::error('Item keranjang tidak ditemukan.', 404)
            );
        }

        $cart = $item->keranjang;
        $item->delete();

        return $cart->fresh('items.produk');
    }

    /**
     * Checkout atomik: validasi stok dengan lockForUpdate, snapshot harga/SKU, kurangi stok.
     */
    public function checkout(User $user, array $data, ?string $idempotencyKey, Request $request): Penjualan
    {
        if ($idempotencyKey) {
            $existing = Penjualan::with(['details', 'anggota.user'])
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $anggota = $this->requireActiveAnggota($user);

        return DB::transaction(function () use ($anggota, $user, $data, $idempotencyKey, $request) {
            $cart = Keranjang::with('items')
                ->where('anggota_id', $anggota->id)
                ->where('status', KeranjangStatus::ACTIVE->value)
                ->lockForUpdate()
                ->first();

            if (! $cart || $cart->items->isEmpty()) {
                throw new HttpResponseException(
                    ApiResponse::error('Keranjang belanja masih kosong.', 422)
                );
            }

            $now = now();
            $subtotalSen = 0;
            $preparedItems = [];

            foreach ($cart->items as $item) {
                $produk = Produk::lockForUpdate()->findOrFail($item->produk_id);

                if ($produk->status !== ProdukStatus::ACTIVE) {
                    throw new HttpResponseException(
                        ApiResponse::error("Produk {$produk->nama} sudah tidak aktif.", 422)
                    );
                }

                if ($produk->stok_saat_ini < $item->jumlah) {
                    throw new HttpResponseException(
                        ApiResponse::error("Stok {$produk->nama} tidak mencukupi (tersedia: {$produk->stok_saat_ini}).", 422)
                    );
                }

                $hargaSen = (int) round((float) $produk->harga_jual * 100);
                $lineSen = $hargaSen * $item->jumlah;
                $subtotalSen += $lineSen;

                $preparedItems[] = [
                    'produk' => $produk,
                    'jumlah' => $item->jumlah,
                    'harga_satuan' => number_format($hargaSen / 100, 2, '.', ''),
                    'subtotal' => number_format($lineSen / 100, 2, '.', ''),
                ];
            }

            $totalDesimal = number_format($subtotalSen / 100, 2, '.', '');

            $penjualan = Penjualan::create([
                'nomor_transaksi' => $this->generateNomorPenjualan(),
                'anggota_id' => $anggota->id,
                'subtotal' => $totalDesimal,
                'diskon' => '0.00',
                'total' => $totalDesimal,
                'status_pesanan' => StatusPesanan::PENDING_PAYMENT,
                'status_pembayaran' => StatusPembayaranPenjualan::UNPAID,
                'metode_bayar' => $data['metode_bayar'],
                'dibuat_pada' => $now,
                'catatan' => $data['catatan'] ?? null,
                'idempotency_key' => $idempotencyKey ?: null,
            ]);

            foreach ($preparedItems as $entry) {
                /** @var Produk $produk */
                $produk = $entry['produk'];
                $stokSebelum = $produk->stok_saat_ini;
                $stokSesudah = $stokSebelum - $entry['jumlah'];

                DetailPenjualan::create([
                    'penjualan_id' => $penjualan->id,
                    'produk_id' => $produk->id,
                    'sku_snapshot' => $produk->sku,
                    'nama_produk_snapshot' => $produk->nama,
                    'harga_satuan' => $entry['harga_satuan'],
                    'jumlah' => $entry['jumlah'],
                    'subtotal' => $entry['subtotal'],
                ]);

                $produk->update(['stok_saat_ini' => $stokSesudah]);

                MutasiStok::create([
                    'nomor_mutasi' => $this->generateNomorMutasi(),
                    'produk_id' => $produk->id,
                    'jenis_mutasi' => JenisMutasi::KELUAR,
                    'jumlah' => $entry['jumlah'],
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'sumber_tipe' => 'PENJUALAN',
                    'sumber_id' => $penjualan->id,
                    'alasan' => "Checkout pesanan {$penjualan->nomor_transaksi}",
                    'dibuat_oleh' => $user->id,
                    'created_at' => $now,
                ]);
            }

            $cart->update(['status' => KeranjangStatus::CHECKED_OUT]);

            $this->auditService->catatRiwayatStatus(
                'penjualan',
                $penjualan->id,
                null,
                StatusPesanan::PENDING_PAYMENT->value,
                $user->id
            );

            $this->auditService->catatLog(
                'CHECKOUT',
                'penjualan',
                $penjualan->id,
                $user->id,
                null,
                ['nomor_transaksi' => $penjualan->nomor_transaksi, 'total' => $totalDesimal],
                $request
            );

            return $penjualan->load(['details', 'anggota.user']);
        });
    }

    public function listOrders(User $user, array $filters): LengthAwarePaginator
    {
        $user->loadMissing(['role', 'anggota']);
        $perPage = min((int) ($filters['per_page'] ?? 15), 50);

        $query = Penjualan::query()->with(['details', 'anggota.user:id,nama', 'pembayaran']);

        if ($user->hasRole(RoleName::ANGGOTA->value)) {
            $query->where('anggota_id', $user->anggota?->id ?? 0);
        } elseif (! empty($filters['anggota_id'])) {
            $query->where('anggota_id', (int) $filters['anggota_id']);
        }

        if (! empty($filters['status_pesanan'])) {
            $query->where('status_pesanan', $filters['status_pesanan']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    public function getOrder(User $user, int $id): Penjualan
    {
        $user->loadMissing(['role', 'anggota']);
        $order = Penjualan::with(['details', 'anggota.user:id,nama', 'pembayaran'])->findOrFail($id);

        if ($user->hasRole(RoleName::ANGGOTA->value) && $order->anggota_id !== ($user->anggota?->id ?? 0)) {
            throw new HttpResponseException(
                ApiResponse::error('Anda tidak memiliki izin untuk melihat pesanan anggota lain.', 403)
            );
        }

        return $order;
    }

    public function payOrder(int $penjualanId, User $aktor, array $data, ?string $idempotencyKey, Request $request): PembayaranPenjualan
    {
        if ($idempotencyKey) {
            $existing = PembayaranPenjualan::with('penjualan')
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($penjualanId, $aktor, $data, $idempotencyKey, $request) {
            $aktor->loadMissing(['role', 'anggota']);
            $order = Penjualan::lockForUpdate()->findOrFail($penjualanId);

            if ($aktor->hasRole(RoleName::ANGGOTA->value) && $order->anggota_id !== ($aktor->anggota?->id ?? 0)) {
                throw new HttpResponseException(
                    ApiResponse::error('Anda tidak memiliki izin untuk membayar pesanan anggota lain.', 403)
                );
            }

            if ($order->status_pesanan === StatusPesanan::CANCELLED) {
                throw new HttpResponseException(
                    ApiResponse::error('Pesanan sudah dibatalkan.', 422)
                );
            }

            if ($order->status_pembayaran === StatusPembayaranPenjualan::PAID) {
                throw new HttpResponseException(
                    ApiResponse::error('Pesanan ini sudah dibayar lunas.', 422)
                );
            }

            $now = now();
            $pembayaran = PembayaranPenjualan::create([
                'nomor_pembayaran' => $this->generateNomorPembayaran(),
                'penjualan_id' => $order->id,
                'metode' => $data['metode'],
                'nominal' => $order->total,
                'status' => PembayaranStatus::PENDING,
                'dibayar_pada' => $now,
                'idempotency_key' => $idempotencyKey ?: null,
            ]);

            $order->update(['status_pembayaran' => StatusPembayaranPenjualan::PENDING_VERIFICATION]);

            $this->auditService->catatLog(
                'CREATE_ORDER_PAYMENT',
                'pembayaran_penjualan',
                $pembayaran->id,
                $aktor->id,
                null,
                ['nomor_pembayaran' => $pembayaran->nomor_pembayaran, 'nominal' => (string) $order->total],
                $request
            );

            return $pembayaran->load('penjualan');
        });
    }

    public function verifyOrderPayment(int $pembayaranId, User $aktor, array $data, Request $request): PembayaranPenjualan
    {
        return DB::transaction(function () use ($pembayaranId, $aktor, $data, $request) {
            $pembayaran = PembayaranPenjualan::with('penjualan.anggota.user')
                ->lockForUpdate()
                ->findOrFail($pembayaranId);

            if ($pembayaran->penjualan->anggota->user_id === $aktor->id) {
                throw new HttpResponseException(
                    ApiResponse::error('Anda tidak dapat memverifikasi pembayaran milik sendiri.', 403)
                );
            }

            if ($pembayaran->status !== PembayaranStatus::PENDING) {
                throw new HttpResponseException(
                    ApiResponse::error('Pembayaran pesanan sudah diverifikasi sebelumnya.', 422)
                );
            }

            $targetStatus = PembayaranStatus::from($data['status']);
            $now = now();
            $order = Penjualan::lockForUpdate()->findOrFail($pembayaran->penjualan_id);

            if ($targetStatus === PembayaranStatus::VERIFIED) {
                $pembayaran->update([
                    'status' => PembayaranStatus::VERIFIED,
                    'diverifikasi_oleh' => $aktor->id,
                    'diverifikasi_pada' => $now,
                ]);

                $order->update([
                    'status_pembayaran' => StatusPembayaranPenjualan::PAID,
                    'status_pesanan' => StatusPesanan::PAID,
                ]);

                KasTransaksi::create([
                    'nomor_transaksi' => $this->generateNomorKas(),
                    'tanggal' => $now->toDateString(),
                    'arah' => KasArah::IN,
                    'kategori' => 'PENJUALAN',
                    'sumber_tipe' => 'PEMBAYARAN_PENJUALAN',
                    'sumber_id' => $pembayaran->id,
                    'nominal' => $pembayaran->nominal,
                    'keterangan' => "Pembayaran pesanan {$order->nomor_transaksi}",
                    'dicatat_oleh' => $aktor->id,
                    'created_at' => $now,
                ]);

                Notifikasi::create([
                    'user_id' => $pembayaran->penjualan->anggota->user_id,
                    'judul' => 'Pembayaran Pesanan Diverifikasi',
                    'pesan' => "Pembayaran pesanan {$order->nomor_transaksi} telah diverifikasi.",
                    'tipe' => 'PENJUALAN',
                    'referensi_tipe' => 'penjualan',
                    'referensi_id' => $order->id,
                    'created_at' => $now,
                ]);
            } else {
                $pembayaran->update([
                    'status' => PembayaranStatus::REJECTED,
                    'diverifikasi_oleh' => $aktor->id,
                    'diverifikasi_pada' => $now,
                ]);

                $order->update(['status_pembayaran' => StatusPembayaranPenjualan::UNPAID]);

                Notifikasi::create([
                    'user_id' => $pembayaran->penjualan->anggota->user_id,
                    'judul' => 'Pembayaran Pesanan Ditolak',
                    'pesan' => "Pembayaran pesanan {$order->nomor_transaksi} ditolak.",
                    'tipe' => 'PENJUALAN',
                    'referensi_tipe' => 'penjualan',
                    'referensi_id' => $order->id,
                    'created_at' => $now,
                ]);
            }

            $this->auditService->catatLog(
                'VERIFY_ORDER_PAYMENT',
                'pembayaran_penjualan',
                $pembayaran->id,
                $aktor->id,
                ['status' => 'PENDING'],
                ['status' => $targetStatus->value],
                $request
            );

            return $pembayaran->fresh('penjualan');
        });
    }

    public function updateOrderStatus(int $orderId, User $aktor, string $statusBaruRaw, ?string $alasan, Request $request): Penjualan
    {
        return DB::transaction(function () use ($orderId, $aktor, $statusBaruRaw, $alasan, $request) {
            $aktor->loadMissing(['role', 'anggota']);
            $order = Penjualan::with(['details', 'anggota'])->lockForUpdate()->findOrFail($orderId);
            $statusBaru = StatusPesanan::from($statusBaruRaw);
            $statusSebelum = $order->status_pesanan->value;

            if ($aktor->hasRole(RoleName::ANGGOTA->value)) {
                if ($order->anggota_id !== ($aktor->anggota?->id ?? 0)) {
                    throw new HttpResponseException(ApiResponse::error('Tidak berwenang.', 403));
                }
                if ($statusBaru !== StatusPesanan::CANCELLED || $order->status_pesanan !== StatusPesanan::PENDING_PAYMENT) {
                    throw new HttpResponseException(
                        ApiResponse::error('Anggota hanya dapat membatalkan pesanan yang belum dibayar.', 422)
                    );
                }
            }

            if ($order->status_pesanan === StatusPesanan::CANCELLED) {
                throw new HttpResponseException(
                    ApiResponse::error('Pesanan yang sudah dibatalkan tidak dapat diubah lagi.', 422)
                );
            }

            $now = now();

            if ($statusBaru === StatusPesanan::CANCELLED) {
                foreach ($order->details as $detail) {
                    $produk = Produk::lockForUpdate()->findOrFail($detail->produk_id);
                    $stokSebelum = $produk->stok_saat_ini;
                    $stokSesudah = $stokSebelum + $detail->jumlah;

                    $produk->update(['stok_saat_ini' => $stokSesudah]);

                    MutasiStok::create([
                        'nomor_mutasi' => $this->generateNomorMutasi(),
                        'produk_id' => $produk->id,
                        'jenis_mutasi' => JenisMutasi::RETUR,
                        'jumlah' => $detail->jumlah,
                        'stok_sebelum' => $stokSebelum,
                        'stok_sesudah' => $stokSesudah,
                        'sumber_tipe' => 'PEMBATALAN_PENJUALAN',
                        'sumber_id' => $order->id,
                        'alasan' => $alasan ?? "Pembatalan pesanan {$order->nomor_transaksi}",
                        'dibuat_oleh' => $aktor->id,
                        'created_at' => $now,
                    ]);
                }
            }

            $order->update([
                'status_pesanan' => $statusBaru,
                'diproses_oleh' => $aktor->id,
                'selesai_pada' => $statusBaru === StatusPesanan::COMPLETED ? $now : $order->selesai_pada,
            ]);

            $this->auditService->catatRiwayatStatus(
                'penjualan',
                $order->id,
                $statusSebelum,
                $statusBaru->value,
                $aktor->id,
                $alasan
            );

            $this->auditService->catatLog(
                'UPDATE_ORDER_STATUS',
                'penjualan',
                $order->id,
                $aktor->id,
                ['status_pesanan' => $statusSebelum],
                ['status_pesanan' => $statusBaru->value],
                $request
            );

            return $order->fresh(['details', 'anggota.user', 'pembayaran']);
        });
    }

    private function requireActiveAnggota(User $user): Anggota
    {
        $user->loadMissing('anggota');
        $anggota = $user->anggota;

        if (! $anggota || $anggota->status_keanggotaan !== MembershipStatus::ACTIVE) {
            throw new HttpResponseException(
                ApiResponse::error('Hanya anggota berstatus ACTIVE yang dapat berbelanja.', 403)
            );
        }

        return $anggota;
    }

    private function getOrCreateActiveCart(int $anggotaId): Keranjang
    {
        return Keranjang::firstOrCreate(
            ['anggota_id' => $anggotaId, 'status' => KeranjangStatus::ACTIVE->value]
        );
    }

    private function generateNomorPenjualan(): string
    {
        $tahun = now()->format('Y');
        $count = Penjualan::whereYear('created_at', $tahun)->count() + 1;

        return sprintf('ORD-%s-%06d', $tahun, $count);
    }

    private function generateNomorPembayaran(): string
    {
        $tahun = now()->format('Y');
        $count = PembayaranPenjualan::whereYear('created_at', $tahun)->count() + 1;

        return sprintf('PAY-ORD-%s-%06d', $tahun, $count);
    }

    private function generateNomorMutasi(): string
    {
        $tahun = now()->format('Y');
        $count = MutasiStok::whereYear('created_at', $tahun)->count() + 1;

        return sprintf('MUT-%s-%06d', $tahun, $count);
    }

    private function generateNomorKas(): string
    {
        $tahun = now()->format('Y');
        $count = KasTransaksi::whereYear('created_at', $tahun)->count() + 1;

        return sprintf('KAS-%s-%06d', $tahun, $count);
    }
}
