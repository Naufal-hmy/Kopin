# KOPIN — Koperasi Digital Simpan Pinjam & Konsumen

Aplikasi simulasi koperasi digital gabungan **simpan pinjam** dan **toko konsumen** dengan satu aplikasi Flutter untuk tiga peran (**Admin**, **Petugas**, **Anggota**) dan backend REST API Laravel.

> Seluruh data bersifat fiktif untuk keperluan tugas besar mata kuliah Pemrograman Mobile Lanjutan.

## Struktur Repositori

```text
kopin/
├── AGENTS.md           # Aturan arsitektur & keputusan bisnis proyek
├── docs/               # SRS dan spesifikasi backend & Flutter
├── kopin_api/          # Backend REST API (Laravel + Sanctum + DomPDF)
└── kopin_mobile/       # Aplikasi Mobile & Web (Flutter + Provider + GoRouter + Dio)
```

## Prasyarat

- **PHP 8.2+** & **Composer**
- **MySQL 8.0+ / MariaDB 10.4+** (disarankan melalui **Laragon**)
- **Flutter SDK (stable)** & **Dart**

---

## 1. Menjalankan Database

1. Buka **Laragon** lalu klik **Start All** (pastikan layanan **MySQL / MariaDB** berjalan di port `3306`).
2. Buat database `db_kopin` (dan `db_kopin_test` jika ingin menjalankan `php artisan test`):

```sql
CREATE DATABASE IF NOT EXISTS db_kopin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS db_kopin_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

> Catatan: Layanan MySQL harus tetap menyala selama backend Laravel dijalankan.

---

## 2. Menjalankan Backend (`kopin_api`)

Buka terminal pertama dan masuk ke folder `kopin_api`:

```powershell
cd kopin_api
composer install
Copy-Item .env.example .env
```

Sesuaikan konfigurasi database dan URL di `kopin_api/.env`:

```env
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_kopin
DB_USERNAME=root
DB_PASSWORD=
```

Lanjutkan dengan generate key, membuat symlink storage (untuk foto produk), migrasi + seeder, dan menjalankan server API:

```powershell
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Backend API aktif di `http://127.0.0.1:8000/api/v1`.

---

## 3. Menjalankan Aplikasi Flutter (`kopin_mobile`)

Buka terminal kedua dan masuk ke folder `kopin_mobile`:

```powershell
cd kopin_mobile
flutter pub get
```

`AppConfig.baseUrl` sudah otomatis menyesuaikan target platform:
- **Web (`127.0.0.1`)** -> `http://127.0.0.1:8000/api/v1`
- **Android Emulator** -> `http://10.0.2.2:8000/api/v1`

### Opsi A — Menjalankan di Emulator / Perangkat Android
Pastikan emulator Android sudah menyala, lalu jalankan:

```powershell
flutter run
```

### Opsi B — Menjalankan di Browser (Chrome / Web)
Langsung via Flutter:

```powershell
flutter run -d chrome
```

Atau menggunakan hasil build web statis (lebih ringan untuk RAM/virtual memory rendah):

```powershell
flutter build web --no-wasm-dry-run
php -S 127.0.0.1:8080 -t build/web
```

Lalu buka `http://127.0.0.1:8080` di browser.

> Jika memakai perangkat fisik atau IP berbeda, Anda tetap bisa menimpa URL API dengan flag `--dart-define=API_BASE_URL=http://<IP_ANDA>:8000/api/v1`.

---

## 4. Akun Demo Lokal

Semua akun demo memakai password: **`Password123!`**

| Role | Email | Status |
|---|---|---|
| Admin | `admin@kopin.test` | `ACTIVE` |
| Petugas | `petugas@kopin.test` | `ACTIVE` |
| Anggota | `anggota@kopin.test` | `ACTIVE` |

Tersedia juga `anggota2@kopin.test` s.d. `anggota10@kopin.test` (`anggota8` & `anggota9` berstatus `PENDING`, `anggota10` berstatus `INACTIVE`).

---

## 5. Pengujian

- **Backend (Laravel)**:
  ```powershell
  cd kopin_api
  php artisan test
  ```
- **Frontend (Flutter)**:
  ```powershell
  cd kopin_mobile
  flutter analyze
  flutter test
  ```
  *(Jika Windows mengalami error loopback WebSocket pada `flutter test`, jalankan `$env:NO_PROXY="127.0.0.1,localhost"; flutter test`.)*
