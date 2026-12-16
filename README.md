# Sistem Informasi Klinik Sehat Bersama (Laravel)
1. `composer create-project laravel/laravel klinik` lalu `cd klinik`
2. Salin isi folder ini ke dalam proyek (timpa `routes/web.php` dan `database/seeders/DatabaseSeeder.php`)
3. Atur DB di `.env` (mis. DB_CONNECTION=mysql, DB_DATABASE=klinik) — atau pakai sqlite bawaan
4. `php artisan migrate:fresh --seed`
5. `php artisan serve` → http://127.0.0.1:8000

Akun (password: `password`): admin@klinik.test · dokter1@klinik.test · dokter2@klinik.test · kasir@klinik.test
Ganti password: menu "Ganti Password" di navbar.
Fitur tahap UTS: pendaftaran, kehadiran+pemindahan, pemeriksaan+resep, tagihan+klaim asuransi.
Pasien contoh dengan 2 asuransi: NIK 3571000000000001
