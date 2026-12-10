# AGENTS.md: Proyek KOPIN

Konteks tetap untuk agen AI (Antigravity). Baca file ini di awal setiap sesi.
Dokumen acuan lengkap (SRS): `docs/SRS_KOPIN_Versi_1.0.docx` (atau versi teksnya di `docs/`).
Jika file ini bertentangan dengan SRS, **file ini menang** karena memuat keputusan yang sudah disepakati setelah SRS.

## 1. Ringkasan Proyek

KOPIN adalah aplikasi Android untuk mensimulasikan koperasi fiktif gabungan **simpan pinjam** dan **konsumen**. Proyek tugas besar mata kuliah Pemrograman Mobile Lanjutan, dikerjakan 5 mahasiswa dalam 8 minggu.

- Nama di antarmuka: **KOPIN** (nama lengkap "Koperasi Digital Simpan Pinjam & Konsumen" hanya di halaman Tentang).
- Semua data **fiktif**. Tidak ada uang sungguhan, tidak ada payment gateway.
- Role: **Admin**, **Petugas**, **Anggota** (satu aplikasi, menu dinamis per role).
- Mata uang Rupiah (IDR), antarmuka **Bahasa Indonesia**, zona waktu tampilan Asia/Jakarta.

## 2. Stack dan Struktur Repo

| Lapisan | Teknologi |
|---|---|
| Mobile | Flutter (stable) + Dart, Provider, GoRouter, Dio, intl, flutter_secure_storage |
| Backend | Laravel 11, PHP 8.2+, REST API `/api/v1`, Laravel Sanctum (bearer token) |
| Database | MySQL 8.0.16+ (InnoDB, utf8mb4), database `db_kopin` |
| Lingkungan | Windows, VS Code, Android Studio, Laragon |

```
kopin/
  CLAUDE.md
  docs/                 # SRS, ERD, koleksi Postman
  kopin_api/            # Laravel
  kopin_mobile/         # Flutter
```

Struktur Laravel: `app/Http/Controllers/Api/V1`, `Requests`, `Resources`, `Middleware`, `app/Models`, `app/Services`, `app/Policies`, `database/migrations|seeders|factories`, `tests/Feature|Unit`.

Struktur Flutter: `lib/core/{config,constants,theme,router,network,utils,widgets}`, `lib/features/<fitur>/{data,providers,presentation}`, `lib/shared/{models,providers}`. Fitur: auth, dashboard, profile, anggota, simpanan, pinjaman, angsuran, produk, cart, checkout, penjualan, notifikasi, laporan, admin (dengan subfolder jelas untuk admin dan petugas).

## 3. Cara Kerja (Wajib Diikuti)

1. **Kerjakan bertahap**, satu tahap/modul per sesi. Jangan membangun seluruh aplikasi sekaligus.
2. Sebelum mulai tahap baru: jelaskan tujuan, daftar file yang dibuat/diubah, dan hubungan antarfitur.
3. **Jangan menganggap fitur selesai sebelum diuji.** Jalankan test (`php artisan test`, `flutter analyze`, `flutter test`) dan laporkan hasilnya.
4. **Jangan menambah fitur di luar SRS** tanpa persetujuan. Jika perlu endpoint pelengkap, pastikan diturunkan dari FR yang ada dan sebutkan alasannya.
5. Jangan mengubah kebutuhan sistem tanpa alasan yang jelas. Jika menemukan inkonsistensi, laporkan dulu, jangan diam-diam mengubah.
6. Kode harus rapi, modular, dan mudah dipahami mahasiswa. Beri komentar singkat berbahasa Indonesia pada logika bisnis yang tidak jelas.
7. Setiap fitur punya validasi dan penanganan error di backend **dan** Flutter.
8. Jangan commit `.env`, token, credential, atau file build besar. Gunakan branch `feature/<nama>`; `main` hanya versi stabil.
9. Setelah tahap selesai, ringkas: file yang berubah, cara menjalankan, cara menguji, dan hal yang belum selesai.

## 4. Prinsip Inti Arsitektur

- **Backend adalah sumber kebenaran.** Saldo, bunga, angsuran, dan stok dihitung dan divalidasi di Laravel. Flutter hanya menampilkan dan melakukan pratinjau (simulasi pinjaman).
- **Flutter tidak pernah mengakses database langsung.**
- **Ledger, bukan saldo bebas edit.** Saldo simpanan dihitung dari transaksi. Transaksi yang sudah diposting **tidak boleh diedit atau dihapus**; koreksi lewat **reversal** (tipe `REVERSAL` + `transaksi_asal_id`).
- **Snapshot:** kebijakan pinjaman disalin ke `pinjaman`; nama, SKU, dan harga produk disalin ke `detail_penjualan`.
- **Atomik:** posting setoran, pembayaran, checkout, mutasi stok, dan reversal memakai `DB::transaction`. Stok memakai `lockForUpdate`.
- **Idempoten:** operasi sensitif menerima header `Idempotency-Key` (kolom `idempotency_key` UNIQUE).
- Alur Laravel: Route → Middleware (`auth:sanctum`, role) → FormRequest → Controller (tipis) → **Service (logika bisnis)** → Model → Resource.
- Otorisasi di backend (middleware + Policy), bukan hanya menyembunyikan tombol. Anggota hanya boleh membaca data miliknya (403/404 tanpa membocorkan data).

## 5. Keputusan Bisnis yang Dikunci

1. Angsuran dibayar **penuh per periode**. Tidak ada pembayaran parsial. Nominal pembayaran harus sama dengan `sisa_tagihan`.
2. Stok dikurangi **saat checkout berhasil dibuat**. Jika pesanan dibatalkan, buat mutasi stok balik (`RETUR`).
3. Bunga **flat 1%/bulan**, tenor 3 sampai 12 bulan, plafon Rp500.000 sampai Rp10.000.000, biaya admin Rp0.
4. Denda **nonaktif** (kolom `denda` tetap ada, nilai 0).
5. Simpanan wajib disetor manual, tanpa penagihan otomatis.
6. **Admin** menyetujui/menolak pinjaman. **Petugas** mencatat pencairan dan memverifikasi setoran/pembayaran. Tidak ada tabel permission; pembatasan lewat role dan Policy.
7. Penarikan simpanan di luar scope. Saldo = Σ `SETOR` POSTED − Σ `REVERSAL` POSTED.
8. Simpanan pokok hanya boleh diposting **satu kali** per anggota.
9. Pemberi persetujuan tidak boleh menyetujui pengajuan atas nama dirinya sendiri.
10. Satu keranjang `ACTIVE` per anggota (dijaga di service).
11. Pembatalan pesanan tidak otomatis (tanpa timeout), hanya manual.
12. **Ditunda (jangan dibuat):** stok opname, CRUD pengeluaran, ekspor Excel, push notification. Tabelnya belum ada.
13. Ekspor PDF dibuat di backend (mis. DomPDF), prioritas rendah.
14. Aplikasi hanya boleh dipakai anggota berstatus `ACTIVE` untuk simpanan, pinjaman, dan pembelian.

## 12. Akun Demo (hanya lokal)

Password semua akun demo: `Password123!` (hanya demo lokal; jangan dipakai di tempat lain).
`admin@kopin.test`, `petugas@kopin.test`, `anggota@kopin.test` (anggota ACTIVE). Tersedia `anggota2` sampai `anggota10@kopin.test` (anggota 8 dan 9 berstatus PENDING, anggota 10 INACTIVE).
Seeder membuat 10 anggota fiktif, 3 jenis simpanan, 1 kebijakan pinjaman, 3 kategori, 5 produk (stok awal 50 lewat `mutasi_stok`).

## 13. Status Pengerjaan

- [x] Tahap 1: analisis SRS dan keputusan bisnis
- [x] Tahap 2: migrasi dan seeder (`migrate:fresh --seed`)
- [x] Tahap 3A: model Eloquent, middleware role, `ApiResponse`, endpoint auth + verifikasi anggota (backend)
- [x] Tahap 3B: setup Flutter (tema, Dio, GoRouter, Provider), login/register, routing per role
- [x] Tahap 4: simpanan
- [x] Tahap 5: pinjaman dan angsuran
- [x] Tahap 6: produk dan stok
- [x] Tahap 7: belanja (keranjang, checkout, pesanan)
- [x] Tahap 8: dashboard, notifikasi, laporan, audit log, ekspor PDF (`GET /api/v1/admin/reports/{type}/pdf`)
- [x] Tahap 9: pengujian (`php artisan test`, `flutter analyze`, `flutter test`), build web (`http://127.0.0.1:8080`); build APK tidak dijalankan sesuai permintaan pengguna

Perbarui bagian ini setiap tahap selesai.

## Dokumen Rujukan (WAJIB dibaca sesuai tugas)

Jangan menebak. Sebelum mengerjakan, baca file yang relevan:

- Tugas backend/database/API/enum/rumus: baca `docs/spesifikasi-backend.md`
- Tugas Flutter/UI/pengujian: baca `docs/spesifikasi-flutter.md`
- Kebutuhan lengkap: `docs/SRS_KOPIN.md`
