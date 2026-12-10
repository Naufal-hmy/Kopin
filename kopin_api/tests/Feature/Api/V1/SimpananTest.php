<?php

namespace Tests\Feature\Api\V1;

use App\Models\JenisSimpanan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimpananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tc007_setoran_nominal_nol_atau_negatif_ditolak(): void
    {
        $anggota = User::where('email', 'anggota@kopin.test')->firstOrFail();
        $sukarela = JenisSimpanan::where('kode', 'SUKARELA')->firstOrFail();

        $this->actingAs($anggota)
            ->postJson('/api/v1/savings', [
                'jenis_simpanan_id' => $sukarela->id,
                'nominal' => 0,
                'metode_bayar' => 'TRANSFER',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['nominal']]);

        $this->actingAs($anggota)
            ->postJson('/api/v1/savings', [
                'jenis_simpanan_id' => $sukarela->id,
                'nominal' => -50000,
                'metode_bayar' => 'CASH',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['nominal']]);
    }

    public function test_tc008_setoran_diverifikasi_menambah_saldo_tepat_satu_kali_dan_idempoten(): void
    {
        $anggota = User::where('email', 'anggota@kopin.test')->firstOrFail();
        $petugas = User::where('email', 'petugas@kopin.test')->firstOrFail();
        $sukarela = JenisSimpanan::where('kode', 'SUKARELA')->firstOrFail();

        $create = $this->actingAs($anggota)
            ->withHeader('Idempotency-Key', 'idem-smp-001')
            ->postJson('/api/v1/savings', [
                'jenis_simpanan_id' => $sukarela->id,
                'nominal' => 150000,
                'metode_bayar' => 'TRANSFER',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'PENDING');

        $simpananId = $create->json('data.id');

        // Idempotency-Key sama mengembalikan transaksi yang sama tanpa duplikat
        $dup = $this->actingAs($anggota)
            ->withHeader('Idempotency-Key', 'idem-smp-001')
            ->postJson('/api/v1/savings', [
                'jenis_simpanan_id' => $sukarela->id,
                'nominal' => 150000,
                'metode_bayar' => 'TRANSFER',
            ])
            ->assertStatus(201);

        $this->assertSame($simpananId, $dup->json('data.id'));

        // Verifikasi oleh petugas
        $this->actingAs($petugas)
            ->postJson("/api/v1/savings/{$simpananId}/verify", [
                'status' => 'POSTED',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'POSTED');

        // Verifikasi kedua kali gagal
        $this->actingAs($petugas)
            ->postJson("/api/v1/savings/{$simpananId}/verify", [
                'status' => 'POSTED',
            ])
            ->assertStatus(422);

        $this->actingAs($anggota)
            ->getJson('/api/v1/savings')
            ->assertOk()
            ->assertJsonPath('meta.saldo.total_saldo', '150000.00')
            ->assertJsonPath('meta.saldo.sukarela', '150000.00');

        $this->assertDatabaseHas('kas_transaksi', [
            'sumber_tipe' => 'SIMPANAN',
            'sumber_id' => $simpananId,
            'arah' => 'IN',
        ]);
    }

    public function test_tc009_setoran_ditolak_tidak_mengubah_saldo(): void
    {
        $anggota = User::where('email', 'anggota@kopin.test')->firstOrFail();
        $petugas = User::where('email', 'petugas@kopin.test')->firstOrFail();
        $wajib = JenisSimpanan::where('kode', 'WAJIB')->firstOrFail();

        $create = $this->actingAs($anggota)
            ->postJson('/api/v1/savings', [
                'jenis_simpanan_id' => $wajib->id,
                'nominal' => 50000,
                'periode' => '2026-12',
                'metode_bayar' => 'TRANSFER',
            ])
            ->assertStatus(201);

        $simpananId = $create->json('data.id');

        $this->actingAs($petugas)
            ->postJson("/api/v1/savings/{$simpananId}/verify", [
                'status' => 'REJECTED',
                'catatan' => 'Bukti transfer tidak terbaca',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'REJECTED');

        $this->actingAs($anggota)
            ->getJson('/api/v1/savings')
            ->assertOk()
            ->assertJsonPath('meta.saldo.total_saldo', '0.00');
    }

    public function test_simpanan_pokok_hanya_satu_kali_dan_reversal_mengurangi_saldo(): void
    {
        $anggota = User::where('email', 'anggota@kopin.test')->firstOrFail();
        $petugas = User::where('email', 'petugas@kopin.test')->firstOrFail();
        $pokok = JenisSimpanan::where('kode', 'POKOK')->firstOrFail();

        $first = $this->actingAs($anggota)
            ->postJson('/api/v1/savings', [
                'jenis_simpanan_id' => $pokok->id,
                'nominal' => 100000,
                'metode_bayar' => 'CASH',
            ])
            ->assertStatus(201);

        $pokokId = $first->json('data.id');

        // Setoran pokok kedua ditolak
        $this->actingAs($anggota)
            ->postJson('/api/v1/savings', [
                'jenis_simpanan_id' => $pokok->id,
                'nominal' => 100000,
                'metode_bayar' => 'CASH',
            ])
            ->assertStatus(422);

        $this->actingAs($petugas)
            ->postJson("/api/v1/savings/{$pokokId}/verify", ['status' => 'POSTED'])
            ->assertOk();

        $this->actingAs($anggota)
            ->getJson('/api/v1/savings')
            ->assertJsonPath('meta.saldo.pokok', '100000.00');

        // Reversal mengembalikan saldo ke 0
        $this->actingAs($petugas)
            ->postJson("/api/v1/savings/{$pokokId}/reversal", [
                'alasan' => 'Koreksi salah nominal',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.tipe_transaksi', 'REVERSAL');

        $this->actingAs($anggota)
            ->getJson('/api/v1/savings')
            ->assertJsonPath('meta.saldo.total_saldo', '0.00');
    }
}
