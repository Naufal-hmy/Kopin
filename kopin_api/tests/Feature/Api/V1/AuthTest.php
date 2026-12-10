<?php

namespace Tests\Feature\Api\V1;

use App\Enums\MembershipStatus;
use App\Enums\UserStatus;
use App\Models\Anggota;
use App\Models\LogAktivitas;
use App\Models\RiwayatStatus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tc001_login_valid_berhasil_dan_mencatat_log(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'anggota@kopin.test',
            'password' => 'Password123!',
            'device_name' => 'android-test',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'anggota@kopin.test')
            ->assertJsonPath('data.user.role.nama', 'anggota')
            ->assertJsonMissingPath('data.user.password');

        $this->assertNotEmpty($response->json('data.token'));

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'LOGIN',
            'entitas' => 'users',
        ]);

        $log = LogAktivitas::where('aksi', 'LOGIN')->latest('id')->first();
        $this->assertArrayNotHasKey('password', $log->nilai_sesudah ?? []);
        $this->assertArrayNotHasKey('token', $log->nilai_sesudah ?? []);
    }

    public function test_tc002_login_password_salah_ditolak_dengan_pesan_aman(): void
    {
        $wrongPassword = $this->postJson('/api/v1/auth/login', [
            'email' => 'anggota@kopin.test',
            'password' => 'SalahPassword!',
        ]);

        $unknownEmail = $this->postJson('/api/v1/auth/login', [
            'email' => 'tidakada@kopin.test',
            'password' => 'SalahPassword!',
        ]);

        $wrongPassword->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Email atau password salah.');

        $unknownEmail->assertStatus(401)
            ->assertJsonPath('message', $wrongPassword->json('message'));
    }

    public function test_tc003_akun_pending_dan_inactive_ditolak_saat_login(): void
    {
        $pending = $this->postJson('/api/v1/auth/login', [
            'email' => 'anggota8@kopin.test',
            'password' => 'Password123!',
        ]);

        $pending->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Akun Anda masih menunggu verifikasi admin.');

        $inactive = $this->postJson('/api/v1/auth/login', [
            'email' => 'anggota10@kopin.test',
            'password' => 'Password123!',
        ]);

        $inactive->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_tc004_anggota_tidak_bisa_akses_endpoint_admin(): void
    {
        $anggota = User::where('email', 'anggota@kopin.test')->firstOrFail();
        $token = $anggota->createToken('test')->plainTextToken;

        $pendingAnggota = Anggota::where('status_keanggotaan', MembershipStatus::PENDING->value)->firstOrFail();

        $this->withToken($token)
            ->getJson('/api/v1/admin/registrations')
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->withToken($token)
            ->patchJson("/api/v1/admin/registrations/{$pendingAnggota->id}", [
                'status' => 'ACTIVE',
            ])
            ->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_tc005_anggota_tidak_bisa_mengintip_pendaftaran_anggota_lain_dan_update_me_aman(): void
    {
        $anggota = User::where('email', 'anggota@kopin.test')->firstOrFail();
        $token = $anggota->createToken('test')->plainTextToken;

        // Mencoba akses daftar pendaftaran anggota lain ditolak tanpa membocorkan data.
        $this->withToken($token)
            ->getJson('/api/v1/admin/registrations')
            ->assertStatus(403)
            ->assertJsonMissingPath('data');

        // PUT /me hanya memperbarui field profil yang diizinkan, bukan status atau role_id.
        $update = $this->withToken($token)
            ->putJson('/api/v1/me', [
                'nama' => 'Budi Santoso Updated',
                'alamat' => 'Jl. Baru No. 99',
                'status' => 'BLOCKED',
                'role_id' => 1,
            ]);

        $update->assertOk()
            ->assertJsonPath('data.nama', 'Budi Santoso Updated')
            ->assertJsonPath('data.anggota.alamat', 'Jl. Baru No. 99')
            ->assertJsonPath('data.status', 'ACTIVE')
            ->assertJsonPath('data.role.nama', 'anggota');
    }

    public function test_tc006_registrasi_baru_berhasil_dan_email_duplikat_gagal_422(): void
    {
        $dup = $this->postJson('/api/v1/auth/register', [
            'nama' => 'Duplikat',
            'email' => 'ADMIN@kopin.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $dup->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['email']]);

        $ok = $this->postJson('/api/v1/auth/register', [
            'nama' => 'Calon Anggota Baru',
            'email' => 'CalonBaru@kopin.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'no_telepon' => '081299998888',
            'alamat' => 'Jl. Merdeka No. 1',
            'pekerjaan' => 'Wiraswasta',
        ]);

        $ok->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'calonbaru@kopin.test')
            ->assertJsonPath('data.user.status', UserStatus::PENDING->value)
            ->assertJsonPath('data.user.anggota.status_keanggotaan', MembershipStatus::PENDING->value)
            ->assertJsonPath('data.user.anggota.nomor_anggota', null);

        $user = User::where('email', 'calonbaru@kopin.test')->firstOrFail();

        $this->assertDatabaseHas('riwayat_status', [
            'entitas_tipe' => 'users',
            'entitas_id' => $user->id,
            'status_sesudah' => 'PENDING',
        ]);

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'REGISTER',
            'entitas' => 'users',
            'entitas_id' => $user->id,
        ]);
    }

    public function test_tc025_logout_mencabut_token_sehingga_tidak_bisa_dipakai_lagi(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'anggota@kopin.test',
            'password' => 'Password123!',
        ])->assertOk();

        $token = $login->json('data.token');

        $this->withToken($token)->getJson('/api/v1/me')->assertOk();

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        // Reset auth guard cache agar request berikutnya mengecek token ke database.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/me')
            ->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_admin_menyetujui_dan_menolak_pendaftaran_serta_tidak_bisa_setujui_dua_kali(): void
    {
        $admin = User::where('email', 'admin@kopin.test')->firstOrFail();
        $adminToken = $admin->createToken('admin-test')->plainTextToken;

        $pendingList = Anggota::where('status_keanggotaan', MembershipStatus::PENDING->value)
            ->orderBy('id')
            ->get();

        $this->assertGreaterThanOrEqual(2, $pendingList->count());

        $anggotaApprove = $pendingList[0];
        $anggotaReject = $pendingList[1];

        // Admin melihat daftar pendaftaran pending
        $this->withToken($adminToken)
            ->getJson('/api/v1/admin/registrations?status=PENDING')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'per_page', 'total', 'last_page']]);

        // Admin menyetujui pendaftaran pertama
        $approveRes = $this->withToken($adminToken)
            ->patchJson("/api/v1/admin/registrations/{$anggotaApprove->id}", [
                'status' => 'ACTIVE',
            ]);

        $tahun = now()->format('Y');
        $approveRes->assertOk()
            ->assertJsonPath('data.status_keanggotaan', 'ACTIVE')
            ->assertJsonPath('data.tanggal_gabung', now()->toDateString());

        $this->assertMatchesRegularExpression("/^KPN-{$tahun}-\d{4}$/", $approveRes->json('data.nomor_anggota'));

        $this->assertDatabaseHas('users', [
            'id' => $anggotaApprove->user_id,
            'status' => 'ACTIVE',
        ]);

        $this->assertGreaterThanOrEqual(
            1,
            RiwayatStatus::where('entitas_tipe', 'anggota')
                ->where('entitas_id', $anggotaApprove->id)
                ->where('status_sesudah', 'ACTIVE')
                ->count()
        );

        // Admin tidak boleh menyetujui pendaftaran yang sama dua kali
        $this->withToken($adminToken)
            ->patchJson("/api/v1/admin/registrations/{$anggotaApprove->id}", [
                'status' => 'ACTIVE',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Penolakan tanpa alasan wajib gagal 422
        $this->withToken($adminToken)
            ->patchJson("/api/v1/admin/registrations/{$anggotaReject->id}", [
                'status' => 'REJECTED',
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['alasan']]);

        // Penolakan dengan alasan berhasil
        $this->withToken($adminToken)
            ->patchJson("/api/v1/admin/registrations/{$anggotaReject->id}", [
                'status' => 'REJECTED',
                'alasan' => 'Data KTP tidak sesuai.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_keanggotaan', 'REJECTED')
            ->assertJsonPath('data.alasan_penolakan', 'Data KTP tidak sesuai.');

        $this->assertDatabaseHas('users', [
            'id' => $anggotaReject->user_id,
            'status' => 'INACTIVE',
        ]);
    }
}
