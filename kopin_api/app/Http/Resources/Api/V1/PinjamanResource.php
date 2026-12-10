<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PinjamanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor_pinjaman' => $this->nomor_pinjaman,
            'anggota_id' => $this->anggota_id,
            'pengaturan_pinjaman_id' => $this->pengaturan_pinjaman_id,
            'nominal_pokok' => (string) $this->nominal_pokok,
            'metode_bunga' => $this->metode_bunga,
            'bunga_bulanan' => (string) $this->bunga_bulanan,
            'tenor_bulan' => $this->tenor_bulan,
            'total_bunga' => (string) $this->total_bunga,
            'biaya_admin' => (string) $this->biaya_admin,
            'total_kewajiban' => (string) $this->total_kewajiban,
            'tujuan' => $this->tujuan,
            'status_pengajuan' => $this->status_pengajuan?->value ?? $this->status_pengajuan,
            'status_pinjaman' => $this->status_pinjaman?->value,
            'diajukan_pada' => $this->diajukan_pada?->toIso8601String(),
            'diputuskan_pada' => $this->diputuskan_pada?->toIso8601String(),
            'alasan_keputusan' => $this->alasan_keputusan,
            'dicairkan_pada' => $this->dicairkan_pada?->toIso8601String(),
            'anggota' => $this->whenLoaded('anggota', fn () => [
                'id' => $this->anggota->id,
                'nomor_anggota' => $this->anggota->nomor_anggota,
                'nama' => $this->anggota->user?->nama,
            ]),
            'angsuran' => $this->whenLoaded('angsuran', fn () => AngsuranResource::collection($this->angsuran)),
        ];
    }
}
