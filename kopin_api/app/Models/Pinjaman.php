<?php

namespace App\Models;

use App\Enums\PinjamanPengajuanStatus;
use App\Enums\PinjamanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pinjaman extends Model
{
    protected $table = 'pinjaman';

    protected $fillable = [
        'nomor_pinjaman',
        'anggota_id',
        'pengaturan_pinjaman_id',
        'nominal_pokok',
        'metode_bunga',
        'bunga_bulanan',
        'tenor_bulan',
        'total_bunga',
        'biaya_admin',
        'total_kewajiban',
        'tujuan',
        'status_pengajuan',
        'status_pinjaman',
        'diajukan_pada',
        'diputuskan_oleh',
        'diputuskan_pada',
        'alasan_keputusan',
        'dicairkan_oleh',
        'dicairkan_pada',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'nominal_pokok' => 'decimal:2',
            'bunga_bulanan' => 'decimal:4',
            'total_bunga' => 'decimal:2',
            'biaya_admin' => 'decimal:2',
            'total_kewajiban' => 'decimal:2',
            'status_pengajuan' => PinjamanPengajuanStatus::class,
            'status_pinjaman' => PinjamanStatus::class,
            'diajukan_pada' => 'datetime',
            'diputuskan_pada' => 'datetime',
            'dicairkan_pada' => 'datetime',
        ];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    public function pengaturan(): BelongsTo
    {
        return $this->belongsTo(PengaturanPinjaman::class, 'pengaturan_pinjaman_id');
    }

    public function angsuran(): HasMany
    {
        return $this->hasMany(Angsuran::class)->orderBy('angsuran_ke');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function pencair(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicairkan_oleh');
    }
}
