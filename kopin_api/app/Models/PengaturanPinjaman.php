<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanPinjaman extends Model
{
    protected $table = 'pengaturan_pinjaman';

    protected $fillable = [
        'nama_kebijakan',
        'metode_bunga',
        'bunga_bulanan',
        'plafon_min',
        'plafon_max',
        'tenor_min',
        'tenor_max',
        'biaya_admin',
        'aktif',
        'berlaku_mulai',
        'berlaku_sampai',
    ];

    protected function casts(): array
    {
        return [
            'bunga_bulanan' => 'decimal:4',
            'plafon_min' => 'decimal:2',
            'plafon_max' => 'decimal:2',
            'biaya_admin' => 'decimal:2',
            'aktif' => 'boolean',
            'berlaku_mulai' => 'date',
            'berlaku_sampai' => 'date',
        ];
    }
}
