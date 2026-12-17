# Larisma Laundry

Aplikasi internal laundry untuk Pegawai Depan, Pegawai Belakang, dan Owner. Login, pesanan, operasional, serta stok memakai Laravel dan database MySQL/MariaDB. Aplikasi ini tidak menyediakan akun atau data demo untuk login.

## Prasyarat

- PHP 8.3 atau lebih baru dengan ekstensi Laravel yang dibutuhkan.
- Composer.
- MySQL atau MariaDB aktif, misalnya melalui XAMPP.
- Git jika mengambil source dari repository.

## Menyiapkan source dan konfigurasi

Jalankan dari folder aplikasi:

```powershell
composer install
Copy-Item .env.example .env
```

Atur file `.env` dengan editor. Contoh konfigurasi database lokal:

```dotenv
APP_NAME="Larisma Laundry"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=larisma_laundry
DB_USERNAME=root
DB_PASSWORD=
```

Sesuaikan nama database, username, dan password dengan MySQL di komputermu. Jangan membagikan atau memasukkan file `.env` ke Git.

Lalu buat kunci aplikasi dan bersihkan konfigurasi yang tersimpan:

```powershell
php artisan key:generate
php artisan config:clear
```

## Menyiapkan database

1. Nyalakan MySQL/MariaDB.
2. Buat database `larisma_laundry` melalui phpMyAdmin atau MySQL.
3. Impor **dump SQL lengkap dan terbaru dari tim**, yang mencakup tabel bisnis, tabel `migrations`, dan tabel `sessions`. Jangan memakai ekspor satu tabel sebagai pengganti dump database lengkap.
4. Pastikan `.env` menunjuk ke database yang sama, lalu periksa status migration:

   ```powershell
   php artisan migrate:status
   ```

5. Jika dump tim memang disiapkan untuk migration proyek ini dan masih ada migration berstatus `Pending`, jalankan:

   ```powershell
   php artisan migrate
   ```

   Jangan jalankan `php artisan migrate:fresh` pada database yang berisi data. Migration fresh dari database kosong belum menjadi alur setup yang disepakati; struktur migration masih perlu dicocokkan dengan ERD/PDM final.

Seeder layanan tersedia jika tim memang perlu menyamakan katalog layanan dengan daftar di source:

```powershell
php artisan db:seed --class=KategoriPesananSeeder
```

Seeder tersebut memperbarui layanan dengan ID yang sama. `DatabaseSeeder` saat ini masih membuat user contoh Laravel, bukan akun Owner/pegawai Larisma. Karena itu, **jangan jalankan `php artisan db:seed` umum pada database bersama**.

## Akun dan cara masuk

- Tidak ada username atau kata sandi demo.
- Akun Owner harus sudah disiapkan pada database oleh pengelola aplikasi dengan kata sandi Bcrypt.
- Pegawai dapat membuat akun dari halaman login memakai kode undangan aktif dari Owner. Kata sandi disimpan sebagai hash.
- Setelah login berhasil, pegawai memilih **Bagian Depan** atau **Bagian Belakang** untuk sesi tersebut. Owner langsung masuk ke halaman Owner.

Jika belum ada akun Owner pada dump database, minta pengelola proyek menyiapkan akun Owner melalui cara provisioning yang disepakati. Jangan memakai akun contoh dari prototype lama.

## Menjalankan aplikasi

Pastikan database aktif, kemudian jalankan:

```powershell
php artisan serve
```

Buka [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login). Untuk menghentikan server, tekan `Ctrl+C` pada terminal yang menjalankan `artisan serve`.

Antarmuka utama menggunakan berkas CSS/JavaScript di `public/`; menjalankan Vite bukan syarat untuk membuka aplikasi saat ini.

## Menjalankan tes

```powershell
php artisan test
```

Konfigurasi PHPUnit memakai SQLite sementara di memori. Tes ini tidak menguji koneksi MySQL bersama dan tidak mengubah database MySQL milikmu.

## Masalah umum

- **Koneksi database ditolak atau tabel tidak ditemukan:** periksa MySQL aktif dan nilai `DB_*` di `.env`, kemudian jalankan `php artisan config:clear`.
- **Migration melaporkan tabel sudah ada:** database kemungkinan sudah berisi tabel dari dump. Periksa `php artisan migrate:status`; jangan menghapus tabel atau menjalankan `migrate:fresh` untuk mengatasi pesan ini.
- **Foreign key gagal dibuat:** pastikan dump yang diimpor cocok dengan skema proyek dan ERD/PDM yang digunakan tim. Jangan mengubah tipe kolom atau menghapus foreign key secara manual tanpa menyepakati skemanya.
- **Login selalu gagal:** pastikan akun ada, `status_aktif` bernilai aktif, dan kolom `password_hash` berisi hash Bcrypt, bukan kata sandi polos.
- **Sesi tidak tersimpan:** periksa tabel `sessions` dan pastikan `SESSION_DRIVER=database` di `.env`.

## Catatan konfigurasi saat ini

- Driver session bawaan proyek adalah `database` dengan masa berlaku 120 menit.
- `php artisan migrate:status` harus diperiksa setiap kali memakai dump database baru.
- ERD/PDM final, provisioning awal Owner, dan alur migration dari database kosong perlu diselaraskan oleh tim sebelum setup tanpa dump bersama dianggap siap.
