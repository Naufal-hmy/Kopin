<?php

namespace App\Models;

use App\Enums\MetodeBayar;
use App\Enums\SimpananStatus;
use App\Enums\SimpananTipe;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Simpanan extends Model
{
    protected $table = 'simpanan';

    protected $fillable = [
        'nomor_transaksi',
        'anggota_id',
        'jenis_simpanan_id',
        'tipe_transaksi',
        'nominal',
        'periode',
        'metode_bayar',
        'status',
        'transaksi_asal_id',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'catatan',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'tipe_transaksi' => SimpananTipe::class,
            'metode_bayar' => MetodeBayar::class,
            'status' => SimpananStatus::class,
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    public function jenisSimpanan(): BelongsTo
    {
        return $this->belongsTo(JenisSimpanan::class);
    }

    public function transaksiAsal(): BelongsTo
    {
        return $this->belongsTo(Simpanan::class, 'transaksi_asal_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(Simpanan::class, 'transaksi_asal_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
