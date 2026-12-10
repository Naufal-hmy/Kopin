<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProdukResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kategori_produk_id' => $this->kategori_produk_id,
            'sku' => $this->sku,
            'nama' => $this->nama,
            'deskripsi' => $this->deskripsi,
            'foto_path' => $this->foto_path,
            'foto_url' => $this->foto_path ? asset('storage/' . $this->foto_path) : null,
            'harga_jual' => (string) $this->harga_jual,
            'stok_saat_ini' => (int) $this->stok_saat_ini,
            'stok_minimum' => (int) $this->stok_minimum,
            'satuan' => $this->satuan,
            'status' => $this->status?->value ?? $this->status,
            'kategori' => $this->whenLoaded('kategori', fn () => [
                'id' => $this->kategori->id,
                'nama' => $this->kategori->nama,
            ]),
        ];
    }
}
