# Cara memasang file ini

Salin folder `kopin_api/` dari zip ini ke folder proyek Anda (gabungkan/timpa):

- `kopin_api/database/migrations/*.php`  (7 file migrasi KOPIN)
- `kopin_api/database/seeders/DatabaseSeeder.php`
- `kopin_api/app/Models/User.php`  (menimpa User bawaan Laravel)

Lalu:
1. Hapus migrasi bawaan `database/migrations/0001_01_01_000000_create_users_table.php`.
2. `.env`: DB_CONNECTION=mysql, DB_DATABASE=db_kopin, SESSION_DRIVER=file, APP_TIMEZONE=UTC
3. Buat database `db_kopin` (utf8mb4_unicode_ci).
4. `php artisan migrate:fresh --seed`
