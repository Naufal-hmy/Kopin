<?php

namespace App\Models;

use App\Enums\MetodeBayar;
use App\Enums\StatusPembayaranPenjualan;
use App\Enums\StatusPesanan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penjualan extends Model
{
    protected $table = 'penjualan';

    protected $fillable = [
        'nomor_transaksi',
        'anggota_id',
        'subtotal',
        'diskon',
        'total',
        'status_pesanan',
        'status_pembayaran',
        'metode_bayar',
        'dibuat_pada',
        'diproses_oleh',
        'selesai_pada',
        'catatan',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'diskon' => 'decimal:2',
            'total' => 'decimal:2',
            'status_pesanan' => StatusPesanan::class,
            'status_pembayaran' => StatusPembayaranPenjualan::class,
            'metode_bayar' => MetodeBayar::class,
            'dibuat_pada' => 'datetime',
            'selesai_pada' => 'datetime',
        ];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'penjualan_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(PembayaranPenjualan::class, 'penjualan_id')->orderByDesc('id');
    }
}
