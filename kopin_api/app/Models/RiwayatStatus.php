<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatus extends Model
{
    protected $table = 'riwayat_status';

    public $timestamps = false;

    protected $fillable = [
        'entitas_tipe',
        'entitas_id',
        'status_sebelum',
        'status_sesudah',
        'alasan',
        'diubah_oleh',
        'diubah_pada',
    ];

    protected function casts(): array
    {
        return [
            'diubah_pada' => 'datetime',
        ];
    }

    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
