<?php

namespace App\Models;

use App\Enums\MetodeBayar;
use App\Enums\PembayaranStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembayaranAngsuran extends Model
{
    protected $table = 'pembayaran_angsuran';

    protected $fillable = [
        'nomor_pembayaran',
        'angsuran_id',
        'nominal',
        'metode',
        'status',
        'transaksi_asal_id',
        'dicatat_oleh',
        'diverifikasi_oleh',
        'dibayar_pada',
        'diverifikasi_pada',
        'idempotency_key',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'metode' => MetodeBayar::class,
            'status' => PembayaranStatus::class,
            'dibayar_pada' => 'datetime',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function angsuran(): BelongsTo
    {
        return $this->belongsTo(Angsuran::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
