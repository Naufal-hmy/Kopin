<?php

namespace App\Models;

use App\Enums\JenisMutasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    public $timestamps = false;

    protected $fillable = [
        'nomor_mutasi',
        'produk_id',
        'jenis_mutasi',
        'jumlah',
        'stok_sebelum',
        'stok_sesudah',
        'sumber_tipe',
        'sumber_id',
        'alasan',
        'dibuat_oleh',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'jenis_mutasi' => JenisMutasi::class,
            'created_at' => 'datetime',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
