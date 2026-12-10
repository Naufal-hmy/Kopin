<?php

namespace Tests\Feature\Api\V1;

use App\Models\KategoriProduk;
use App\Models\Produk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProdukBelanjaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_produk_dan_mutasi_stok_tidak_boleh_negatif(): void
    {
        $petugas = User::where('email', 'petugas@kopin.test')->firstOrFail();
        $kat = KategoriProduk::firstOrFail();

        $buat = $this->actingAs($petugas)
            ->postJson('/api/v1/admin/products', [
                'kategori_produk_id' => $kat->id,
                'sku' => 'TEST-001',
                'nama' => 'Produk Tes',
                'harga_jual' => 12000,
                'stok_awal' => 10,
                'stok_minimum' => 2,
                'satuan' => 'pcs',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.stok_saat_ini', 10);

        $produkId = $buat->json('data.id');

        // Mutasi keluar melebihi stok gagal 422
        $this->actingAs($petugas)
            ->postJson("/api/v1/admin/products/{$produkId}/stock-movements", [
                'jenis_mutasi' => 'KELUAR',
                'jumlah' => 15,
                'alasan' => 'Tes stok negatif',
            ])
            ->assertStatus(422);

        // Mutasi masuk/keluar jumlah 0 gagal 422
        $this->actingAs($petugas)
            ->postJson("/api/v1/admin/products/{$produkId}/stock-movements", [
                'jenis_mutasi' => 'MASUK',
                'jumlah' => 0,
                'alasan' => 'Tes nol',
            ])
            ->assertStatus(422);

        // Upload & update foto produk
        Storage::fake('public');
        $foto = UploadedFile::fake()->image('beras.jpg', 200, 200);
        $update = $this->actingAs($petugas)
            ->post("/api/v1/admin/products/{$produkId}", [
                '_method' => 'PUT',
                'nama' => 'Produk Tes Updated',
                'harga_jual' => 15000,
                'foto' => $foto,
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Produk Tes Updated');

        $this->assertNotNull($update->json('data.foto_path'));
        Storage::disk('public')->assertExists($update->json('data.foto_path'));
    }

    public function test_checkout_mengurangi_stok_snapshot_harga_dan_pembatalan_mengembalikan_stok(): void
    {
        $anggota = User::where('email', 'anggota@kopin.test')->firstOrFail();
        $anggota2 = User::where('email', 'anggota2@kopin.test')->firstOrFail();
        $petugas = User::where('email', 'petugas@kopin.test')->firstOrFail();
        $produk = Produk::where('sku', 'SBK-001')->firstOrFail();
        $stokAwal = $produk->stok_saat_ini;

        // Tambah item melebihi stok ditolak
        $this->actingAs($anggota)
            ->postJson('/api/v1/cart/items', [
                'produk_id' => $produk->id,
                'jumlah' => $stokAwal + 5,
            ])
            ->assertStatus(422);

        // Tambah item valid
        $this->actingAs($anggota)
            ->postJson('/api/v1/cart/items', [
                'produk_id' => $produk->id,
                'jumlah' => 2,
            ])
            ->assertStatus(201);

        // Checkout idempoten
        $checkout = $this->actingAs($anggota)
            ->withHeader('Idempotency-Key', 'idem-ord-001')
            ->postJson('/api/v1/checkout', [
                'metode_bayar' => 'TRANSFER',
                'catatan' => 'Ambil sore',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status_pesanan', 'PENDING_PAYMENT')
            ->assertJsonPath('data.details.0.sku_snapshot', 'SBK-001');

        $orderId = $checkout->json('data.id');
        $this->assertSame($stokAwal - 2, $produk->fresh()->stok_saat_ini);

        // Anggota lain tidak bisa mengakses pesanan (403)
        $this->actingAs($anggota2)
            ->getJson("/api/v1/orders/{$orderId}")
            ->assertStatus(403);

        // Pembayaran & verifikasi oleh petugas
        $pay = $this->actingAs($anggota)
            ->postJson("/api/v1/orders/{$orderId}/payments", [
                'metode' => 'TRANSFER',
            ])
            ->assertStatus(201);

        $this->actingAs($petugas)
            ->postJson('/api/v1/order-payments/' . $pay->json('data.id') . '/verify', [
                'status' => 'VERIFIED',
            ])
            ->assertOk();

        $this->assertDatabaseHas('penjualan', [
            'id' => $orderId,
            'status_pesanan' => 'PAID',
            'status_pembayaran' => 'PAID',
        ]);

        // Pembatalan oleh petugas membuat mutasi RETUR & mengembalikan stok
        $this->actingAs($petugas)
            ->postJson("/api/v1/orders/{$orderId}/status", [
                'status_pesanan' => 'CANCELLED',
                'alasan' => 'Dibatalkan atas permintaan anggota',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_pesanan', 'CANCELLED');

        $this->assertSame($stokAwal, $produk->fresh()->stok_saat_ini);
        $this->assertDatabaseHas('mutasi_stok', [
            'produk_id' => $produk->id,
            'jenis_mutasi' => 'RETUR',
            'sumber_id' => $orderId,
        ]);
    }
}
