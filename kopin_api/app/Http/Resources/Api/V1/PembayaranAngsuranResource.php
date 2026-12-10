<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PembayaranAngsuranResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor_pembayaran' => $this->nomor_pembayaran,
            'angsuran_id' => $this->angsuran_id,
            'nominal' => (string) $this->nominal,
            'metode' => $this->metode?->value ?? $this->metode,
            'status' => $this->status?->value ?? $this->status,
            'dibayar_pada' => $this->dibayar_pada?->toIso8601String(),
            'diverifikasi_pada' => $this->diverifikasi_pada?->toIso8601String(),
            'catatan' => $this->catatan,
            'verifikator' => $this->whenLoaded('verifikator', fn () => $this->verifikator ? [
                'id' => $this->verifikator->id,
                'nama' => $this->verifikator->nama,
            ] : null),
        ];
    }
}
