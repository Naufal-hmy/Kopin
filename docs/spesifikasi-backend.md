# Spesifikasi Backend KOPIN

Rujukan untuk Laravel/MySQL. Diturunkan dari AGENTS.md; keputusan di AGENTS.md tetap berlaku.

## 6. Kamus Enum (satu sumber untuk Laravel dan Flutter)

Semua nilai **huruf besar bahasa Inggris** di database dan API. Terjemahan Indonesia hanya di UI Flutter. Jangan membuat ejaan berbeda. Buat sebagai PHP backed enum di Laravel dan enum Dart di Flutter.

| Objek | Nilai |
|---|---|
| `users.status` | PENDING, ACTIVE, INACTIVE, BLOCKED |
| `anggota.status_keanggotaan` | PENDING, ACTIVE, REJECTED, INACTIVE |
| `simpanan.tipe_transaksi` | SETOR, REVERSAL |
| `simpanan.status` | PENDING, POSTED, REJECTED |
| `pembayaran_angsuran.status`, `pembayaran_penjualan.status` | PENDING, VERIFIED, REJECTED |
| `metode_bayar` / `metode` | CASH, TRANSFER |
| `pinjaman.status_pengajuan` | SUBMITTED, APPROVED, REJECTED, CANCELLED |
| `pinjaman.status_pinjaman` | NULL, ACTIVE, OVERDUE, PAID_OFF |
| `angsuran.status` | UNPAID, PAID, OVERDUE |
| `penjualan.status_pesanan` | PENDING_PAYMENT, PAID, PROCESSING, COMPLETED, CANCELLED |
| `penjualan.status_pembayaran` | UNPAID, PENDING_VERIFICATION, PAID |
| `produk.status` | ACTIVE, INACTIVE |
| `keranjang.status` | ACTIVE, CHECKED_OUT |
| `mutasi_stok.jenis_mutasi` | MASUK, KELUAR, PENYESUAIAN, RETUR |
| `kas_transaksi.arah` | IN, OUT |

`OVERDUE` ditetapkan oleh scheduled command harian (`jatuh_tempo < hari ini` dan `UNPAID`).
`status_pinjaman` bernilai NULL sampai pinjaman dicairkan.

## 7. Database (db_kopin)

23 tabel inti plus `personal_access_tokens` (Sanctum): roles, users, anggota, jenis_simpanan, simpanan, pengaturan_pinjaman, pinjaman, angsuran, pembayaran_angsuran, kategori_produk, produk, mutasi_stok, keranjang, detail_keranjang, penjualan, detail_penjualan, pembayaran_penjualan, bukti_pembayaran, notifikasi, log_aktivitas, kas_transaksi, riwayat_status, pengaturan_koperasi.

Perubahan dari SRS (sudah diterapkan di migrasi Tahap 2):
- Tabel `pengajuan_anggota` **dihapus**. Registrasi langsung masuk `anggota` berstatus PENDING; `diverifikasi_oleh`, `diverifikasi_pada`, `alasan_penolakan` ada di `anggota`.
- `anggota.nomor_anggota` nullable (dibuat saat disetujui, format `KPN-2026-0001`).
- `transaksi_asal_id` (self-FK, UNIQUE) ada di `simpanan`, `pembayaran_angsuran`, `pembayaran_penjualan` untuk reversal.
- Kolom `bukti_path` **tidak ada**; file bukti hanya lewat `bukti_pembayaran` (polymorphic logis: `tipe_transaksi` = SIMPANAN / ANGSURAN / PENJUALAN).
- `kas_transaksi` UNIQUE `(sumber_tipe, sumber_id, arah)` untuk mencegah kas ganda; diisi otomatis dari transaksi terverifikasi.

Aturan:
- Uang selalu `DECIMAL(15,2)`; jangan FLOAT/DOUBLE. Di PHP hitung dengan string/`bcmath` atau integer sen, bukan float.
- Foreign key transaksi memakai `ON DELETE RESTRICT`. Soft delete hanya untuk master data, bukan transaksi keuangan.
- Perubahan skema lewat migrasi baru. **Jangan mengedit migrasi lama** yang sudah dibagikan ke tim, kecuali disetujui.
- Setiap perubahan status kritis menulis `riwayat_status` (aktor, waktu, sebelum/sesudah, alasan) dan `log_aktivitas`. Jangan pernah mencatat password/token di log.
- Nomor transaksi unik, contoh `SMP-2026-000101`.

## 8. Standar REST API

- Prefix `/api/v1`. JSON; upload memakai `multipart/form-data`. Auth: Sanctum bearer.
- Respons sukses: `{"success": true, "message": "...", "data": {...}, "meta": null}`
- Respons error: `{"success": false, "message": "...", "errors": {"field": ["pesan"]}}`
- Status HTTP: 401 belum login, 403 tidak berwenang, 404 tidak ditemukan, **422 validasi gagal**.
- Daftar data wajib **pagination** (`meta`) dan filter/sort yang diizinkan.
- Nominal dikirim sebagai **string desimal** (`"100000.00"`).
- Jangan mengirim password, token, atau data sensitif dalam respons. Pesan login gagal harus aman (tidak membedakan email salah atau password salah).
- Email dinormalisasi huruf kecil dan unik. Akun nonaktif/blocked tidak bisa memakai API. Logout mencabut token.
- Bukti pembayaran disimpan di storage **privat** dan diunduh lewat endpoint terautentikasi. Batasi MIME (JPEG/PNG/PDF), ukuran, dan nama file acak.
- Daftar endpoint lengkap ada di SRS bagian 10. Endpoint pelengkap yang disetujui: CRUD jenis simpanan, kebijakan pinjaman, kategori produk; reversal; upload/unduh bukti; ubah password.

## 9. Aturan Perhitungan Penting

**Bunga flat:** `total_bunga = pokok × bunga_bulanan% × tenor`; `total_kewajiban = pokok + total_bunga + biaya_admin`; `angsuran = total_kewajiban / tenor`. Pembulatan ke rupiah; **angsuran terakhir menyerap sisa pembulatan** agar total tepat sama dengan `total_kewajiban`. Wajib punya unit test.

**Jatuh tempo:** tambah bulan dengan `addMonthsNoOverflow` (jika tanggal tidak ada, pakai hari terakhir bulan).

**Checkout (satu DB transaction):** pastikan anggota ACTIVE, semua produk ACTIVE, ambil harga dari database (bukan dari request), jumlah positif, `lockForUpdate` pada produk, stok cukup, lalu buat penjualan + detail snapshot + pembayaran + mutasi stok. Gagal satu langkah berarti rollback semua. Stok tidak boleh negatif.

**Verifikasi pembayaran:** hanya pembayaran PENDING; verifikasi dua kali tidak boleh menggandakan; nominal harus sama dengan sisa tagihan; simpan verifikator dan waktu; update angsuran, kas, dan notifikasi dalam satu transaction. Pinjaman PAID_OFF hanya jika sisa kewajiban 0. Jadwal angsuran dibuat **sekali** saat pencairan dicatat.

