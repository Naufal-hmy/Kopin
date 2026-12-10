<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PinjamanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_siklus_pinjaman_dari_pengajuan_hingga_lunas_dan_aturan_bisnis(): void
    {
        $anggota = User::where('email', 'anggota@kopin.test')->firstOrFail();
        $anggota2 = User::where('email', 'anggota2@kopin.test')->firstOrFail();
        $petugas = User::where('email', 'petugas@kopin.test')->firstOrFail();
        $admin = User::where('email', 'admin@kopin.test')->firstOrFail();

        // 1. Ajukan di bawah plafon min ditolak 422
        $this->actingAs($anggota)
            ->postJson('/api/v1/loans', [
                'nominal_pokok' => 100000,
                'tenor_bulan' => 3,
                'tujuan' => 'Modal',
            ])
            ->assertStatus(422);

        // 2. Pengajuan valid Rp1.000.000 tenor 3 bulan
        $ajukan = $this->actingAs($anggota)
            ->postJson('/api/v1/loans', [
                'nominal_pokok' => 1000000,
                'tenor_bulan' => 3,
                'tujuan' => 'Modal usaha warung',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status_pengajuan', 'SUBMITTED')
            ->assertJsonPath('data.status_pinjaman', null)
            ->assertJsonPath('data.total_kewajiban', '1030000.00');

        $pinjamanId = $ajukan->json('data.id');

        // 3. Anggota lain tidak boleh melihat detail pinjaman ini (403)
        $this->actingAs($anggota2)
            ->getJson("/api/v1/loans/{$pinjamanId}")
            ->assertStatus(403);

        // 4. Petugas tidak boleh memutuskan persetujuan pinjaman (403)
        $this->actingAs($petugas)
            ->postJson("/api/v1/admin/loans/{$pinjamanId}/decision", [
                'status_pengajuan' => 'APPROVED',
            ])
            ->assertStatus(403);

        // 5. Admin menyetujui pinjaman
        $this->actingAs($admin)
            ->postJson("/api/v1/admin/loans/{$pinjamanId}/decision", [
                'status_pengajuan' => 'APPROVED',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_pengajuan', 'APPROVED');

        // 6. Petugas mencatat pencairan -> jadwal angsuran dibuat sekali
        $cair = $this->actingAs($petugas)
            ->postJson("/api/v1/admin/loans/{$pinjamanId}/disburse")
            ->assertOk()
            ->assertJsonPath('data.status_pinjaman', 'ACTIVE');

        $angsuranList = $cair->json('data.angsuran');
        $this->assertCount(3, $angsuranList);

        // Pencairan kedua kali ditolak
        $this->actingAs($petugas)
            ->postJson("/api/v1/admin/loans/{$pinjamanId}/disburse")
            ->assertStatus(422);

        // 7. Pembayaran parsial ditolak (422)
        $angsuran1 = $angsuranList[0];
        $this->actingAs($anggota)
            ->postJson("/api/v1/installments/{$angsuran1['id']}/payments", [
                'nominal' => 100000,
                'metode' => 'TRANSFER',
            ])
            ->assertStatus(422);

        // 8. Bayar penuh seluruh 3 angsuran & verifikasi
        foreach ($angsuranList as $angsuran) {
            $bayar = $this->actingAs($anggota)
                ->postJson("/api/v1/installments/{$angsuran['id']}/payments", [
                    'nominal' => $angsuran['total_tagihan'],
                    'metode' => 'TRANSFER',
                ])
                ->assertStatus(201);

            $payId = $bayar->json('data.id');

            $this->actingAs($petugas)
                ->postJson("/api/v1/installment-payments/{$payId}/verify", [
                    'status' => 'VERIFIED',
                ])
                ->assertOk()
                ->assertJsonPath('data.status', 'VERIFIED');

            // Verifikasi ganda ditolak (TC-017)
            $this->actingAs($petugas)
                ->postJson("/api/v1/installment-payments/{$payId}/verify", [
                    'status' => 'VERIFIED',
                ])
                ->assertStatus(422);
        }

        // 9. Setelah seluruh angsuran lunas, pinjaman menjadi PAID_OFF
        $this->actingAs($anggota)
            ->getJson("/api/v1/loans/{$pinjamanId}")
            ->assertOk()
            ->assertJsonPath('data.status_pinjaman', 'PAID_OFF');
    }
}
