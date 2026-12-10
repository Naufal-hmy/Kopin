<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JenisSimpananResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode' => $this->kode,
            'nama' => $this->nama,
            'deskripsi' => $this->deskripsi,
            'nominal_ketentuan' => $this->nominal_ketentuan !== null ? (string) $this->nominal_ketentuan : null,
            'frekuensi' => $this->frekuensi,
            'wajib' => (bool) $this->wajib,
            'aktif' => (bool) $this->aktif,
        ];
    }
}
