<?php

namespace App\Services;

use App\Enums\KasArah;
use App\Enums\MembershipStatus;
use App\Enums\RoleName;
use App\Enums\SimpananStatus;
use App\Enums\SimpananTipe;
use App\Models\Anggota;
use App\Models\JenisSimpanan;
use App\Models\KasTransaksi;
use App\Models\Notifikasi;
use App\Models\Simpanan;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SimpananService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function listJenisAktif()
    {
        return JenisSimpanan::query()
            ->where('aktif', true)
            ->orderBy('id')
            ->get();
    }

    /**
     * Mengambil riwayat simpanan sesuai hak akses role.
     */
    public function listSimpanan(User $user, array $filters): LengthAwarePaginator
    {
        $user->loadMissing(['role', 'anggota']);
        $perPage = min((int) ($filters['per_page'] ?? 15), 50);

        $query = Simpanan::query()
            ->with(['anggota.user:id,nama,email', 'jenisSimpanan', 'verifikator:id,nama']);

        if ($user->hasRole(RoleName::ANGGOTA->value)) {
            $anggotaId = $user->anggota?->id ?? 0;
            $query->where('anggota_id', $anggotaId);
        } elseif (! empty($filters['anggota_id'])) {
            $query->where('anggota_id', (int) $filters['anggota_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['jenis_simpanan_id'])) {
            $query->where('jenis_simpanan_id', (int) $filters['jenis_simpanan_id']);
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    /**
     * Menghitung saldo simpanan anggota dari ledger POSTED: Σ SETOR - Σ REVERSAL.
     */
    public function hitungSaldoAnggota(int $anggotaId): array
    {
        $rows = Simpanan::query()
            ->join('jenis_simpanan', 'jenis_simpanan.id', '=', 'simpanan.jenis_simpanan_id')
            ->where('simpanan.anggota_id', $anggotaId)
            ->where('simpanan.status', SimpananStatus::POSTED->value)
            ->selectRaw("
                jenis_simpanan.kode,
                COALESCE(SUM(CASE WHEN simpanan.tipe_transaksi = 'SETOR' THEN simpanan.nominal ELSE -simpanan.nominal END), 0) as saldo
            ")
            ->groupBy('jenis_simpanan.kode')
            ->pluck('saldo', 'kode');

        $pokok = $this->formatDesimal((string) ($rows['POKOK'] ?? '0'));
        $wajib = $this->formatDesimal((string) ($rows['WAJIB'] ?? '0'));
        $sukarela = $this->formatDesimal((string) ($rows['SUKARELA'] ?? '0'));

        $totalSen = $this->toSen($pokok) + $this->toSen($wajib) + $this->toSen($sukarela);

        return [
            'total_saldo' => $this->fromSen($totalSen),
            'pokok' => $pokok,
            'wajib' => $wajib,
            'sukarela' => $sukarela,
        ];
    }

    /**
     * Membuat permintaan setoran simpanan (status PENDING).
     */
    public function buatSetoran(User $aktor, array $data, ?string $idempotencyKey, Request $request): Simpanan
    {
        if ($idempotencyKey) {
            $existing = Simpanan::with(['anggota.user', 'jenisSimpanan'])
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($aktor, $data, $idempotencyKey, $request) {
            $aktor->loadMissing(['role', 'anggota']);

            if ($aktor->hasRole(RoleName::ANGGOTA->value)) {
                $anggota = $aktor->anggota;
                if (! $anggota || $anggota->status_keanggotaan !== MembershipStatus::ACTIVE) {
                    throw new HttpResponseException(
                        ApiResponse::error('Hanya anggota berstatus ACTIVE yang dapat melakukan setoran.', 403)
                    );
                }
            } else {
                $anggota = Anggota::with('user')->findOrFail((int) $data['anggota_id']);
                if ($anggota->status_keanggotaan !== MembershipStatus::ACTIVE) {
                    throw new HttpResponseException(
                        ApiResponse::error('Anggota tujuan tidak berstatus ACTIVE.', 422)
                    );
                }
            }

            $jenis = JenisSimpanan::where('id', (int) $data['jenis_simpanan_id'])
                ->where('aktif', true)
                ->first();

            if (! $jenis) {
                throw new HttpResponseException(
                    ApiResponse::error('Jenis simpanan tidak ditemukan atau tidak aktif.', 422)
                );
            }

            // Simpanan pokok hanya boleh diposting satu kali per anggota.
            if ($jenis->kode === 'POKOK' && $this->sudahAdaPokokAktifAtauPending($anggota->id)) {
                throw new HttpResponseException(
                    ApiResponse::error('Simpanan pokok hanya boleh disetor satu kali per anggota.', 422)
                );
            }

            $simpanan = Simpanan::create([
                'nomor_transaksi' => $this->generateNomorTransaksi('SMP'),
                'anggota_id' => $anggota->id,
                'jenis_simpanan_id' => $jenis->id,
                'tipe_transaksi' => SimpananTipe::SETOR,
                'nominal' => $this->formatDesimal((string) $data['nominal']),
                'periode' => $data['periode'] ?? null,
                'metode_bayar' => $data['metode_bayar'],
                'status' => SimpananStatus::PENDING,
                'catatan' => $data['catatan'] ?? null,
                'idempotency_key' => $idempotencyKey ?: null,
            ]);

            $this->auditService->catatRiwayatStatus(
                'simpanan',
                $simpanan->id,
                null,
                SimpananStatus::PENDING->value,
                $aktor->id
            );

            $this->auditService->catatLog(
                'CREATE_SAVING_DEPOSIT',
                'simpanan',
                $simpanan->id,
                $aktor->id,
                null,
                [
                    'nomor_transaksi' => $simpanan->nomor_transaksi,
                    'nominal' => (string) $simpanan->nominal,
                    'jenis' => $jenis->kode,
                ],
                $request
            );

            return $simpanan->load(['anggota.user', 'jenisSimpanan']);
        });
    }

    /**
     * Memverifikasi setoran simpanan (POSTED atau REJECTED).
     */
    public function verifikasiSetoran(int $simpananId, User $aktor, array $data, Request $request): Simpanan
    {
        return DB::transaction(function () use ($simpananId, $aktor, $data, $request) {
            $simpanan = Simpanan::query()
                ->with(['anggota.user', 'jenisSimpanan'])
                ->lockForUpdate()
                ->findOrFail($simpananId);

            if ($simpanan->anggota->user_id === $aktor->id) {
                throw new HttpResponseException(
                    ApiResponse::error('Anda tidak dapat memverifikasi setoran milik sendiri.', 403)
                );
            }

            if ($simpanan->tipe_transaksi !== SimpananTipe::SETOR || $simpanan->status !== SimpananStatus::PENDING) {
                throw new HttpResponseException(
                    ApiResponse::error('Setoran simpanan sudah diverifikasi sebelumnya.', 422)
                );
            }

            $targetStatus = SimpananStatus::from($data['status']);
            $statusSebelum = $simpanan->status->value;
            $now = now();

            if ($targetStatus === SimpananStatus::POSTED) {
                if ($simpanan->jenisSimpanan->kode === 'POKOK' && $this->sudahAdaPokokPosted($simpanan->anggota_id)) {
                    throw new HttpResponseException(
                        ApiResponse::error('Simpanan pokok anggota ini sudah pernah diposting.', 422)
                    );
                }

                $simpanan->update([
                    'status' => SimpananStatus::POSTED,
                    'diverifikasi_oleh' => $aktor->id,
                    'diverifikasi_pada' => $now,
                ]);

                KasTransaksi::create([
                    'nomor_transaksi' => $this->generateNomorKas(),
                    'tanggal' => $now->toDateString(),
                    'arah' => KasArah::IN,
                    'kategori' => 'SIMPANAN',
                    'sumber_tipe' => 'SIMPANAN',
                    'sumber_id' => $simpanan->id,
                    'nominal' => $simpanan->nominal,
                    'keterangan' => "Setoran {$simpanan->jenisSimpanan->nama} ({$simpanan->nomor_transaksi})",
                    'dicatat_oleh' => $aktor->id,
                    'created_at' => $now,
                ]);

                Notifikasi::create([
                    'user_id' => $simpanan->anggota->user_id,
                    'judul' => 'Setoran Simpanan Diverifikasi',
                    'pesan' => "Setoran {$simpanan->jenisSimpanan->nama} sebesar Rp" . number_format((float) $simpanan->nominal, 0, ',', '.') . ' telah diposting.',
                    'tipe' => 'SIMPANAN',
                    'referensi_tipe' => 'simpanan',
                    'referensi_id' => $simpanan->id,
                    'created_at' => $now,
                ]);
            } else {
                $catatan = $data['catatan'];
                $simpanan->update([
                    'status' => SimpananStatus::REJECTED,
                    'diverifikasi_oleh' => $aktor->id,
                    'diverifikasi_pada' => $now,
                    'catatan' => $catatan,
                ]);

                Notifikasi::create([
                    'user_id' => $simpanan->anggota->user_id,
                    'judul' => 'Setoran Simpanan Ditolak',
                    'pesan' => "Setoran {$simpanan->nomor_transaksi} ditolak: {$catatan}",
                    'tipe' => 'SIMPANAN',
                    'referensi_tipe' => 'simpanan',
                    'referensi_id' => $simpanan->id,
                    'created_at' => $now,
                ]);
            }

            $this->auditService->catatRiwayatStatus(
                'simpanan',
                $simpanan->id,
                $statusSebelum,
                $targetStatus->value,
                $aktor->id,
                $data['catatan'] ?? null
            );

            $this->auditService->catatLog(
                'VERIFY_SAVING_DEPOSIT',
                'simpanan',
                $simpanan->id,
                $aktor->id,
                ['status' => $statusSebelum],
                ['status' => $targetStatus->value],
                $request
            );

            return $simpanan->fresh(['anggota.user', 'jenisSimpanan', 'verifikator']);
        });
    }

    /**
     * Membuat transaksi REVERSAL untuk mengoreksi setoran yang sudah POSTED.
     */
    public function reversalSetoran(int $simpananId, User $aktor, array $data, Request $request): Simpanan
    {
        return DB::transaction(function () use ($simpananId, $aktor, $data, $request) {
            $asal = Simpanan::query()
                ->with(['anggota.user', 'jenisSimpanan', 'reversal'])
                ->lockForUpdate()
                ->findOrFail($simpananId);

            if ($asal->tipe_transaksi !== SimpananTipe::SETOR || $asal->status !== SimpananStatus::POSTED) {
                throw new HttpResponseException(
                    ApiResponse::error('Hanya setoran berstatus POSTED yang dapat di-reversal.', 422)
                );
            }

            if ($asal->reversal !== null) {
                throw new HttpResponseException(
                    ApiResponse::error('Transaksi simpanan ini sudah pernah di-reversal.', 422)
                );
            }

            $now = now();

            $reversal = Simpanan::create([
                'nomor_transaksi' => $this->generateNomorTransaksi('REV'),
                'anggota_id' => $asal->anggota_id,
                'jenis_simpanan_id' => $asal->jenis_simpanan_id,
                'tipe_transaksi' => SimpananTipe::REVERSAL,
                'nominal' => $asal->nominal,
                'periode' => $asal->periode,
                'metode_bayar' => $asal->metode_bayar,
                'status' => SimpananStatus::POSTED,
                'transaksi_asal_id' => $asal->id,
                'diverifikasi_oleh' => $aktor->id,
                'diverifikasi_pada' => $now,
                'catatan' => $data['alasan'],
            ]);

            KasTransaksi::create([
                'nomor_transaksi' => $this->generateNomorKas(),
                'tanggal' => $now->toDateString(),
                'arah' => KasArah::OUT,
                'kategori' => 'SIMPANAN',
                'sumber_tipe' => 'SIMPANAN',
                'sumber_id' => $reversal->id,
                'nominal' => $reversal->nominal,
                'keterangan' => "Reversal setoran {$asal->nomor_transaksi}: {$data['alasan']}",
                'dicatat_oleh' => $aktor->id,
                'created_at' => $now,
            ]);

            $this->auditService->catatRiwayatStatus(
                'simpanan',
                $reversal->id,
                null,
                SimpananStatus::POSTED->value,
                $aktor->id,
                $data['alasan']
            );

            $this->auditService->catatLog(
                'REVERSAL_SAVING',
                'simpanan',
                $reversal->id,
                $aktor->id,
                ['transaksi_asal_id' => $asal->id],
                ['nomor_transaksi' => $reversal->nomor_transaksi, 'nominal' => (string) $reversal->nominal],
                $request
            );

            return $reversal->load(['anggota.user', 'jenisSimpanan', 'verifikator']);
        });
    }

    private function sudahAdaPokokPosted(int $anggotaId): bool
    {
        $pokokIds = JenisSimpanan::where('kode', 'POKOK')->pluck('id');
        if ($pokokIds->isEmpty()) {
            return false;
        }

        $setorCount = Simpanan::where('anggota_id', $anggotaId)
            ->whereIn('jenis_simpanan_id', $pokokIds)
            ->where('tipe_transaksi', SimpananTipe::SETOR->value)
            ->where('status', SimpananStatus::POSTED->value)
            ->count();

        $reversalCount = Simpanan::where('anggota_id', $anggotaId)
            ->whereIn('jenis_simpanan_id', $pokokIds)
            ->where('tipe_transaksi', SimpananTipe::REVERSAL->value)
            ->where('status', SimpananStatus::POSTED->value)
            ->count();

        return ($setorCount - $reversalCount) > 0;
    }

    private function sudahAdaPokokAktifAtauPending(int $anggotaId): bool
    {
        if ($this->sudahAdaPokokPosted($anggotaId)) {
            return true;
        }

        $pokokIds = JenisSimpanan::where('kode', 'POKOK')->pluck('id');

        return Simpanan::where('anggota_id', $anggotaId)
            ->whereIn('jenis_simpanan_id', $pokokIds)
            ->where('tipe_transaksi', SimpananTipe::SETOR->value)
            ->where('status', SimpananStatus::PENDING->value)
            ->exists();
    }

    private function generateNomorTransaksi(string $prefix): string
    {
        $tahun = now()->format('Y');
        $count = Simpanan::whereYear('created_at', $tahun)->count() + 1;

        return sprintf('%s-%s-%06d', $prefix, $tahun, $count);
    }

    private function generateNomorKas(): string
    {
        $tahun = now()->format('Y');
        $count = KasTransaksi::whereYear('created_at', $tahun)->count() + 1;

        return sprintf('KAS-%s-%06d', $tahun, $count);
    }

    private function toSen(string $decimal): int
    {
        $clean = str_replace(',', '', trim($decimal));
        $negative = str_starts_with($clean, '-');
        if ($negative) {
            $clean = substr($clean, 1);
        }
        [$whole, $frac] = array_pad(explode('.', $clean, 2), 2, '0');
        $sen = ((int) $whole * 100) + (int) substr(str_pad($frac, 2, '0'), 0, 2);

        return $negative ? -$sen : $sen;
    }

    private function fromSen(int $sen): string
    {
        $negative = $sen < 0;
        $abs = abs($sen);
        $whole = intdiv($abs, 100);
        $frac = $abs % 100;

        return ($negative ? '-' : '') . $whole . '.' . str_pad((string) $frac, 2, '0', STR_PAD_LEFT);
    }

    private function formatDesimal(string $value): string
    {
        return $this->fromSen($this->toSen($value));
    }
}
