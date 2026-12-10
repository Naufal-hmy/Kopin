<?php

namespace App\Services;

use App\Enums\AngsuranStatus;
use App\Enums\KasArah;
use App\Enums\MembershipStatus;
use App\Enums\PembayaranStatus;
use App\Enums\PinjamanPengajuanStatus;
use App\Enums\PinjamanStatus;
use App\Enums\RoleName;
use App\Models\Angsuran;
use App\Models\KasTransaksi;
use App\Models\Notifikasi;
use App\Models\PembayaranAngsuran;
use App\Models\PengaturanPinjaman;
use App\Models\Pinjaman;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PinjamanService
{
    public function __construct(
        private readonly PinjamanCalculator $calculator,
        private readonly AuditService $auditService
    ) {}

    public function listPolicies()
    {
        return PengaturanPinjaman::query()
            ->where('aktif', true)
            ->orderByDesc('id')
            ->get();
    }

    public function simulate(array $data): array
    {
        $policy = $this->resolvePolicy($data['pengaturan_pinjaman_id'] ?? null);
        $this->validatePlafonDanTenor((int) $data['nominal_pokok'], (int) $data['tenor_bulan'], $policy);

        return $this->calculator->hitung(
            (int) $data['nominal_pokok'],
            (string) $policy->bunga_bulanan,
            (int) $data['tenor_bulan'],
            (int) round((float) $policy->biaya_admin)
        );
    }

    public function listLoans(User $user, array $filters): LengthAwarePaginator
    {
        $user->loadMissing(['role', 'anggota']);
        $perPage = min((int) ($filters['per_page'] ?? 15), 50);

        $query = Pinjaman::query()
            ->with(['anggota.user:id,nama,email', 'pemutus:id,nama', 'pencair:id,nama']);

        if ($user->hasRole(RoleName::ANGGOTA->value)) {
            $query->where('anggota_id', $user->anggota?->id ?? 0);
        } elseif (! empty($filters['anggota_id'])) {
            $query->where('anggota_id', (int) $filters['anggota_id']);
        }

        if (! empty($filters['status_pengajuan'])) {
            $query->where('status_pengajuan', $filters['status_pengajuan']);
        }

        if (! empty($filters['status_pinjaman'])) {
            $query->where('status_pinjaman', $filters['status_pinjaman']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    public function getLoanDetail(User $user, int $id): Pinjaman
    {
        $user->loadMissing(['role', 'anggota']);
        $pinjaman = Pinjaman::with(['anggota.user:id,nama,email', 'angsuran.pembayaran'])->findOrFail($id);

        if ($user->hasRole(RoleName::ANGGOTA->value) && $pinjaman->anggota_id !== ($user->anggota?->id ?? 0)) {
            throw new HttpResponseException(
                ApiResponse::error('Anda tidak memiliki izin untuk melihat pinjaman anggota lain.', 403)
            );
        }

        return $pinjaman;
    }

    public function ajukanPinjaman(User $aktor, array $data, ?string $idempotencyKey, Request $request): Pinjaman
    {
        if ($idempotencyKey) {
            $existing = Pinjaman::with(['anggota.user', 'angsuran'])
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($aktor, $data, $idempotencyKey, $request) {
            $aktor->loadMissing(['role', 'anggota']);
            $anggota = $aktor->anggota;

            if (! $anggota || $anggota->status_keanggotaan !== MembershipStatus::ACTIVE) {
                throw new HttpResponseException(
                    ApiResponse::error('Hanya anggota berstatus ACTIVE yang dapat mengajukan pinjaman.', 403)
                );
            }

            $policy = $this->resolvePolicy($data['pengaturan_pinjaman_id'] ?? null);
            $pokok = (int) $data['nominal_pokok'];
            $tenor = (int) $data['tenor_bulan'];
            $this->validatePlafonDanTenor($pokok, $tenor, $policy);

            $calc = $this->calculator->hitung(
                $pokok,
                (string) $policy->bunga_bulanan,
                $tenor,
                (int) round((float) $policy->biaya_admin)
            );

            $now = now();

            $pinjaman = Pinjaman::create([
                'nomor_pinjaman' => $this->generateNomor('PJM'),
                'anggota_id' => $anggota->id,
                'pengaturan_pinjaman_id' => $policy->id,
                'nominal_pokok' => $calc['nominal_pokok'],
                'metode_bunga' => $policy->metode_bunga,
                'bunga_bulanan' => $calc['bunga_bulanan'],
                'tenor_bulan' => $tenor,
                'total_bunga' => $calc['total_bunga'],
                'biaya_admin' => $calc['biaya_admin'],
                'total_kewajiban' => $calc['total_kewajiban'],
                'tujuan' => $data['tujuan'],
                'status_pengajuan' => PinjamanPengajuanStatus::SUBMITTED,
                'status_pinjaman' => null,
                'diajukan_pada' => $now,
                'idempotency_key' => $idempotencyKey ?: null,
            ]);

            $this->auditService->catatRiwayatStatus(
                'pinjaman',
                $pinjaman->id,
                null,
                PinjamanPengajuanStatus::SUBMITTED->value,
                $aktor->id
            );

            $this->auditService->catatLog(
                'SUBMIT_LOAN',
                'pinjaman',
                $pinjaman->id,
                $aktor->id,
                null,
                ['nomor_pinjaman' => $pinjaman->nomor_pinjaman, 'nominal_pokok' => $calc['nominal_pokok']],
                $request
            );

            return $pinjaman->load(['anggota.user']);
        });
    }

    public function putuskanPinjaman(int $pinjamanId, User $admin, array $data, Request $request): Pinjaman
    {
        return DB::transaction(function () use ($pinjamanId, $admin, $data, $request) {
            $pinjaman = Pinjaman::with('anggota.user')->lockForUpdate()->findOrFail($pinjamanId);

            if ($pinjaman->anggota->user_id === $admin->id) {
                throw new HttpResponseException(
                    ApiResponse::error('Anda tidak dapat memutuskan pengajuan pinjaman atas nama diri sendiri.', 403)
                );
            }

            if ($pinjaman->status_pengajuan !== PinjamanPengajuanStatus::SUBMITTED) {
                throw new HttpResponseException(
                    ApiResponse::error('Pengajuan pinjaman sudah diputuskan sebelumnya.', 422)
                );
            }

            $statusBaru = PinjamanPengajuanStatus::from($data['status_pengajuan']);
            $statusSebelum = $pinjaman->status_pengajuan->value;
            $now = now();

            $pinjaman->update([
                'status_pengajuan' => $statusBaru,
                'diputuskan_oleh' => $admin->id,
                'diputuskan_pada' => $now,
                'alasan_keputusan' => $data['alasan_keputusan'] ?? null,
            ]);

            Notifikasi::create([
                'user_id' => $pinjaman->anggota->user_id,
                'judul' => $statusBaru === PinjamanPengajuanStatus::APPROVED
                    ? 'Pengajuan Pinjaman Disetujui'
                    : 'Pengajuan Pinjaman Ditolak',
                'pesan' => $statusBaru === PinjamanPengajuanStatus::APPROVED
                    ? "Pinjaman {$pinjaman->nomor_pinjaman} disetujui dan menunggu pencairan petugas."
                    : "Pinjaman {$pinjaman->nomor_pinjaman} ditolak: {$data['alasan_keputusan']}",
                'tipe' => 'PINJAMAN',
                'referensi_tipe' => 'pinjaman',
                'referensi_id' => $pinjaman->id,
                'created_at' => $now,
            ]);

            $this->auditService->catatRiwayatStatus(
                'pinjaman',
                $pinjaman->id,
                $statusSebelum,
                $statusBaru->value,
                $admin->id,
                $data['alasan_keputusan'] ?? null
            );

            $this->auditService->catatLog(
                'DECIDE_LOAN',
                'pinjaman',
                $pinjaman->id,
                $admin->id,
                ['status_pengajuan' => $statusSebelum],
                ['status_pengajuan' => $statusBaru->value],
                $request
            );

            return $pinjaman->fresh(['anggota.user', 'pemutus']);
        });
    }

    public function cairkanPinjaman(int $pinjamanId, User $petugas, Request $request): Pinjaman
    {
        return DB::transaction(function () use ($pinjamanId, $petugas, $request) {
            $pinjaman = Pinjaman::with(['anggota.user', 'angsuran'])->lockForUpdate()->findOrFail($pinjamanId);

            if ($pinjaman->status_pengajuan !== PinjamanPengajuanStatus::APPROVED) {
                throw new HttpResponseException(
                    ApiResponse::error('Hanya pinjaman berstatus APPROVED yang dapat dicairkan.', 422)
                );
            }

            if ($pinjaman->status_pinjaman !== null || $pinjaman->angsuran->isNotEmpty()) {
                throw new HttpResponseException(
                    ApiResponse::error('Pinjaman ini sudah dicairkan sebelumnya.', 422)
                );
            }

            $now = now();
            $calc = $this->calculator->hitung(
                (int) round((float) $pinjaman->nominal_pokok),
                (string) $pinjaman->bunga_bulanan,
                (int) $pinjaman->tenor_bulan,
                (int) round((float) $pinjaman->biaya_admin),
                $now
            );

            $pinjaman->update([
                'status_pinjaman' => PinjamanStatus::ACTIVE,
                'dicairkan_oleh' => $petugas->id,
                'dicairkan_pada' => $now,
            ]);

            foreach ($calc['jadwal'] as $item) {
                Angsuran::create([
                    'pinjaman_id' => $pinjaman->id,
                    'angsuran_ke' => $item['angsuran_ke'],
                    'jatuh_tempo' => $item['jatuh_tempo'],
                    'pokok' => $item['pokok'],
                    'bunga' => $item['bunga'],
                    'denda' => '0.00',
                    'total_tagihan' => $item['total_tagihan'],
                    'total_terbayar' => '0.00',
                    'sisa_tagihan' => $item['total_tagihan'],
                    'status' => AngsuranStatus::UNPAID,
                ]);
            }

            KasTransaksi::create([
                'nomor_transaksi' => $this->generateNomorKas(),
                'tanggal' => $now->toDateString(),
                'arah' => KasArah::OUT,
                'kategori' => 'PENCAIRAN',
                'sumber_tipe' => 'PINJAMAN',
                'sumber_id' => $pinjaman->id,
                'nominal' => $pinjaman->nominal_pokok,
                'keterangan' => "Pencairan pinjaman {$pinjaman->nomor_pinjaman}",
                'dicatat_oleh' => $petugas->id,
                'created_at' => $now,
            ]);

            Notifikasi::create([
                'user_id' => $pinjaman->anggota->user_id,
                'judul' => 'Pinjaman Dicairkan',
                'pesan' => "Pinjaman {$pinjaman->nomor_pinjaman} telah dicairkan. Jadwal angsuran sudah tersedia.",
                'tipe' => 'PINJAMAN',
                'referensi_tipe' => 'pinjaman',
                'referensi_id' => $pinjaman->id,
                'created_at' => $now,
            ]);

            $this->auditService->catatRiwayatStatus(
                'pinjaman',
                $pinjaman->id,
                null,
                PinjamanStatus::ACTIVE->value,
                $petugas->id,
                'Pencairan pinjaman'
            );

            $this->auditService->catatLog(
                'DISBURSE_LOAN',
                'pinjaman',
                $pinjaman->id,
                $petugas->id,
                null,
                ['status_pinjaman' => PinjamanStatus::ACTIVE->value],
                $request
            );

            return $pinjaman->fresh(['anggota.user', 'angsuran', 'pencair']);
        });
    }

    public function listInstallments(User $user, array $filters): LengthAwarePaginator
    {
        $user->loadMissing(['role', 'anggota']);
        $perPage = min((int) ($filters['per_page'] ?? 15), 50);

        $query = Angsuran::query()
            ->with(['pinjaman.anggota.user:id,nama', 'pembayaran']);

        if ($user->hasRole(RoleName::ANGGOTA->value)) {
            $anggotaId = $user->anggota?->id ?? 0;
            $query->whereHas('pinjaman', fn ($q) => $q->where('anggota_id', $anggotaId));
        } elseif (! empty($filters['pinjaman_id'])) {
            $query->where('pinjaman_id', (int) $filters['pinjaman_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('jatuh_tempo')->orderBy('angsuran_ke')->paginate($perPage);
    }

    public function bayarAngsuran(int $angsuranId, User $aktor, array $data, ?string $idempotencyKey, Request $request): PembayaranAngsuran
    {
        if ($idempotencyKey) {
            $existing = PembayaranAngsuran::with('angsuran.pinjaman')
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($angsuranId, $aktor, $data, $idempotencyKey, $request) {
            $aktor->loadMissing(['role', 'anggota']);
            $angsuran = Angsuran::with('pinjaman.anggota')->lockForUpdate()->findOrFail($angsuranId);

            if ($aktor->hasRole(RoleName::ANGGOTA->value)
                && $angsuran->pinjaman->anggota_id !== ($aktor->anggota?->id ?? 0)
            ) {
                throw new HttpResponseException(
                    ApiResponse::error('Anda tidak memiliki izin untuk membayar angsuran milik anggota lain.', 403)
                );
            }

            if ($angsuran->status === AngsuranStatus::PAID || (float) $angsuran->sisa_tagihan <= 0) {
                throw new HttpResponseException(
                    ApiResponse::error('Angsuran ini sudah lunas.', 422)
                );
            }

            $adaPending = PembayaranAngsuran::where('angsuran_id', $angsuran->id)
                ->where('status', PembayaranStatus::PENDING->value)
                ->exists();

            if ($adaPending) {
                throw new HttpResponseException(
                    ApiResponse::error('Masih ada pembayaran yang menunggu verifikasi untuk angsuran ini.', 422)
                );
            }

            // Angsuran dibayar penuh per periode; tidak ada pembayaran parsial.
            $nominalInput = number_format((float) $data['nominal'], 2, '.', '');
            $sisaTagihan = number_format((float) $angsuran->sisa_tagihan, 2, '.', '');
            if ($nominalInput !== $sisaTagihan) {
                throw new HttpResponseException(
                    ApiResponse::error("Nominal pembayaran harus tepat sama dengan sisa tagihan ({$sisaTagihan}).", 422)
                );
            }

            $now = now();
            $pembayaran = PembayaranAngsuran::create([
                'nomor_pembayaran' => $this->generateNomorPembayaran(),
                'angsuran_id' => $angsuran->id,
                'nominal' => $sisaTagihan,
                'metode' => $data['metode'],
                'status' => PembayaranStatus::PENDING,
                'dicatat_oleh' => $aktor->id,
                'dibayar_pada' => $now,
                'idempotency_key' => $idempotencyKey ?: null,
                'catatan' => $data['catatan'] ?? null,
            ]);

            $this->auditService->catatRiwayatStatus(
                'pembayaran_angsuran',
                $pembayaran->id,
                null,
                PembayaranStatus::PENDING->value,
                $aktor->id
            );

            $this->auditService->catatLog(
                'CREATE_INSTALLMENT_PAYMENT',
                'pembayaran_angsuran',
                $pembayaran->id,
                $aktor->id,
                null,
                ['nomor_pembayaran' => $pembayaran->nomor_pembayaran, 'nominal' => $sisaTagihan],
                $request
            );

            return $pembayaran->load('angsuran.pinjaman');
        });
    }

    public function verifikasiPembayaran(int $pembayaranId, User $aktor, array $data, Request $request): PembayaranAngsuran
    {
        return DB::transaction(function () use ($pembayaranId, $aktor, $data, $request) {
            $pembayaran = PembayaranAngsuran::with('angsuran.pinjaman.anggota.user')
                ->lockForUpdate()
                ->findOrFail($pembayaranId);

            if ($pembayaran->angsuran->pinjaman->anggota->user_id === $aktor->id) {
                throw new HttpResponseException(
                    ApiResponse::error('Anda tidak dapat memverifikasi pembayaran milik sendiri.', 403)
                );
            }

            if ($pembayaran->status !== PembayaranStatus::PENDING) {
                throw new HttpResponseException(
                    ApiResponse::error('Pembayaran angsuran sudah diverifikasi sebelumnya.', 422)
                );
            }

            $targetStatus = PembayaranStatus::from($data['status']);
            $statusSebelum = $pembayaran->status->value;
            $now = now();
            $angsuran = Angsuran::lockForUpdate()->findOrFail($pembayaran->angsuran_id);
            $pinjaman = Pinjaman::lockForUpdate()->findOrFail($angsuran->pinjaman_id);

            if ($targetStatus === PembayaranStatus::VERIFIED) {
                $pembayaran->update([
                    'status' => PembayaranStatus::VERIFIED,
                    'diverifikasi_oleh' => $aktor->id,
                    'diverifikasi_pada' => $now,
                ]);

                $angsuran->update([
                    'total_terbayar' => $angsuran->total_tagihan,
                    'sisa_tagihan' => '0.00',
                    'status' => AngsuranStatus::PAID,
                ]);

                KasTransaksi::create([
                    'nomor_transaksi' => $this->generateNomorKas(),
                    'tanggal' => $now->toDateString(),
                    'arah' => KasArah::IN,
                    'kategori' => 'ANGSURAN',
                    'sumber_tipe' => 'PEMBAYARAN_ANGSURAN',
                    'sumber_id' => $pembayaran->id,
                    'nominal' => $pembayaran->nominal,
                    'keterangan' => "Pembayaran angsuran ke-{$angsuran->angsuran_ke} ({$pinjaman->nomor_pinjaman})",
                    'dicatat_oleh' => $aktor->id,
                    'created_at' => $now,
                ]);

                $sisaBelumLunas = Angsuran::where('pinjaman_id', $pinjaman->id)
                    ->where('sisa_tagihan', '>', 0)
                    ->count();

                if ($sisaBelumLunas === 0) {
                    $pinjaman->update(['status_pinjaman' => PinjamanStatus::PAID_OFF]);
                    $this->auditService->catatRiwayatStatus(
                        'pinjaman',
                        $pinjaman->id,
                        PinjamanStatus::ACTIVE->value,
                        PinjamanStatus::PAID_OFF->value,
                        $aktor->id,
                        'Seluruh angsuran lunas'
                    );
                }

                Notifikasi::create([
                    'user_id' => $pembayaran->angsuran->pinjaman->anggota->user_id,
                    'judul' => 'Pembayaran Angsuran Diverifikasi',
                    'pesan' => "Pembayaran angsuran ke-{$angsuran->angsuran_ke} ({$pinjaman->nomor_pinjaman}) telah diverifikasi.",
                    'tipe' => 'ANGSURAN',
                    'referensi_tipe' => 'pembayaran_angsuran',
                    'referensi_id' => $pembayaran->id,
                    'created_at' => $now,
                ]);
            } else {
                $pembayaran->update([
                    'status' => PembayaranStatus::REJECTED,
                    'diverifikasi_oleh' => $aktor->id,
                    'diverifikasi_pada' => $now,
                    'catatan' => $data['catatan'],
                ]);

                Notifikasi::create([
                    'user_id' => $pembayaran->angsuran->pinjaman->anggota->user_id,
                    'judul' => 'Pembayaran Angsuran Ditolak',
                    'pesan' => "Pembayaran {$pembayaran->nomor_pembayaran} ditolak: {$data['catatan']}",
                    'tipe' => 'ANGSURAN',
                    'referensi_tipe' => 'pembayaran_angsuran',
                    'referensi_id' => $pembayaran->id,
                    'created_at' => $now,
                ]);
            }

            $this->auditService->catatRiwayatStatus(
                'pembayaran_angsuran',
                $pembayaran->id,
                $statusSebelum,
                $targetStatus->value,
                $aktor->id,
                $data['catatan'] ?? null
            );

            $this->auditService->catatLog(
                'VERIFY_INSTALLMENT_PAYMENT',
                'pembayaran_angsuran',
                $pembayaran->id,
                $aktor->id,
                ['status' => $statusSebelum],
                ['status' => $targetStatus->value],
                $request
            );

            return $pembayaran->fresh(['angsuran.pinjaman', 'verifikator']);
        });
    }

    private function resolvePolicy(?int $policyId): PengaturanPinjaman
    {
        $query = PengaturanPinjaman::query()->where('aktif', true);
        $policy = $policyId
            ? $query->where('id', $policyId)->first()
            : $query->orderByDesc('id')->first();

        if (! $policy) {
            throw new HttpResponseException(
                ApiResponse::error('Kebijakan pinjaman aktif tidak ditemukan.', 422)
            );
        }

        return $policy;
    }

    private function validatePlafonDanTenor(int $pokok, int $tenor, PengaturanPinjaman $policy): void
    {
        $minPlafon = (int) round((float) $policy->plafon_min);
        $maxPlafon = (int) round((float) $policy->plafon_max);

        if ($pokok < $minPlafon || $pokok > $maxPlafon) {
            throw new HttpResponseException(
                ApiResponse::error("Nominal pokok harus antara {$minPlafon} dan {$maxPlafon}.", 422)
            );
        }

        if ($tenor < $policy->tenor_min || $tenor > $policy->tenor_max) {
            throw new HttpResponseException(
                ApiResponse::error("Tenor harus antara {$policy->tenor_min} dan {$policy->tenor_max} bulan.", 422)
            );
        }
    }

    private function generateNomor(string $prefix): string
    {
        $tahun = now()->format('Y');
        $count = Pinjaman::whereYear('created_at', $tahun)->count() + 1;

        return sprintf('%s-%s-%06d', $prefix, $tahun, $count);
    }

    private function generateNomorPembayaran(): string
    {
        $tahun = now()->format('Y');
        $count = PembayaranAngsuran::whereYear('created_at', $tahun)->count() + 1;

        return sprintf('PAY-ANG-%s-%06d', $tahun, $count);
    }

    private function generateNomorKas(): string
    {
        $tahun = now()->format('Y');
        $count = KasTransaksi::whereYear('created_at', $tahun)->count() + 1;

        return sprintf('KAS-%s-%06d', $tahun, $count);
    }
}
