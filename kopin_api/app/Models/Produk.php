<?php

namespace App\Models;

use App\Enums\ProdukStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    protected $table = 'produk';

    protected $fillable = [
        'kategori_produk_id',
        'sku',
        'nama',
        'deskripsi',
        'foto_path',
        'harga_jual',
        'stok_saat_ini',
        'stok_minimum',
        'satuan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'harga_jual' => 'decimal:2',
            'status' => ProdukStatus::class,
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriProduk::class, 'kategori_produk_id');
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class)->orderByDesc('id');
    }
}
