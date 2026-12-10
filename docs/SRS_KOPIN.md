# KOPIN: Software Requirements Specification (SRS) v1.0

**KOPIN: Koperasi Digital Simpan Pinjam & Konsumen**
Dokumen Induk Perancangan dan Pedoman Implementasi
Proyek Tugas Besar Pemrograman Mobile Lanjutan
Platform: Android | Frontend: Flutter | Backend: Laravel REST API | Database: MySQL
Versi 1.0 | 10 Desember 2026 | Konsep koperasi fiktif untuk kebutuhan akademik

> **Catatan untuk agen AI:** Dokumen ini adalah SRS asli (baseline). Keputusan yang disepakati setelahnya (Tahap 1 dan 2) tercantum di `AGENTS.md` dan `docs/spesifikasi-backend.md`. **Jika ada pertentangan, AGENTS.md menang.** Perbedaan utama: tabel `pengajuan_anggota` dihapus; status memakai huruf besar bahasa Inggris; status angsuran `PARTIAL` dibuang; kolom `bukti_path` dihapus (pakai `bukti_pembayaran`); `transaksi_asal_id` wajib untuk reversal; stok opname, pengeluaran, ekspor Excel, dan push notification ditunda.

---

## Kendali Dokumen

| Atribut | Keterangan |
|---|---|
| Nama sistem | KOPIN: Koperasi Digital Simpan Pinjam & Konsumen |
| Jenis dokumen | SRS dan pedoman implementasi |
| Versi / tanggal | 1.0 / 10 Desember 2026 |
| Status | Baseline awal; perubahan harus disepakati seluruh tim |
| Pengguna dokumen | 5 anggota kelompok, dosen pembimbing/penguji, penguji aplikasi |
| Platform | Android |
| Stack | Flutter + Dart, Laravel REST API, MySQL, Laravel Sanctum |
| Bahasa dan mata uang | Bahasa Indonesia; Rupiah (IDR) |
| Data | Dummy/fiktif; tidak menggunakan data keuangan orang nyata |

---

## 1. Pendahuluan dan Tujuan

### 1.1 Latar Belakang
KOPIN adalah aplikasi Android untuk mensimulasikan operasional koperasi fiktif yang menggabungkan layanan simpan pinjam dan koperasi konsumen. Anggota dapat melihat simpanan, mengajukan pinjaman, memantau angsuran, serta membeli produk koperasi. Admin dan petugas mengelola keanggotaan, transaksi, persetujuan, persediaan, dan laporan.

### 1.2 Tujuan Dokumen
- Acuan tunggal kebutuhan sistem bagi seluruh anggota kelompok.
- Menjelaskan fitur, aktor, aturan bisnis, data, API, dan standar tampilan.
- Mencegah perbedaan asumsi antaranggota.
- Dasar pembuatan diagram UML, implementasi, pengujian, dan presentasi.
- Menetapkan ruang lingkup realistis untuk proyek akademik dengan data dummy.

### 1.3 Istilah dan Definisi

| Istilah | Definisi |
|---|---|
| Anggota | Pengguna terdaftar yang disetujui menjadi anggota koperasi. |
| Petugas | Pengguna internal yang menjalankan layanan sesuai izin. |
| Admin | Pengguna dengan kewenangan pengelolaan sistem tertinggi. |
| Setoran | Transaksi penambahan simpanan anggota. |
| Angsuran | Kewajiban pembayaran pinjaman berdasarkan jadwal. |
| Checkout | Konfirmasi keranjang menjadi pesanan/penjualan. |
| Reversal | Transaksi pembalik untuk mengoreksi transaksi yang telah diposting; bukan menghapus jejak. |
| REST API | Antarmuka komunikasi Flutter dengan backend memakai HTTP/JSON. |
| RBAC | Role-Based Access Control. |

### 1.4 Konvensi
Nominal memakai Rupiah dan disimpan sebagai DECIMAL, bukan FLOAT. Tanggal/waktu backend disimpan konsisten (disarankan UTC) dan ditampilkan dalam zona waktu Asia/Jakarta. Nama tabel dan kolom memakai snake_case. ID utama memakai BIGINT auto-increment.

---

## 2. Gambaran Produk dan Ruang Lingkup

### 2.1 Ringkasan Produk
KOPIN terdiri dari satu aplikasi Android Flutter dengan menu dinamis berdasarkan role, satu backend Laravel REST API, dan satu database MySQL. Flutter tidak boleh mengakses database langsung. Seluruh validasi dan perhitungan transaksi yang menentukan saldo, kewajiban, dan stok wajib dilakukan di backend.

### 2.2 Sasaran Pengguna

| Pengguna | Kebutuhan utama |
|---|---|
| Anggota | Akses simpanan, pinjaman, angsuran, katalog, pembelian, notifikasi, riwayat. |
| Petugas | Verifikasi setoran/pembayaran, pemrosesan pesanan, layanan operasional sesuai izin. |
| Admin | Kelola pengguna, konfigurasi, produk, pinjaman, transaksi, laporan, audit. |

### 2.3 Dalam Ruang Lingkup
- Registrasi, login, logout, profil, pemisahan akses admin/petugas/anggota.
- Pengelolaan keanggotaan dan aktivasi akun.
- Simpanan pokok, wajib, sukarela beserta riwayat dan verifikasi.
- Pengajuan pinjaman, persetujuan/penolakan, pencairan simulasi, jadwal angsuran, pembayaran.
- Katalog, kategori, keranjang, checkout, penjualan, pembayaran simulasi, stok.
- Dashboard ringkasan, notifikasi dalam aplikasi, laporan dasar.
- Audit aktivitas penting dan pengujian fungsional.
- Data dummy untuk demo; tidak memproses uang sungguhan.

### 2.4 Di Luar Ruang Lingkup
- Integrasi bank, virtual account, QRIS, payment gateway, transfer uang sungguhan.
- Pencairan pinjaman ke rekening nyata.
- Integrasi WhatsApp/SMS berbayar.
- Akuntansi koperasi penuh, jurnal umum, neraca, SHU, pajak, pelaporan regulator.
- Multi-cabang, multi-koperasi, multi-mata-uang.
- Penilaian kredit berbasis AI atau biro kredit.
- Aplikasi iOS dan portal web terpisah.

### 2.5 Batasan dan Asumsi Operasional
- Koperasi fiktif; seluruh nama, anggota, transaksi, dan nominal adalah simulasi.
- Kebijakan nominal simpanan, bunga, plafon, tenor, denda, dan jadwal ditetapkan sebagai konfigurasi demo.
- Pembayaran transfer hanya simulasi unggah bukti; baru sah setelah diverifikasi petugas.
- Pembayaran tunai dicatat petugas dan membutuhkan referensi/nota.
- Satu akun anggota terhubung ke satu profil anggota.
- Akun anggota hanya aktif setelah diverifikasi admin.

---

## 3. Aktor, Role, dan Hak Akses

### 3.1 Definisi Role

| Role | Deskripsi | Contoh kewenangan |
|---|---|---|
| Admin | Pengelola sistem dan kebijakan koperasi. | Kelola akun/role, anggota, konfigurasi, produk, pinjaman, laporan, audit. |
| Petugas | Operator layanan koperasi. | Verifikasi setoran/angsuran, proses pesanan, mutasi stok sesuai izin. |
| Anggota | Pengguna layanan koperasi. | Melihat data sendiri, mengajukan transaksi, membayar, berbelanja. |

### 3.2 Matriks Hak Akses

| Fitur | Admin | Petugas | Anggota |
|---|---|---|---|
| Login/profil | Ya | Ya | Ya |
| Kelola akun dan role | Ya | Tidak | Tidak |
| Verifikasi pendaftaran anggota | Ya | Tidak | Tidak |
| Lihat daftar seluruh anggota | Ya | Terbatas | Tidak |
| Lihat profil sendiri | Ya | Ya | Ya |
| Ajukan setoran simpanan | Tidak | Untuk anggota | Ya |
| Verifikasi setoran | Ya | Ya | Tidak |
| Ajukan pinjaman | Tidak | Tidak | Ya |
| Setujui/tolak pinjaman | Ya | Sesuai delegasi | Tidak |
| Catat pencairan simulasi | Ya | Sesuai delegasi | Tidak |
| Lihat jadwal angsuran sendiri | Tidak | Untuk layanan | Ya |
| Verifikasi pembayaran angsuran | Ya | Ya | Tidak |
| Kelola kategori/produk | Ya | Sesuai izin | Tidak |
| Kelola stok | Ya | Ya | Tidak |
| Checkout/beli produk | Tidak | Bantu transaksi | Ya |
| Lihat laporan keseluruhan | Ya | Terbatas | Tidak |
| Lihat audit log | Ya | Tidak | Tidak |

Hak akses final harus diterapkan di backend melalui middleware/policy, bukan hanya menyembunyikan tombol di Flutter. Akses data anggota dibatasi berdasarkan identitas akun yang login.

---

## 4. Kebutuhan Fungsional

| ID | Modul | Kebutuhan sistem | Aktor |
|---|---|---|---|
| FR-01 | Autentikasi | Login memakai email dan password. | Semua role |
| FR-02 | Registrasi | Menerima pendaftaran calon anggota dengan status menunggu verifikasi. | Calon anggota |
| FR-03 | Verifikasi anggota | Admin menyetujui atau menolak pendaftaran dengan alasan. | Admin |
| FR-04 | Role access | Membatasi endpoint dan menu berdasarkan role serta izin. | Semua role |
| FR-05 | Profil | Melihat dan mengubah data profil yang diizinkan. | Semua role |
| FR-06 | Manajemen anggota | Mencari, melihat, mengubah status, dan melihat detail anggota. | Admin |
| FR-07 | Jenis simpanan | Mengatur jenis simpanan, nominal ketentuan, frekuensi, status aktif. | Admin |
| FR-08 | Pengajuan setoran | Membuat permintaan setoran untuk jenis simpanan yang diizinkan. | Anggota |
| FR-09 | Verifikasi setoran | Menerima atau menolak setoran dan mencatat alasan. | Petugas/Admin |
| FR-10 | Saldo simpanan | Menampilkan saldo per jenis simpanan dari transaksi yang diposting. | Anggota/Admin |
| FR-11 | Riwayat simpanan | Menampilkan riwayat setoran dan reversal dengan filter periode. | Anggota/Admin |
| FR-12 | Pengaturan pinjaman | Mengatur bunga, metode, tenor, plafon, ketentuan pinjaman. | Admin |
| FR-13 | Simulasi pinjaman | Menghitung estimasi angsuran sebelum pengajuan dikirim. | Anggota |
| FR-14 | Pengajuan pinjaman | Anggota aktif mengirim pengajuan dengan nominal, tujuan, tenor. | Anggota |
| FR-15 | Review pinjaman | Meninjau, menyetujui, atau menolak pengajuan disertai alasan. | Admin/Petugas |
| FR-16 | Pencairan pinjaman | Mencatat tanggal dan nominal pencairan simulasi. | Petugas/Admin |
| FR-17 | Jadwal angsuran | Membangkitkan jadwal angsuran setelah pinjaman dicairkan. | Sistem |
| FR-18 | Pembayaran angsuran | Anggota mengajukan pembayaran atau petugas mencatat pembayaran tunai. | Anggota/Petugas |
| FR-19 | Verifikasi angsuran | Memverifikasi pembayaran dan memperbarui kewajiban. | Petugas/Admin |
| FR-20 | Status pinjaman | Mengubah status menjadi berjalan, terlambat, atau lunas. | Sistem |
| FR-21 | Kategori produk | Mengelola kategori produk. | Admin |
| FR-22 | Produk | Mengelola nama, deskripsi, foto, harga, SKU, status produk. | Admin/Petugas |
| FR-23 | Stok | Mencatat stok masuk, keluar, penyesuaian, dan riwayat mutasi. | Admin/Petugas |
| FR-24 | Katalog | Melihat, mencari, dan memfilter produk aktif. | Anggota |
| FR-25 | Keranjang | Menambah, mengubah jumlah, menghapus item keranjang. | Anggota |
| FR-26 | Checkout | Memvalidasi stok dan harga lalu membuat pesanan secara atomik. | Anggota/Petugas |
| FR-27 | Pembayaran penjualan | Simulasi tunai atau transfer dengan status pembayaran. | Anggota/Petugas |
| FR-28 | Riwayat pembelian | Melihat pesanan dan status pembelian miliknya. | Anggota |
| FR-29 | Notifikasi | Membuat notifikasi dalam aplikasi atas kejadian penting. | Semua role |
| FR-30 | Dashboard | Menampilkan ringkasan sesuai role dan periode. | Semua role |
| FR-31 | Laporan | Melihat dan memfilter laporan simpanan, pinjaman, angsuran, penjualan, stok. | Admin |
| FR-32 | Ekspor laporan | Ekspor laporan dasar ke PDF; Excel fitur tambahan jika waktu cukup. | Admin |
| FR-33 | Audit log | Mencatat aktor, aktivitas, entitas, waktu, metadata untuk tindakan kritis. | Sistem |
| FR-34 | Pembatalan/reversal | Pembatalan atau reversal sesuai status dan izin tanpa menghapus jejak. | Admin |

---

## 5. Aturan Bisnis

| ID | Aturan |
|---|---|
| BR-01 | Email harus unik dan dinormalisasi menjadi huruf kecil. |
| BR-02 | Password tidak disimpan sebagai teks biasa; gunakan hashing Laravel. |
| BR-03 | Registrasi anggota berstatus menunggu sampai diverifikasi admin. |
| BR-04 | Hanya anggota berstatus aktif yang dapat mengajukan simpanan, pinjaman, atau pembelian. |
| BR-05 | Simpanan pokok hanya boleh diposting satu kali per anggota, kecuali ada kebijakan khusus terdokumentasi. |
| BR-06 | Setoran baru menambah saldo setelah diverifikasi dan diposting. |
| BR-07 | Setoran yang ditolak tidak memengaruhi saldo. |
| BR-08 | Saldo dihitung dari transaksi diposting dikurangi reversal sah; saldo tidak boleh diedit manual. |
| BR-09 | Nominal transaksi harus lebih besar dari nol dan sesuai batas konfigurasi. |
| BR-10 | Bunga, metode, plafon, tenor, dan biaya disimpan sebagai snapshot pada pengajuan/pinjaman. |
| BR-11 | Simulasi angsuran di Flutter hanya pratinjau; perhitungan final di backend. |
| BR-12 | Hanya admin/petugas berizin yang dapat menyetujui atau menolak pinjaman. |
| BR-13 | Pemberi persetujuan tidak boleh menyetujui pengajuan atas nama anggota yang sama dengan dirinya. |
| BR-14 | Jadwal angsuran dibuat satu kali setelah pencairan dicatat. |
| BR-15 | Total pembayaran angsuran tidak boleh melebihi sisa kewajiban kecuali kebijakan kelebihan bayar ditetapkan. |
| BR-16 | Pembayaran angsuran terverifikasi tidak boleh dihapus; koreksi memakai reversal. |
| BR-17 | Pinjaman LUNAS hanya jika sisa kewajiban nol. |
| BR-18 | Produk nonaktif tidak dapat dibeli. |
| BR-19 | Jumlah item keranjang harus bilangan bulat positif. |
| BR-20 | Checkout memvalidasi ulang harga dan stok di backend. |
| BR-21 | Stok tidak boleh negatif; perubahan stok punya catatan mutasi. |
| BR-22 | Pengurangan stok dilakukan satu kali sesuai kebijakan status penjualan yang dipilih. |
| BR-23 | Jika pesanan dibatalkan setelah stok dikurangi, buat mutasi stok masuk balik. |
| BR-24 | Harga dan nama produk disimpan sebagai snapshot pada detail penjualan. |
| BR-25 | Setiap transaksi punya nomor unik dan idempotency key untuk operasi sensitif. |
| BR-26 | Anggota hanya dapat membaca data pribadi dan transaksi miliknya. |
| BR-27 | Perubahan status kritis menyimpan aktor, waktu, status sebelum/sesudah, alasan. |
| BR-28 | Semua nominal DECIMAL(15,2); hindari FLOAT/DOUBLE. |
| BR-29 | Jatuh tempo konsisten; jika tanggal tidak ada di bulan target, pakai hari terakhir bulan. |
| BR-30 | Zona waktu tampilan Asia/Jakarta; waktu backend disimpan konsisten. |
| BR-31 | Laporan berasal dari transaksi sah dan tidak mencampur saldo simpanan dengan kas bebas koperasi. |
| BR-32 | Admin tidak boleh menghapus permanen transaksi keuangan yang sudah diposting. |

---

## 6. Kebutuhan Nonfungsional

| ID | Persyaratan |
|---|---|
| NFR-01 Kinerja | Halaman daftar utama ≤3 detik untuk dataset demo; gunakan pagination. |
| NFR-02 Keandalan | Operasi keuangan dan stok memakai database transaction. |
| NFR-03 Keamanan | HTTPS saat deployment; password di-hash; token dilindungi; validasi dan otorisasi di backend. |
| NFR-04 Privasi | Data anggota hanya diakses pemilik atau role berwenang. |
| NFR-05 Kemudahan penggunaan | Bahasa Indonesia, label konsisten, format Rupiah, pesan validasi jelas. |
| NFR-06 Kompatibilitas | Target Android 10 atau lebih baru. |
| NFR-07 Maintainability | Kode dipisah per feature, repository/service/provider, penamaan konsisten, Git. |
| NFR-08 Skalabilitas | Endpoint daftar memakai pagination, filter, indeks relevan. |
| NFR-09 Auditability | Perubahan status transaksi kritis dapat ditelusuri. |
| NFR-10 Backup | Database demo dibackup sebelum perubahan skema besar dan sebelum presentasi. |
| NFR-11 Aksesibilitas | Kontras memadai, target sentuh nyaman, form berlabel. |
| NFR-12 Observability | Backend mencatat error tanpa membocorkan password, token, data sensitif. |

---

## 7. Alur Proses Utama

### 7.1 Registrasi dan Aktivasi Anggota
Calon anggota → isi registrasi → validasi server → akun dibuat (PENDING) → admin memeriksa → [Setujui: akun aktif + nomor anggota] / [Tolak: alasan tersimpan] → anggota login dan mengakses layanan sesuai role.

### 7.2 Setoran Simpanan
Anggota membuat permintaan setoran → status menunggu verifikasi → petugas memeriksa bukti / mencatat penerimaan tunai → [Terima: transaksi POSTED, saldo bertambah, kas masuk tercatat] / [Tolak: status DITOLAK, saldo tidak berubah] → notifikasi dibuat.

### 7.3 Pinjaman
Anggota aktif mengisi pengajuan → backend validasi plafon/tenor/kebijakan → status DIAJUKAN → admin review → [Tolak: alasan] / [Setujui: DISETUJUI] → petugas mencatat pencairan simulasi → sistem membuat jadwal angsuran → status BERJALAN → pembayaran diverifikasi → LUNAS saat sisa = 0.

### 7.4 Pembelian Produk
Anggota menambah produk ke keranjang → checkout → backend membaca harga/stok terbaru dan mengunci stok → validasi stok → buat penjualan + detail + pembayaran + mutasi stok → commit transaksi → tampilkan nomor pesanan. Jika gagal, rollback seluruh perubahan.

### 7.5 Status yang Disarankan (versi SRS asli)

| Objek | Status utama |
|---|---|
| Pendaftaran | PENDING, APPROVED, REJECTED |
| Setoran simpanan | PENDING, VERIFIED/POSTED, REJECTED, REVERSED |
| Pengajuan pinjaman | DRAFT, SUBMITTED, UNDER_REVIEW, APPROVED, REJECTED, CANCELLED |
| Pinjaman | APPROVED, DISBURSED, ACTIVE, PAID_OFF, DEFAULTED/CANCELLED |
| Angsuran | UNPAID, PARTIAL, PAID, OVERDUE |
| Pembayaran | PENDING, VERIFIED, REJECTED, REVERSED |
| Pesanan | PENDING_PAYMENT, PAID, PROCESSING, COMPLETED, CANCELLED, REFUNDED |
| Produk | ACTIVE, INACTIVE |

> Status final yang berlaku ada di kamus enum `AGENTS.md`/`spesifikasi-backend.md`. Jangan membuat ejaan status berbeda pada tiap modul.

---

## 8. Rancangan Database dan Kamus Data

Database utama `db_kopin`, InnoDB, BIGINT UNSIGNED untuk PK/FK. `created_at`/`updated_at` untuk tabel operasional; `deleted_at` hanya untuk master data, bukan transaksi keuangan. Singkatan: PK, FK, UQ, NN (Not Null), IDX.

> **Catatan:** Tabel di bawah adalah versi SRS asli. Versi final yang sudah dimigrasikan (Tahap 2) menghapus `pengajuan_anggota`, `bukti_path`, serta `stok_opname`/`detail_stok_opname`/`pengeluaran` (ditunda), dan menambah `transaksi_asal_id`. Lihat migrasi di `kopin_api/database/migrations/`.

| Tabel | Kolom dan constraint utama | Kegunaan |
|---|---|---|
| 1. roles | id PK; nama VARCHAR(30) UQ NN; deskripsi VARCHAR(150) NULL; timestamps | Master role: admin, petugas, anggota. |
| 2. users | id PK; role_id FK→roles; nama VARCHAR(100) NN; email VARCHAR(150) UQ NN; password VARCHAR(255) NN; no_telepon VARCHAR(20) NULL; status VARCHAR(20) NN; email_verified_at NULL; remember_token; timestamps | Akun login. |
| 3. anggota | id PK; user_id UQ FK→users; nomor_anggota VARCHAR(30) UQ; nik; tempat_lahir; tanggal_lahir; jenis_kelamin; alamat; pekerjaan; tanggal_gabung; status_keanggotaan NN; timestamps | Profil keanggotaan. Hindari data sensitif yang tidak perlu. |
| 4. pengajuan_anggota | id PK; user_id FK; nomor_referensi UQ; data_pengajuan JSON; status; diperiksa_oleh FK; alasan_penolakan; diperiksa_pada | *(Dihapus pada versi final.)* |
| 5. jenis_simpanan | id PK; kode UQ NN; nama NN; deskripsi; nominal_ketentuan DECIMAL(15,2) NULL; frekuensi; wajib BOOL; aktif BOOL | Jenis pokok, wajib, sukarela. |
| 6. simpanan | id PK; nomor_transaksi UQ; anggota_id FK; jenis_simpanan_id FK; tipe_transaksi (SETOR/REVERSAL); nominal DECIMAL(15,2); periode VARCHAR(7); metode_bayar; status; bukti_path; diverifikasi_oleh FK; diverifikasi_pada; catatan; idempotency_key UQ | Ledger setoran dan reversal. Nominal selalu positif, arah ditentukan tipe. |
| 7. pengaturan_pinjaman | id PK; nama_kebijakan; metode_bunga; bunga_bulanan DECIMAL(7,4); plafon_min; plafon_max; tenor_min; tenor_max; biaya_admin; aktif; berlaku_mulai; berlaku_sampai | Versi kebijakan pinjaman. |
| 8. pinjaman | id PK; nomor_pinjaman UQ; anggota_id FK; pengaturan_pinjaman_id FK; nominal_pokok; metode_bunga; bunga_bulanan; tenor_bulan; total_bunga; biaya_admin; total_kewajiban; tujuan; status_pengajuan; status_pinjaman; diajukan_pada; diputuskan_oleh FK; diputuskan_pada; alasan_keputusan; dicairkan_pada | Snapshot nilai dan kebijakan. |
| 9. angsuran | id PK; pinjaman_id FK; angsuran_ke; jatuh_tempo DATE; pokok; bunga; denda DEFAULT 0; total_tagihan; total_terbayar DEFAULT 0; sisa_tagihan; status; UQ(pinjaman_id, angsuran_ke) | Jadwal pembayaran. |
| 10. pembayaran_angsuran | id PK; nomor_pembayaran UQ; angsuran_id FK; nominal; metode; status; bukti_path; dicatat_oleh FK; diverifikasi_oleh FK; dibayar_pada; diverifikasi_pada; idempotency_key UQ; catatan | Riwayat pembayaran angsuran; verifikasi wajib. |
| 11. kategori_produk | id PK; nama UQ; deskripsi; aktif | Master kategori. |
| 12. produk | id PK; kategori_produk_id FK; sku UQ; nama; deskripsi; foto_path; harga_jual DECIMAL(15,2); stok_saat_ini INT DEFAULT 0; stok_minimum INT DEFAULT 0; satuan; status | Master produk. Harga transaksi disalin ke detail_penjualan. |
| 13. mutasi_stok | id PK; nomor_mutasi UQ; produk_id FK; jenis_mutasi (MASUK/KELUAR/PENYESUAIAN/RETUR); jumlah; stok_sebelum; stok_sesudah; sumber_tipe; sumber_id; alasan; dibuat_oleh FK; created_at | Ledger perubahan stok. |
| 14. keranjang | id PK; anggota_id FK; status | Keranjang aktif anggota. |
| 15. detail_keranjang | id PK; keranjang_id FK; produk_id FK; jumlah; UQ(keranjang_id, produk_id) | Item keranjang; harga tidak final sampai checkout. |
| 16. penjualan | id PK; nomor_transaksi UQ; anggota_id FK; subtotal; diskon DEFAULT 0; total; status_pesanan; status_pembayaran; metode_bayar; dibuat_pada; diproses_oleh FK; selesai_pada; catatan | Header penjualan/pesanan. |
| 17. detail_penjualan | id PK; penjualan_id FK; produk_id FK; sku_snapshot; nama_produk_snapshot; harga_satuan; jumlah; subtotal | Snapshot produk saat transaksi. |
| 18. pembayaran_penjualan | id PK; nomor_pembayaran UQ; penjualan_id FK; metode; nominal; status; bukti_path; diverifikasi_oleh FK; dibayar_pada; diverifikasi_pada; idempotency_key UQ | Pembayaran penjualan. |
| 19. bukti_pembayaran | id PK; tipe_transaksi; transaksi_id; file_path; nama_file_asli; mime_type; ukuran_byte; diunggah_oleh FK; created_at | Lampiran bukti (polymorphic logis). Validasi tipe/ukuran wajib. |
| 20. notifikasi | id PK; user_id FK; judul; pesan; tipe; referensi_tipe; referensi_id; dibaca_pada; created_at | Notifikasi in-app. |
| 21. log_aktivitas | id PK; user_id FK NULL; aksi; entitas; entitas_id; nilai_sebelum JSON; nilai_sesudah JSON; ip_address; user_agent; created_at | Audit tindakan kritis. Jangan simpan password/token. |
| 22. kas_transaksi | id PK; nomor_transaksi UQ; tanggal; arah; kategori; sumber_tipe; sumber_id; nominal; keterangan; dicatat_oleh FK; created_at | Arus kas simulasi dengan sumber transaksi jelas. |
| 23. pengeluaran | id PK; nomor_pengeluaran UQ; kategori; nominal; tanggal; deskripsi; bukti_path; status; dibuat_oleh FK; disetujui_oleh FK | *(Ditunda.)* |
| 24. pengaturan_koperasi | id PK; nama_koperasi; alamat; telepon; email; logo_path; mata_uang DEFAULT 'IDR'; zona_waktu | Identitas dan konfigurasi umum. |
| 25. riwayat_status | id PK; entitas_tipe; entitas_id; status_sebelum; status_sesudah; alasan; diubah_oleh FK; diubah_pada | Riwayat perubahan status. |
| 26. stok_opname | id PK; nomor_opname UQ; tanggal; status; catatan; dibuat_oleh; disetujui_oleh | *(Ditunda.)* |
| 27. detail_stok_opname | id PK; stok_opname_id FK; produk_id FK; stok_sistem; stok_fisik; selisih; alasan; UQ(stok_opname_id, produk_id) | *(Ditunda.)* |

### 8.1 Indeks dan Constraint Penting
- `users.email`, `anggota.nomor_anggota`, `produk.sku`, dan semua nomor transaksi wajib UNIQUE.
- Semua FK bertipe sama dengan PK yang dirujuk.
- Indeks pada anggota_id, status, tanggal, jatuh_tempo, kategori_produk_id, produk_id, nomor_transaksi sesuai query.
- CHECK nominal > 0, jumlah > 0, stok >= 0, tenor > 0 (MySQL 8.0.16+).
- UNIQUE(pinjaman_id, angsuran_ke) dan UNIQUE(keranjang_id, produk_id).
- ON DELETE RESTRICT untuk tabel transaksi.
- Saldo tidak disimpan sebagai angka bebas edit; hitung dari ledger atau jaga ringkasan lewat transaksi atomik.
- Bukti pembayaran disimpan di storage; database hanya menyimpan path dan metadata.

---

## 9. ERD dan Relasi

ERD Mermaid (tempel ke Mermaid Live Editor), dipecah per domain.

### 9.1 Akun dan Simpanan
```mermaid
erDiagram
  ROLES ||--o{ USERS : role
  USERS ||--o| ANGGOTA : profil
  USERS ||--o{ SIMPANAN : verifikasi
  ANGGOTA ||--o{ SIMPANAN : memiliki
  JENIS_SIMPANAN ||--o{ SIMPANAN : jenis
```

### 9.2 Pinjaman dan Angsuran
```mermaid
erDiagram
  ANGGOTA ||--o{ PINJAMAN : mengajukan
  PENGATURAN_PINJAMAN ||--o{ PINJAMAN : kebijakan
  PINJAMAN ||--|{ ANGSURAN : memiliki
  ANGSURAN ||--o{ PEMBAYARAN_ANGSURAN : dibayar
  USERS ||--o{ PINJAMAN : memutuskan
```

### 9.3 Produk, Stok, dan Penjualan
```mermaid
erDiagram
  KATEGORI_PRODUK ||--o{ PRODUK : mengelompokkan
  PRODUK ||--o{ MUTASI_STOK : mutasi
  ANGGOTA ||--o{ KERANJANG : memiliki
  KERANJANG ||--o{ DETAIL_KERANJANG : berisi
  PRODUK ||--o{ DETAIL_KERANJANG : dipilih
  ANGGOTA ||--o{ PENJUALAN : membeli
  PENJUALAN ||--|{ DETAIL_PENJUALAN : terdiri
  PRODUK ||--o{ DETAIL_PENJUALAN : snapshot
  PENJUALAN ||--o{ PEMBAYARAN_PENJUALAN : dibayar
```

### 9.4 Relasi Pendukung
USERS 1—N NOTIFIKASI; USERS 1—N LOG_AKTIVITAS; USERS 1—N KAS_TRANSAKSI; ENTITAS TRANSAKSI 1—N RIWAYAT_STATUS; PRODUK 1—N MUTASI_STOK. Implementasi fisik menyesuaikan nama foreign key pada kamus data.

---

## 10. Rancangan REST API

### 10.1 Standar API
- Prefix `/api/v1`. JSON; upload `multipart/form-data`.
- Autentikasi Laravel Sanctum bearer token; endpoint privat memakai `auth:sanctum` dan pemeriksaan role/policy.
- Daftar data memakai pagination dan filter/sort yang diizinkan.
- Operasi sensitif menerima header `Idempotency-Key`.
- Validasi gagal: HTTP 422 dengan detail field.
- Jangan mengirim password, token, atau data sensitif dalam respons.

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| POST | /auth/register | Publik | Daftar calon anggota |
| POST | /auth/login | Publik | Login dan terbitkan token |
| POST | /auth/logout | Semua role | Cabut token aktif |
| GET | /me | Semua role | Profil pengguna login |
| PUT | /me | Semua role | Perbarui profil yang diizinkan |
| GET | /admin/registrations | Admin | Daftar pendaftaran |
| PATCH | /admin/registrations/{id} | Admin | Setujui/tolak pendaftaran |
| GET | /admin/members | Admin/Petugas terbatas | Daftar anggota |
| GET | /savings/types | Semua role | Jenis simpanan aktif |
| GET | /savings | Anggota/Admin | Riwayat simpanan sesuai izin |
| POST | /savings | Anggota/Petugas | Buat permintaan setoran |
| POST | /savings/{id}/verify | Admin/Petugas | Verifikasi setoran |
| GET | /loans/policies | Anggota | Kebijakan pinjaman aktif |
| POST | /loans/simulate | Anggota | Simulasi angsuran |
| GET | /loans | Anggota/Admin | Daftar pinjaman |
| POST | /loans | Anggota | Ajukan pinjaman |
| POST | /admin/loans/{id}/decision | Admin/Petugas berizin | Setujui/tolak |
| POST | /admin/loans/{id}/disburse | Admin/Petugas berizin | Catat pencairan simulasi |
| GET | /installments | Anggota/Admin | Jadwal angsuran |
| POST | /installments/{id}/payments | Anggota/Petugas | Ajukan/catat pembayaran |
| POST | /installment-payments/{id}/verify | Admin/Petugas | Verifikasi pembayaran |
| GET | /products | Publik/Anggota | Katalog produk aktif |
| GET | /products/{id} | Publik/Anggota | Detail produk |
| POST | /admin/products | Admin/Petugas berizin | Tambah produk |
| PUT | /admin/products/{id} | Admin/Petugas berizin | Ubah produk |
| POST | /admin/products/{id}/stock-movements | Admin/Petugas | Mutasi stok |
| GET | /cart | Anggota | Lihat keranjang |
| POST | /cart/items | Anggota | Tambah item |
| PATCH | /cart/items/{id} | Anggota | Ubah jumlah |
| DELETE | /cart/items/{id} | Anggota | Hapus item |
| POST | /checkout | Anggota | Buat penjualan |
| GET | /orders | Anggota/Admin | Riwayat pesanan |
| POST | /orders/{id}/payments | Anggota/Petugas | Catat pembayaran penjualan |
| GET | /notifications | Semua role | Daftar notifikasi |
| PATCH | /notifications/{id}/read | Semua role | Tandai dibaca |
| GET | /admin/reports/summary | Admin | Ringkasan dashboard |
| GET | /admin/reports/savings | Admin | Laporan simpanan |
| GET | /admin/reports/loans | Admin | Laporan pinjaman |
| GET | /admin/reports/sales | Admin | Laporan penjualan |
| GET | /admin/reports/stock | Admin | Laporan stok |

### 10.2 Contoh Respons Sukses
```json
{
  "success": true,
  "message": "Pengajuan simpanan berhasil dibuat",
  "data": {"id": 101, "nomor_transaksi": "SMP-2026-000101", "nominal": "100000.00", "status": "PENDING"},
  "meta": null
}
```

### 10.3 Format Error
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {"nominal": ["Nominal harus lebih besar dari 0."]}
}
```

---

## 11. Standar UI/UX dan Navigasi

### 11.1 Arah Visual

| Elemen | Standar |
|---|---|
| Gaya | Modern profesional seperti aplikasi perbankan; bersih, tidak terlalu ramai. |
| Primary | #142B4A (navy) |
| Secondary | #2878D0 (biru) |
| Success | #18A77B (hijau) |
| Warning | #F0A33A (oranye) |
| Background | #F6F8FB atau putih |
| Typography | Roboto atau font sistem; hierarki judul, label, isi konsisten. |
| Komponen | Card, AppBar, bottom navigation, form field, dialog, status chip, loading/empty/error state. |
| Format uang | Rp1.000.000, memakai intl. |
| Bahasa | Indonesia konsisten; hindari campuran istilah tanpa penjelasan. |

### 11.2 Navigasi Anggota

| Menu | Halaman |
|---|---|
| Beranda | Ringkasan saldo, pinjaman aktif, tagihan terdekat, pintasan layanan. |
| Simpanan | Ringkasan per jenis, ajukan setoran, riwayat, detail transaksi. |
| Pinjaman | Simulasi, ajukan, status, detail pinjaman, jadwal angsuran. |
| Belanja | Kategori, katalog, detail produk, keranjang, checkout, pesanan. |
| Profil | Data diri, ubah password, notifikasi, bantuan, logout. |

### 11.3 Navigasi Admin/Petugas

| Menu | Fitur |
|---|---|
| Dashboard | KPI, antrean verifikasi, ringkasan aktivitas. |
| Keanggotaan | Pendaftaran, daftar anggota, detail, status. |
| Simpan Pinjam | Verifikasi setoran, review pinjaman, pencairan, pembayaran angsuran. |
| Produk & Stok | Kategori, produk, mutasi, stok opname (ditunda). |
| Penjualan | Daftar pesanan, pembayaran, proses dan penyelesaian. |
| Laporan | Simpanan, pinjaman, angsuran, penjualan, stok, kas. |
| Pengaturan | Identitas koperasi, kebijakan, pengguna, audit log (khusus admin). |

### 11.4 Kondisi Tampilan Wajib
- Loading: indikator saat mengambil/mengirim data.
- Empty: pesan bahwa data belum tersedia dan tindakan berikutnya.
- Error: pesan mudah dipahami dan tombol coba lagi.
- Success: konfirmasi jelas setelah transaksi berhasil.
- Validation: pesan kesalahan dekat field.
- Confirmation: dialog untuk tindakan kritis (setuju, tolak, batalkan, checkout).

---

## 12. Arsitektur dan Struktur Proyek

### 12.1 Lingkungan Pengembangan
Windows: VS Code (Flutter + Laravel), Android Studio (SDK/emulator), Git, PHP + Composer, MySQL, Postman. Server lokal pilih salah satu Laragon atau XAMPP; jangan menjalankan dua MySQL pada port yang sama. Flutter stable channel dengan versi sama di semua perangkat. Figma untuk desain, Git + GitHub untuk kolaborasi.

### 12.2 Arsitektur Backend
Flutter App → Dio API Client → Laravel Routes (api.php) → Middleware (Sanctum, Role) → Form Request Validation → Controller → Service / Business Logic → Eloquent Model → MySQL (DB Transaction) → JSON Response.

### 12.3 Struktur Folder Flutter
```
kopin_mobile/
  lib/
    main.dart
    app.dart
    core/ (config, constants, theme, router, network, utils, widgets)
    features/ (auth, dashboard, profile, anggota, simpanan, pinjaman, angsuran,
               produk, cart, checkout, penjualan, notifikasi, laporan, admin)
    shared/ (models, providers)
  assets/ (images, icons)
```

### 12.4 Struktur Folder Laravel
```
kopin_api/
  app/Http/{Controllers/Api/V1, Requests, Middleware, Resources}
  app/{Models, Services, Policies}
  database/{migrations, seeders, factories}
  routes/api.php
  tests/{Feature, Unit}
  storage/app/public/
```

### 12.5 Aturan Integrasi
- Satu orang menjadi penjaga kontrak API dan skema database; perubahan diumumkan.
- Flutter menyimpan base URL lewat environment/config, bukan hardcode tersebar.
- Model request/response konsisten; nominal dikirim sebagai string desimal.
- Jangan menaruh aturan hitung bunga, saldo, atau stok hanya di Flutter.
- Sediakan seed data dan akun demo untuk tiap role.
- Gunakan `.env` lokal; jangan commit credential.

---

## 13. Keamanan, Integritas, dan Audit

| Area | Ketentuan |
|---|---|
| Autentikasi | Sanctum bearer token; logout mencabut token; akun nonaktif tidak dapat memakai API. |
| Otorisasi | Middleware role dan policy per resource; cek kepemilikan data di backend. |
| Password | Hash Laravel; jangan pernah log password. |
| Validasi | Validasi server untuk seluruh input: nominal, file, status, relasi. |
| Upload | Batasi MIME (JPEG/PNG/PDF), ukuran, nama file acak; storage privat untuk bukti transaksi. |
| Transaksi DB | `DB::transaction` untuk posting setoran, pembayaran, checkout, mutasi stok, reversal. |
| Race condition | `lockForUpdate` atau atomic update untuk stok dan pembayaran. |
| Idempotensi | Idempotency key atau unique reference untuk mencegah pemrosesan ganda. |
| Audit | Catat siapa, kapan, entitas, perubahan status, alasan; log tidak diubah/dihapus tanpa prosedur. |
| Transport | HTTPS pada server yang dapat diakses dari luar perangkat. |
| Secret | Credential di `.env` dan secure storage. |
| Backup | Backup database dan file upload sebelum demo/finalisasi. |

### 13.1 Transaksi Keuangan dan Reversal
Transaksi yang telah diposting tidak boleh diedit atau dihapus langsung. Jika terjadi kesalahan, sistem membuat transaksi reversal yang mengacu pada transaksi asli, menyimpan alasan dan aktor, lalu memperbarui saldo/kas secara atomik (tipe REVERSAL + `transaksi_asal_id`).

### 13.2 Batas Keamanan Demo
Aplikasi ini simulasi akademik, bukan sistem keuangan produksi. Jangan mengunggah data pribadi/keuangan nyata. Akun demo memakai data fiktif; password demo tidak boleh dipakai ulang di layanan pribadi.

---

## 14. Rencana Pengujian dan Kriteria Penerimaan

### 14.1 Jenis Pengujian

| Jenis | Tujuan | Contoh |
|---|---|---|
| Unit test | Fungsi terisolasi | Bunga flat, format rupiah, validasi nominal |
| API/Feature test | Endpoint dan aturan backend | Login, role access, pengajuan pinjaman, checkout |
| Widget test | Komponen Flutter | Form login, status badge, empty state |
| Integration test | Alur antar modul | Checkout sampai stok berubah; pembayaran sampai angsuran diperbarui |
| UAT | Kebutuhan pengguna terpenuhi | Tiap role mencoba alur utama |
| Security test dasar | Akses tidak sah | Anggota membaca transaksi anggota lain; petugas mengakses menu admin |

### 14.2 Test Case Minimum

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| TC-001 | Login email/password valid | Masuk ke dashboard sesuai role. |
| TC-002 | Password salah | Login ditolak dengan pesan aman. |
| TC-003 | Akun pending login | Akses ditolak atau diarahkan ke status verifikasi. |
| TC-004 | Anggota akses endpoint admin | HTTP 403. |
| TC-005 | Anggota meminta data anggota lain | HTTP 403/404 tanpa membocorkan data. |
| TC-006 | Registrasi email duplikat | Validasi gagal. |
| TC-007 | Setoran nominal 0/negatif | Ditolak backend. |
| TC-008 | Setoran diverifikasi | Saldo bertambah tepat satu kali. |
| TC-009 | Setoran ditolak | Saldo tidak berubah. |
| TC-010 | Simpanan pokok kedua | Ditolak jika sudah pernah diposting. |
| TC-011 | Pinjaman melebihi plafon | Pengajuan ditolak validasi. |
| TC-012 | Pinjaman disetujui | Status berubah dan aktor tercatat. |
| TC-013 | Pencairan dicatat dua kali | Request kedua ditolak/dianggap duplikat. |
| TC-014 | Jadwal angsuran dibuat | Jumlah jadwal sama dengan tenor. |
| TC-015 | Bayar angsuran valid | Sisa kewajiban berkurang sesuai nominal. |
| TC-016 | Bayar lebih dari sisa tagihan | Ditolak kecuali kebijakan mengizinkan. |
| TC-017 | Pembayaran diverifikasi dua kali | Tidak menggandakan saldo pembayaran. |
| TC-018 | Produk nonaktif dibeli | Checkout ditolak. |
| TC-019 | Checkout melebihi stok | Ditolak dan stok tidak berubah. |
| TC-020 | Dua checkout mengambil stok terakhir | Hanya yang valid berhasil; stok tidak negatif. |
| TC-021 | Checkout berhasil | Header, detail, pembayaran/status, mutasi stok konsisten. |
| TC-022 | Pesanan dibatalkan | Stok kembali hanya jika sebelumnya dikurangi dan reversal tercatat. |
| TC-023 | Upload file tidak diizinkan | Upload ditolak. |
| TC-024 | Laporan filter tanggal | Hasil sesuai rentang tanggal. |
| TC-025 | Logout | Token tidak dapat digunakan kembali. |

### 14.3 Kriteria Penerimaan Sistem
- Ketiga role dapat login dan hanya melihat menu sesuai hak akses.
- Anggota hanya melihat data sendiri.
- Setoran terverifikasi menambah saldo satu kali; setoran ditolak tidak mengubah saldo.
- Pengajuan pinjaman mengikuti plafon, bunga, tenor aktif.
- Persetujuan dan pencairan tercatat; jadwal angsuran sesuai tenor dan total kewajiban.
- Pembayaran terverifikasi memperbarui sisa tagihan tanpa duplikasi.
- Checkout memvalidasi stok dan tidak pernah membuat stok negatif.
- Laporan sesuai transaksi diposting dan filter yang dipilih.
- Aplikasi menampilkan loading, empty, error, dan success state.
- Tidak ada bug kritis yang menghambat alur demo utama.

---

## 15. Pembagian Kerja Lima Anggota

| Penanggung jawab | Tanggung jawab | Deliverable utama |
|---|---|---|
| Anggota 1: Project Leader | Koordinasi, repo, arsitektur, autentikasi Flutter, routing, integrasi API, code review, build APK. | Login/register, role routing, API client, release APK, integrasi akhir. |
| Anggota 2: Simpan Pinjam | UI dan logika simpanan, pinjaman, angsuran; kerja sama backend aturan transaksi. | Halaman simpanan, simulasi pinjaman, pengajuan, jadwal, pembayaran, test case. |
| Anggota 3: Konsumen | UI dan logika katalog, keranjang, checkout, pesanan; kerja sama backend stok/penjualan. | Katalog, detail produk, cart, checkout, riwayat pesanan, test case. |
| Anggota 4: Backend & Database | Skema MySQL, migration, model, relasi, Sanctum, kontrak API, seeders, service transaksi inti. | ERD final, migrations, API spec, seed data, DB transaction, Postman collection. |
| Anggota 5: Admin, Laporan & QA | Dashboard admin/petugas, verifikasi, master, laporan, QA dan dokumentasi uji. | Dashboard, anggota, verifikasi, produk/stok admin, laporan, test report. |

### 15.1 Kepemilikan Backend
Anggota 4 menjaga database dan integrasi backend, tetapi modul transaksi tidak boleh menjadi beban satu orang. Anggota 2: endpoint dan service simpan pinjam; Anggota 3: penjualan/stok; Anggota 5: admin/laporan. Anggota 4 mereview konsistensi skema, autentikasi, validasi, dan standar API.

### 15.2 Aturan Git
- `main` hanya versi stabil yang telah diuji; `development` cabang integrasi.
- Fitur dikerjakan pada `feature/<nama-fitur>`.
- Pull request wajib punya deskripsi, screenshot bila UI, dan hasil pengujian.
- Minimal satu anggota lain mereview sebelum merge.
- Jangan commit `.env`, token, file build besar, atau credential.
- Selesaikan konflik merge bersama; jangan menimpa pekerjaan anggota lain.

---

## 16. Tahapan, Deliverable, dan Definisi Selesai

| Waktu | Fokus | Aktivitas | Output |
|---|---|---|---|
| Minggu 1 | Analisis dan desain | SRS disepakati; use case, activity, sequence, ERD; wireframe; repo dibuat. | Dokumen baseline dan Figma. |
| Minggu 2 | Setup dan backend dasar | Proyek Flutter dan Laravel, MySQL, migrations awal, auth API, seed role. | Login API dan aplikasi skeleton berjalan. |
| Minggu 3 | Autentikasi dan UI dasar | Registrasi, login, role routing, dashboard awal, profil. | Demo login tiga role. |
| Minggu 4 | Simpan pinjam | Jenis simpanan, setoran, pinjaman, keputusan, pencairan, jadwal angsuran. | Alur pinjaman dan simpanan berjalan. |
| Minggu 5 | Koperasi konsumen | Kategori, produk, stok, cart, checkout, pesanan. | Alur pembelian dan stok berjalan. |
| Minggu 6 | Admin dan laporan | Verifikasi, dashboard, notifikasi, laporan dasar, PDF jika cukup waktu. | Admin dapat mengelola transaksi. |
| Minggu 7 | Integrasi dan QA | Feature test, integration test, security test dasar, perbaikan bug. | Test report dan bug list tertutup. |
| Minggu 8 | Finalisasi | Build APK, backup, dokumentasi, slide, data demo, latihan presentasi. | APK dan paket presentasi final. |

### 16.1 Definition of Ready
- Fitur punya deskripsi, aktor, aturan bisnis, dan acceptance criteria.
- Desain/wireframe tersedia bila ada UI.
- Kontrak API dan struktur data disepakati bila butuh backend.
- Dependensi dan penanggung jawab ditetapkan.

### 16.2 Definition of Done
- Kode masuk branch integrasi lewat Pull Request.
- Tidak ada error build/analyzer yang diketahui pada fitur tersebut.
- Validasi sisi Flutter dan backend tersedia; backend sumber kebenaran.
- Loading, empty, error, success state ditangani.
- Test case lulus dan bukti uji dicatat.
- Tidak ada credential atau data pribadi nyata di repository.
- Dokumentasi endpoint dan perubahan database diperbarui.

---

## 17. Asumsi, Batasan, Risiko, dan Keputusan Terbuka

### 17.1 Risiko Proyek

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Perbedaan versi tools | Build gagal di perangkat anggota. | Sepakati versi Flutter, Dart, PHP, Laravel; catat di README. |
| Konflik Git | Kode tertimpa atau sulit digabung. | Branch per fitur, PR, review, integrasi rutin. |
| Skema database sering berubah | Backend dan Flutter tidak sinkron. | Bekukan ERD baseline; perubahan lewat persetujuan tim. |
| Scope terlalu besar | Fitur inti tidak selesai. | Prioritaskan alur end-to-end; fitur tambahan setelah core selesai. |
| Aturan keuangan ambigu | Saldo/angsuran tidak konsisten. | Tetapkan kebijakan simulasi dan uji rumus sebelum coding. |
| API belum siap | Flutter memakai data dummy terlalu lama. | Siapkan API contract dan mock response lebih awal. |
| Waktu terbatas | Testing dan dokumentasi terabaikan. | Sisihkan minggu khusus QA dan finalisasi. |
| Keamanan data | Data demo atau token bocor. | Data fiktif, `.env`, middleware, secure storage. |

### 17.2 Keputusan Baseline yang Dikunci

| Aspek | Keputusan |
|---|---|
| Nama | KOPIN: Koperasi Digital |
| Jenis | Koperasi fiktif gabungan simpan pinjam dan konsumen |
| Platform / Frontend | Android / Flutter + Dart |
| Backend / Database | Laravel REST API / MySQL |
| Auth | Laravel Sanctum |
| State management / Routing / HTTP | Provider / GoRouter / Dio |
| Role | Admin, Petugas, Anggota |
| Pembayaran | Simulasi tunai/transfer, diverifikasi petugas |
| Mata uang / Bahasa | IDR / Bahasa Indonesia |
| Data | Dummy/fiktif |
| Design | Modern profesional, nuansa aplikasi perbankan |
| Lingkungan lokal | Windows + VS Code + Android Studio + Laragon atau XAMPP |

### 17.3 Hal yang Harus Disepakati Sebelum Modul Keuangan
*(Sudah diputuskan di Tahap 2; lihat AGENTS.md bagian 5.)*
- Nominal simpanan pokok, wajib, dan frekuensinya.
- Apakah simpanan pokok dapat dikembalikan saat anggota keluar.
- Bunga flat atau metode lain, nilai bunga, biaya admin, plafon, tenor.
- Tanggal jatuh tempo angsuran dan kebijakan denda.
- Apakah pembayaran sebagian diperbolehkan.
- Kapan stok dikurangi.
- Apakah pesanan bisa dibatalkan dan bagaimana pengembalian stok dicatat.
- Siapa yang boleh memverifikasi transaksi dan apakah petugas dapat menyetujui pinjaman.

---

## Lampiran A: Seed Data Demo yang Disarankan

| Data | Contoh |
|---|---|
| Nama koperasi | KOPIN Sejahtera (fiktif) |
| Role | admin, petugas, anggota |
| Akun demo | admin@kopin.test, petugas@kopin.test, anggota@kopin.test |
| Kategori produk | Sembako, Alat Tulis, Kebutuhan Rumah Tangga |
| Produk | Beras 5 kg, Minyak 1 L, Gula 1 kg, Buku Tulis |
| Jenis simpanan | Pokok, Wajib, Sukarela |
| Kebijakan pinjaman | Bunga flat 1%/bulan, tenor 3–12 bulan, plafon Rp500.000–Rp10.000.000 |
| Data anggota | Minimal 10 anggota fiktif berstatus aktif/pending/nonaktif |
| Transaksi | Setoran, pengajuan pinjaman, angsuran, penjualan, stok masuk dan keluar |

Password akun demo dibuat saat seeding dengan hashing Laravel, hanya untuk demo lokal.

## Lampiran B: Contoh Rumus dan Validasi

### B.1 Bunga Flat
Total bunga = pokok × bunga bulanan × jumlah bulan. Total kewajiban = pokok + total bunga + biaya administrasi. Angsuran = total kewajiban / tenor. Jika hasil bagi berpecahan rupiah, tetapkan aturan pembulatan dan sesuaikan angsuran terakhir agar total pembayaran tepat sama dengan total kewajiban.

### B.2 Validasi Checkout
1. Pastikan anggota aktif.
2. Pastikan semua produk aktif.
3. Ambil harga terbaru dari database, bukan dari request Flutter.
4. Pastikan jumlah positif dan stok cukup.
5. Kunci baris stok atau gunakan atomic update.
6. Buat header penjualan, detail snapshot, pembayaran/status, dan mutasi stok dalam satu DB transaction.
7. Jika satu langkah gagal, rollback seluruh transaksi.

### B.3 Validasi Pembayaran
1. Pastikan pembayaran berstatus menunggu dan belum pernah diposting.
2. Pastikan nominal sesuai sisa tagihan dan kebijakan pembayaran.
3. Pastikan bukti atau catatan tunai tersedia sesuai metode.
4. Simpan identitas verifikator dan waktu verifikasi.
5. Perbarui total terbayar dan sisa tagihan dalam satu DB transaction.
6. Buat kas masuk dan notifikasi jika pembayaran berhasil diposting.

## Lampiran C: Checklist Persiapan Kick-off
- Semua anggota membaca dokumen SRS ini.
- Tim menyepakati nama koperasi dan data dummy.
- Tim memilih Laragon atau XAMPP.
- Semua perangkat berhasil menjalankan `flutter doctor`.
- Semua perangkat punya Git dan akses repository.
- Satu anggota membuat proyek Flutter dan satu anggota membuat proyek Laravel.
- Tim menyepakati ERD dan status transaksi.
- Tim membuat Figma design system dan API collection.
- Tim menyepakati jadwal rapat dan laporan progres.

**AKHIR DOKUMEN SRS KOPIN, VERSI 1.0**
