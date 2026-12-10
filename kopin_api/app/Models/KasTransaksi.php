<?php

namespace App\Models;

use App\Enums\KasArah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KasTransaksi extends Model
{
    protected $table = 'kas_transaksi';

    public $timestamps = false;

    protected $fillable = [
        'nomor_transaksi',
        'tanggal',
        'arah',
        'kategori',
        'sumber_tipe',
        'sumber_id',
        'nominal',
        'keterangan',
        'dicatat_oleh',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'arah' => KasArah::class,
            'nominal' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
