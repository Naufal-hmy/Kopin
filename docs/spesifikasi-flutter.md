# Spesifikasi Flutter dan Pengujian KOPIN

Rujukan untuk Flutter dan pengujian. Keputusan di AGENTS.md tetap berlaku.

## 10. Standar UI/UX Flutter

- Gaya modern profesional ala aplikasi perbankan digital; bersih, tidak ramai.
- Warna: Primary `#142B4A`, Secondary `#2878D0`, Success `#18A77B`, Warning `#F0A33A`, Background `#F6F8FB`/putih. Font Roboto/sistem.
- Format uang `Rp1.000.000` memakai `intl` (locale `id_ID`). Tanggal tampil Asia/Jakarta.
- Komponen reusable di `core/widgets`: card, status chip (warna per enum), tombol, form field berlabel, dialog konfirmasi, serta widget **loading, empty, error (dengan tombol coba lagi), dan success**.
- Setiap layar yang memuat data wajib menangani 4 kondisi: loading, empty, error, success. Pesan validasi dekat field. Dialog konfirmasi untuk aksi kritis (setuju, tolak, batalkan, checkout).
- Responsif untuk berbagai ukuran layar Android; target sentuh nyaman; kontras memadai.
- Navigasi anggota (bottom nav): Beranda, Simpanan, Pinjaman, Belanja, Profil. Admin/Petugas: Dashboard, Keanggotaan, Simpan Pinjam, Produk & Stok, Penjualan, Laporan, Pengaturan (audit log hanya admin).
- Validasi sisi Flutter hanya untuk kenyamanan; backend tetap sumber kebenaran.
- Base URL lewat config/environment, **jangan hardcode** tersebar. Emulator Android memakai `http://10.0.2.2:8000/api/v1`, bukan `localhost`; HP fisik memakai IP LAN laptop. Token disimpan di `flutter_secure_storage`.
- Teks UI memakai Bahasa Indonesia yang natural dan konsisten (mis. "Setoran", "Angsuran", "Pesanan").

## 11. Pengujian

- Backend: Feature test untuk setiap endpoint dan aturan bisnis (login, role access, setoran, pinjaman, angsuran, checkout, reversal); Unit test untuk rumus bunga, pembulatan, dan jatuh tempo.
- Flutter: widget test untuk komponen utama (form login, status chip, empty state).
- Test case minimum TC-001 sampai TC-025 ada di SRS bagian 14.2. Uji khusus: akses lintas anggota (403/404), checkout bersamaan untuk stok terakhir (TC-020), verifikasi ganda (TC-017), upload file tidak sah (TC-023).
- Jalankan `php artisan test` dan `flutter analyze` sebelum menyatakan tahap selesai.

