<?php

namespace App\Models;

use App\Enums\MetodeBayar;
use App\Enums\PembayaranStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembayaranPenjualan extends Model
{
    protected $table = 'pembayaran_penjualan';

    protected $fillable = [
        'nomor_pembayaran',
        'penjualan_id',
        'metode',
        'nominal',
        'status',
        'transaksi_asal_id',
        'diverifikasi_oleh',
        'dibayar_pada',
        'diverifikasi_pada',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'metode' => MetodeBayar::class,
            'nominal' => 'decimal:2',
            'status' => PembayaranStatus::class,
            'dibayar_pada' => 'datetime',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
