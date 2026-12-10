<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $rules = [
            'simpanan'             => ['chk_simpanan_nominal', 'nominal > 0'],
            'pembayaran_angsuran'  => ['chk_bayar_angsuran_nominal', 'nominal > 0'],
            'pembayaran_penjualan' => ['chk_bayar_jual_nominal', 'nominal > 0'],
            'pinjaman'             => ['chk_pinjaman_tenor', 'tenor_bulan > 0 AND nominal_pokok > 0'],
            'produk'               => ['chk_produk_stok', 'stok_saat_ini >= 0 AND harga_jual >= 0'],
            'detail_keranjang'     => ['chk_keranjang_jumlah', 'jumlah > 0'],
            'detail_penjualan'     => ['chk_detail_jual_jumlah', 'jumlah > 0'],
            'angsuran'             => ['chk_angsuran_sisa', 'sisa_tagihan >= 0'],
        ];

        foreach ($rules as $table => [$name, $expr]) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expr})");
        }
    }

    public function down(): void
    {
        // Constraint ikut terhapus saat tabel di-drop oleh migrasi sebelumnya.
    }
};
