<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KeranjangResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $items = $this->whenLoaded('items', fn () => $this->items->map(function ($item) {
            $harga = (float) ($item->produk?->harga_jual ?? 0);
            $subtotal = $harga * $item->jumlah;

            return [
                'id' => $item->id,
                'produk_id' => $item->produk_id,
                'jumlah' => (int) $item->jumlah,
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'produk' => $item->produk ? new ProdukResource($item->produk) : null,
            ];
        }), collect());

        $total = $items->sum(fn ($i) => (float) $i['subtotal']);

        return [
            'id' => $this->id,
            'anggota_id' => $this->anggota_id,
            'status' => $this->status?->value ?? $this->status,
            'total_estimasi' => number_format($total, 2, '.', ''),
            'items' => $items->values(),
        ];
    }
}
