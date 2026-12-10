<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PenjualanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor_transaksi' => $this->nomor_transaksi,
            'anggota_id' => $this->anggota_id,
            'subtotal' => (string) $this->subtotal,
            'diskon' => (string) $this->diskon,
            'total' => (string) $this->total,
            'status_pesanan' => $this->status_pesanan?->value ?? $this->status_pesanan,
            'status_pembayaran' => $this->status_pembayaran?->value ?? $this->status_pembayaran,
            'metode_bayar' => $this->metode_bayar?->value ?? $this->metode_bayar,
            'dibuat_pada' => $this->dibuat_pada?->toIso8601String(),
            'selesai_pada' => $this->selesai_pada?->toIso8601String(),
            'catatan' => $this->catatan,
            'anggota' => $this->whenLoaded('anggota', fn () => [
                'id' => $this->anggota->id,
                'nomor_anggota' => $this->anggota->nomor_anggota,
                'nama' => $this->anggota->user?->nama,
            ]),
            'details' => $this->whenLoaded('details', fn () => $this->details->map(fn ($d) => [
                'id' => $d->id,
                'produk_id' => $d->produk_id,
                'sku_snapshot' => $d->sku_snapshot,
                'nama_produk_snapshot' => $d->nama_produk_snapshot,
                'harga_satuan' => (string) $d->harga_satuan,
                'jumlah' => (int) $d->jumlah,
                'subtotal' => (string) $d->subtotal,
            ])),
            'pembayaran' => $this->whenLoaded('pembayaran', fn () => $this->pembayaran->map(fn ($p) => [
                'id' => $p->id,
                'nomor_pembayaran' => $p->nomor_pembayaran,
                'metode' => $p->metode?->value ?? $p->metode,
                'nominal' => (string) $p->nominal,
                'status' => $p->status?->value ?? $p->status,
                'dibayar_pada' => $p->dibayar_pada?->toIso8601String(),
                'diverifikasi_pada' => $p->diverifikasi_pada?->toIso8601String(),
            ])),
        ];
    }
}
