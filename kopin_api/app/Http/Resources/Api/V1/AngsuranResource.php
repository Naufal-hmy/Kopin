<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AngsuranResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pinjaman_id' => $this->pinjaman_id,
            'angsuran_ke' => $this->angsuran_ke,
            'jatuh_tempo' => $this->jatuh_tempo?->toDateString(),
            'pokok' => (string) $this->pokok,
            'bunga' => (string) $this->bunga,
            'denda' => (string) $this->denda,
            'total_tagihan' => (string) $this->total_tagihan,
            'total_terbayar' => (string) $this->total_terbayar,
            'sisa_tagihan' => (string) $this->sisa_tagihan,
            'status' => $this->status?->value ?? $this->status,
            'pinjaman' => $this->whenLoaded('pinjaman', fn () => [
                'id' => $this->pinjaman->id,
                'nomor_pinjaman' => $this->pinjaman->nomor_pinjaman,
                'nama_anggota' => $this->pinjaman->anggota?->user?->nama,
            ]),
            'pembayaran' => $this->whenLoaded('pembayaran', fn () => PembayaranAngsuranResource::collection($this->pembayaran)),
        ];
    }
}
