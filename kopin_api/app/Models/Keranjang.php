<?php

namespace App\Models;

use App\Enums\KeranjangStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Keranjang extends Model
{
    protected $table = 'keranjang';

    protected $fillable = ['anggota_id', 'status'];

    protected function casts(): array
    {
        return ['status' => KeranjangStatus::class];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DetailKeranjang::class, 'keranjang_id');
    }
}
