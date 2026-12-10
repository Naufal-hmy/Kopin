<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SimpananResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor_transaksi' => $this->nomor_transaksi,
            'anggota_id' => $this->anggota_id,
            'jenis_simpanan_id' => $this->jenis_simpanan_id,
            'tipe_transaksi' => $this->tipe_transaksi?->value ?? $this->tipe_transaksi,
            'nominal' => (string) $this->nominal,
            'periode' => $this->periode,
            'metode_bayar' => $this->metode_bayar?->value ?? $this->metode_bayar,
            'status' => $this->status?->value ?? $this->status,
            'transaksi_asal_id' => $this->transaksi_asal_id,
            'diverifikasi_oleh' => $this->diverifikasi_oleh,
            'diverifikasi_pada' => $this->diverifikasi_pada?->toIso8601String(),
            'catatan' => $this->catatan,
            'jenis_simpanan' => $this->whenLoaded('jenisSimpanan', fn () => new JenisSimpananResource($this->jenisSimpanan)),
            'anggota' => $this->whenLoaded('anggota', fn () => [
                'id' => $this->anggota->id,
                'nomor_anggota' => $this->anggota->nomor_anggota,
                'nama' => $this->anggota->user?->nama,
            ]),
            'verifikator' => $this->whenLoaded('verifikator', fn () => $this->verifikator ? [
                'id' => $this->verifikator->id,
                'nama' => $this->verifikator->nama,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
