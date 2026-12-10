<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\RiwayatStatus;
use Illuminate\Http\Request;

class AuditService
{
    /**
     * Mencatat perubahan status entitas ke tabel riwayat_status.
     */
    public function catatRiwayatStatus(
        string $entitasTipe,
        int $entitasId,
        ?string $statusSebelum,
        string $statusSesudah,
        ?int $diubahOleh,
        ?string $alasan = null
    ): RiwayatStatus {
        return RiwayatStatus::create([
            'entitas_tipe' => $entitasTipe,
            'entitas_id' => $entitasId,
            'status_sebelum' => $statusSebelum,
            'status_sesudah' => $statusSesudah,
            'alasan' => $alasan,
            'diubah_oleh' => $diubahOleh,
            'diubah_pada' => now(),
        ]);
    }

    /**
     * Mencatat aktivitas ke tabel log_aktivitas (tanpa password atau token).
     */
    public function catatLog(
        string $aksi,
        string $entitas,
        ?int $entitasId,
        ?int $userId,
        ?array $nilaiSebelum = null,
        ?array $nilaiSesudah = null,
        ?Request $request = null
    ): LogAktivitas {
        return LogAktivitas::create([
            'user_id' => $userId,
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'nilai_sebelum' => $nilaiSebelum,
            'nilai_sesudah' => $nilaiSesudah,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 255) : null,
            'created_at' => now(),
        ]);
    }
}
