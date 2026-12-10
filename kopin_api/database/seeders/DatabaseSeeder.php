<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. Role
        $roles = ['admin' => 'Pengelola sistem', 'petugas' => 'Operator layanan', 'anggota' => 'Anggota koperasi'];
        foreach ($roles as $nama => $desc) {
            DB::table('roles')->insert(['nama' => $nama, 'deskripsi' => $desc, 'created_at' => $now, 'updated_at' => $now]);
        }
        $roleId = DB::table('roles')->pluck('id', 'nama');

        // 2. Pengguna demo (password HANYA untuk demo lokal)
        $hash = Hash::make('Password123!');
        $adminId = DB::table('users')->insertGetId([
            'role_id' => $roleId['admin'], 'nama' => 'Admin KOPIN', 'email' => 'admin@kopin.test',
            'password' => $hash, 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('users')->insert([
            'role_id' => $roleId['petugas'], 'nama' => 'Petugas KOPIN', 'email' => 'petugas@kopin.test',
            'password' => $hash, 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now,
        ]);

        // 3. 10 anggota fiktif (7 aktif, 2 pending, 1 nonaktif)
        $namaAnggota = ['Budi Santoso', 'Siti Aminah', 'Agus Pratama', 'Dewi Lestari', 'Rizki Ramadhan',
            'Putri Wulandari', 'Hendra Kusuma', 'Maya Anggraini', 'Fajar Nugroho', 'Lina Marlina'];
        foreach ($namaAnggota as $i => $nama) {
            $no = $i + 1;
            $status = $no <= 7 ? 'ACTIVE' : ($no <= 9 ? 'PENDING' : 'INACTIVE');
            $email = $no === 1 ? 'anggota@kopin.test' : "anggota{$no}@kopin.test";

            $userId = DB::table('users')->insertGetId([
                'role_id' => $roleId['anggota'], 'nama' => $nama, 'email' => $email,
                'no_telepon' => '08123456' . str_pad($no, 4, '0', STR_PAD_LEFT),
                'password' => $hash, 'status' => $status, 'created_at' => $now, 'updated_at' => $now,
            ]);

            $aktif = $status === 'ACTIVE';
            DB::table('anggota')->insert([
                'user_id' => $userId,
                'nomor_anggota' => $aktif ? 'KPN-2026-' . str_pad($no, 4, '0', STR_PAD_LEFT) : null,
                'alamat' => 'Jl. Contoh No. ' . $no . ', Kota Fiktif',
                'pekerjaan' => 'Karyawan Swasta',
                'tanggal_gabung' => $aktif ? $now->toDateString() : null,
                'status_keanggotaan' => $status,
                'diverifikasi_oleh' => $aktif ? $adminId : null,
                'diverifikasi_pada' => $aktif ? $now : null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // 4. Jenis simpanan
        DB::table('jenis_simpanan')->insert([
            ['kode' => 'POKOK', 'nama' => 'Simpanan Pokok', 'nominal_ketentuan' => 100000, 'frekuensi' => 'SEKALI', 'wajib' => true, 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => 'WAJIB', 'nama' => 'Simpanan Wajib', 'nominal_ketentuan' => 50000, 'frekuensi' => 'BULANAN', 'wajib' => true, 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => 'SUKARELA', 'nama' => 'Simpanan Sukarela', 'nominal_ketentuan' => null, 'frekuensi' => null, 'wajib' => false, 'aktif' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 5. Kebijakan pinjaman
        DB::table('pengaturan_pinjaman')->insert([
            'nama_kebijakan' => 'Kebijakan Demo 2026', 'metode_bunga' => 'FLAT', 'bunga_bulanan' => 1.0000,
            'plafon_min' => 500000, 'plafon_max' => 10000000, 'tenor_min' => 3, 'tenor_max' => 12,
            'biaya_admin' => 0, 'aktif' => true, 'berlaku_mulai' => $now->toDateString(),
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // 6. Kategori + produk + stok awal (lewat mutasi_stok agar konsisten)
        foreach (['Sembako', 'Alat Tulis', 'Kebutuhan Rumah Tangga'] as $k) {
            DB::table('kategori_produk')->insert(['nama' => $k, 'aktif' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
        $kat = DB::table('kategori_produk')->pluck('id', 'nama');

        $produk = [
            ['SBK-001', 'Beras 5 kg', 'Sembako', 68000, 'karung'],
            ['SBK-002', 'Minyak Goreng 1 L', 'Sembako', 18000, 'botol'],
            ['SBK-003', 'Gula Pasir 1 kg', 'Sembako', 16000, 'kg'],
            ['ATK-001', 'Buku Tulis 38 Lembar', 'Alat Tulis', 4500, 'buah'],
            ['RT-001', 'Sabun Cuci Piring 800 ml', 'Kebutuhan Rumah Tangga', 15000, 'botol'],
        ];
        foreach ($produk as $n => [$sku, $nama, $kategori, $harga, $satuan]) {
            $pid = DB::table('produk')->insertGetId([
                'kategori_produk_id' => $kat[$kategori], 'sku' => $sku, 'nama' => $nama,
                'harga_jual' => $harga, 'stok_saat_ini' => 50, 'stok_minimum' => 5,
                'satuan' => $satuan, 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('mutasi_stok')->insert([
                'nomor_mutasi' => 'MUT-SEED-' . str_pad($n + 1, 4, '0', STR_PAD_LEFT),
                'produk_id' => $pid, 'jenis_mutasi' => 'MASUK', 'jumlah' => 50,
                'stok_sebelum' => 0, 'stok_sesudah' => 50, 'alasan' => 'Stok awal (seed)',
                'dibuat_oleh' => $adminId, 'created_at' => $now,
            ]);
        }

        // 7. Identitas koperasi
        DB::table('pengaturan_koperasi')->insert([
            'nama_koperasi' => 'KOPIN Sejahtera (fiktif)', 'alamat' => 'Alamat fiktif',
            'mata_uang' => 'IDR', 'zona_waktu' => 'Asia/Jakarta', 'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
