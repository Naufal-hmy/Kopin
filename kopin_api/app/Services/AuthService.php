<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\Anggota;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Support\ApiResponse;

class AuthService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    /**
     * Mendaftarkan calon anggota baru dengan status PENDING.
     */
    public function register(array $data, Request $request): array
    {
        return DB::transaction(function () use ($data, $request) {
            $roleAnggota = Role::where('nama', RoleName::ANGGOTA->value)->firstOrFail();

            $user = User::create([
                'role_id' => $roleAnggota->id,
                'nama' => $data['nama'],
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
                'no_telepon' => $data['no_telepon'] ?? null,
                'status' => UserStatus::PENDING,
            ]);

            $anggota = Anggota::create([
                'user_id' => $user->id,
                'nomor_anggota' => null,
                'nik' => $data['nik'] ?? null,
                'tempat_lahir' => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'pekerjaan' => $data['pekerjaan'] ?? null,
                'tanggal_gabung' => null,
                'status_keanggotaan' => MembershipStatus::PENDING,
            ]);

            $this->auditService->catatRiwayatStatus(
                'users',
                $user->id,
                null,
                UserStatus::PENDING->value,
                $user->id,
                'Registrasi calon anggota'
            );

            $this->auditService->catatRiwayatStatus(
                'anggota',
                $anggota->id,
                null,
                MembershipStatus::PENDING->value,
                $user->id,
                'Registrasi calon anggota'
            );

            $this->auditService->catatLog(
                'REGISTER',
                'users',
                $user->id,
                $user->id,
                null,
                [
                    'nama' => $user->nama,
                    'email' => $user->email,
                    'status' => UserStatus::PENDING->value,
                ],
                $request
            );

            $user->load(['role', 'anggota']);

            return ['user' => $user];
        });
    }

    /**
     * Autentikasi pengguna dan terbitkan token Sanctum jika akun ACTIVE.
     */
    public function login(array $data, Request $request): array
    {
        $email = strtolower(trim($data['email']));
        $user = User::with(['role', 'anggota'])->where('email', $email)->first();

        // Pesan gagal login dibuat generik agar tidak membocorkan keberadaan email.
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw new HttpResponseException(
                ApiResponse::error('Email atau password salah.', 401)
            );
        }

        if ($user->status === UserStatus::PENDING) {
            throw new HttpResponseException(
                ApiResponse::error('Akun Anda masih menunggu verifikasi admin.', 403)
            );
        }

        if ($user->status !== UserStatus::ACTIVE) {
            throw new HttpResponseException(
                ApiResponse::error('Akun Anda tidak aktif atau diblokir. Hubungi admin.', 403)
            );
        }

        $token = $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken;

        $this->auditService->catatLog(
            'LOGIN',
            'users',
            $user->id,
            $user->id,
            null,
            ['email' => $user->email],
            $request
        );

        return [
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ];
    }

    /**
     * Mencabut token Sanctum yang sedang aktif.
     */
    public function logout(User $user, Request $request): void
    {
        $user->currentAccessToken()?->delete();

        $this->auditService->catatLog(
            'LOGOUT',
            'users',
            $user->id,
            $user->id,
            null,
            null,
            $request
        );
    }

    /**
     * Memperbarui field profil yang diizinkan milik pengguna login.
     */
    public function updateProfile(User $user, array $data, Request $request): User
    {
        return DB::transaction(function () use ($user, $data, $request) {
            $user->loadMissing(['role', 'anggota']);

            $sebelum = [
                'nama' => $user->nama,
                'no_telepon' => $user->no_telepon,
            ];

            $userFields = array_intersect_key($data, array_flip(['nama', 'no_telepon']));
            if (! empty($userFields)) {
                $user->update($userFields);
            }

            if ($user->anggota) {
                $anggotaAllowed = ['nik', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'alamat', 'pekerjaan'];
                $anggotaFields = array_intersect_key($data, array_flip($anggotaAllowed));

                if (! empty($anggotaFields)) {
                    $sebelum['anggota'] = $user->anggota->only(array_keys($anggotaFields));
                    $user->anggota->update($anggotaFields);
                }
            }

            $user->refresh()->load(['role', 'anggota']);

            $this->auditService->catatLog(
                'UPDATE_PROFILE',
                'users',
                $user->id,
                $user->id,
                $sebelum,
                [
                    'nama' => $user->nama,
                    'no_telepon' => $user->no_telepon,
                ],
                $request
            );

            return $user;
        });
    }

    /**
     * Mengambil daftar pendaftaran anggota dengan pagination (khusus admin).
     */
    public function listRegistrations(array $filters): LengthAwarePaginator
    {
        $perPage = min((int) ($filters['per_page'] ?? 15), 50);

        return Anggota::query()
            ->with(['user:id,role_id,nama,email,no_telepon,status', 'verifikator:id,nama'])
            ->when(
                ! empty($filters['status']),
                fn ($q) => $q->where('status_keanggotaan', $filters['status'])
            )
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Menyetujui atau menolak pendaftaran anggota (khusus admin).
     */
    public function verifyRegistration(int $anggotaId, array $data, User $admin, Request $request): Anggota
    {
        return DB::transaction(function () use ($anggotaId, $data, $admin, $request) {
            $anggota = Anggota::query()
                ->with('user')
                ->lockForUpdate()
                ->findOrFail($anggotaId);

            // Pemberi persetujuan tidak boleh memverifikasi pendaftaran dirinya sendiri.
            if ($anggota->user_id === $admin->id) {
                throw new HttpResponseException(
                    ApiResponse::error('Anda tidak dapat memverifikasi pendaftaran atas nama diri sendiri.', 403)
                );
            }

            if ($anggota->status_keanggotaan !== MembershipStatus::PENDING) {
                throw new HttpResponseException(
                    ApiResponse::error('Pendaftaran anggota sudah diverifikasi sebelumnya.', 422)
                );
            }

            $targetStatus = MembershipStatus::from($data['status']);
            $user = $anggota->user;
            $statusAnggotaSebelum = $anggota->status_keanggotaan->value;
            $statusUserSebelum = $user->status->value;
            $now = now();

            if ($targetStatus === MembershipStatus::ACTIVE) {
                $nomorAnggota = $this->generateNomorAnggota((int) $now->format('Y'));

                $anggota->update([
                    'status_keanggotaan' => MembershipStatus::ACTIVE,
                    'nomor_anggota' => $nomorAnggota,
                    'tanggal_gabung' => $now->toDateString(),
                    'diverifikasi_oleh' => $admin->id,
                    'diverifikasi_pada' => $now,
                    'alasan_penolakan' => null,
                ]);

                $user->update(['status' => UserStatus::ACTIVE]);

                $this->auditService->catatRiwayatStatus(
                    'anggota',
                    $anggota->id,
                    $statusAnggotaSebelum,
                    MembershipStatus::ACTIVE->value,
                    $admin->id
                );

                $this->auditService->catatRiwayatStatus(
                    'users',
                    $user->id,
                    $statusUserSebelum,
                    UserStatus::ACTIVE->value,
                    $admin->id
                );

                $this->auditService->catatLog(
                    'APPROVE_REGISTRATION',
                    'anggota',
                    $anggota->id,
                    $admin->id,
                    ['status_keanggotaan' => $statusAnggotaSebelum],
                    [
                        'status_keanggotaan' => MembershipStatus::ACTIVE->value,
                        'nomor_anggota' => $nomorAnggota,
                    ],
                    $request
                );
            } else {
                $alasan = $data['alasan'];

                $anggota->update([
                    'status_keanggotaan' => MembershipStatus::REJECTED,
                    'diverifikasi_oleh' => $admin->id,
                    'diverifikasi_pada' => $now,
                    'alasan_penolakan' => $alasan,
                ]);

                // Status user diset INACTIVE karena enum users.status tidak memiliki REJECTED.
                $user->update(['status' => UserStatus::INACTIVE]);

                $this->auditService->catatRiwayatStatus(
                    'anggota',
                    $anggota->id,
                    $statusAnggotaSebelum,
                    MembershipStatus::REJECTED->value,
                    $admin->id,
                    $alasan
                );

                $this->auditService->catatRiwayatStatus(
                    'users',
                    $user->id,
                    $statusUserSebelum,
                    UserStatus::INACTIVE->value,
                    $admin->id,
                    $alasan
                );

                $this->auditService->catatLog(
                    'REJECT_REGISTRATION',
                    'anggota',
                    $anggota->id,
                    $admin->id,
                    ['status_keanggotaan' => $statusAnggotaSebelum],
                    [
                        'status_keanggotaan' => MembershipStatus::REJECTED->value,
                        'alasan_penolakan' => $alasan,
                    ],
                    $request
                );
            }

            return $anggota->fresh(['user', 'verifikator']);
        });
    }

    /**
     * Membuat nomor anggota berurutan per tahun dengan format KPN-YYYY-NNNN.
     */
    private function generateNomorAnggota(int $tahun): string
    {
        $prefix = "KPN-{$tahun}-";

        $lastNomor = Anggota::query()
            ->where('nomor_anggota', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('nomor_anggota')
            ->value('nomor_anggota');

        $nextUrut = 1;
        if ($lastNomor !== null) {
            $nextUrut = ((int) substr($lastNomor, strlen($prefix))) + 1;
        }

        return $prefix . str_pad((string) $nextUrut, 4, '0', STR_PAD_LEFT);
    }
}
