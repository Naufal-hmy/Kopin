<?php

namespace Tests\Feature\Api\V1;

use App\Models\Notifikasi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_laporan_dan_audit_log_hanya_admin_serta_notifikasi_user(): void
    {
        $admin = User::where('email', 'admin@kopin.test')->firstOrFail();
        $petugas = User::where('email', 'petugas@kopin.test')->firstOrFail();
        $anggota = User::where('email', 'anggota@kopin.test')->firstOrFail();

        // Petugas dan anggota tidak bisa akses laporan summary/audit log admin
        $this->actingAs($anggota)->getJson('/api/v1/admin/reports/summary')->assertStatus(403);
        $this->actingAs($petugas)->getJson('/api/v1/admin/audit-logs')->assertStatus(403);

        // Admin bisa akses seluruh laporan
        $this->actingAs($admin)
            ->getJson('/api/v1/admin/reports/summary')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'anggota_aktif',
                    'pendaftaran_pending',
                    'total_simpanan',
                    'pinjaman_aktif',
                    'total_penjualan',
                    'kas_bersih',
                ],
            ]);

        $this->actingAs($admin)->getJson('/api/v1/admin/reports/savings')->assertOk();
        $this->actingAs($admin)->getJson('/api/v1/admin/reports/loans')->assertOk();
        $this->actingAs($admin)->getJson('/api/v1/admin/reports/sales')->assertOk();
        $this->actingAs($admin)->getJson('/api/v1/admin/reports/stock')->assertOk();
        $this->actingAs($admin)->getJson('/api/v1/admin/audit-logs')->assertOk();

        // Ekspor PDF laporan (hanya admin)
        $this->actingAs($anggota)->get('/api/v1/admin/reports/savings/pdf')->assertStatus(403);
        $this->actingAs($admin)
            ->get('/api/v1/admin/reports/savings/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Notifikasi pribadi
        $notif = Notifikasi::create([
            'user_id' => $anggota->id,
            'judul' => 'Info Tes',
            'pesan' => 'Pesan notifikasi',
            'tipe' => 'UMUM',
            'created_at' => now(),
        ]);

        $this->actingAs($anggota)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('meta.unread_count', 1);

        $this->actingAs($anggota)
            ->patchJson("/api/v1/notifications/{$notif->id}/read")
            ->assertOk();

        $this->assertNotNull($notif->fresh()->dibaca_pada);
    }
}
