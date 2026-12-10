<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisSimpanan extends Model
{
    protected $table = 'jenis_simpanan';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'nominal_ketentuan',
        'frekuensi',
        'wajib',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'nominal_ketentuan' => 'decimal:2',
            'wajib' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function simpanan(): HasMany
    {
        return $this->hasMany(Simpanan::class);
    }
}
