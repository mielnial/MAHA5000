# Larisma Laundry — Sistem Operasional & Kasir

Aplikasi web manajemen operasional **Larisma Laundry** berbasis **Laravel 13** dan **MySQL** untuk tiga peran kerja: **Pegawai Bagian Depan**, **Pegawai Bagian Belakang**, dan **Owner**.

## Fitur Utama per Role

- **Pegawai Bagian Depan (`/depan`)**:
  - Pencatatan pesanan baru (multi-layanan Kiloan & Satuan), data pelanggan (`pemesan`), estimasi **Rencana Selesai** otomatis per paket layanan, dan nota digital siap cetak.
  - Daftar pesanan dengan pencarian (nama, no. HP, nomor nota), filter rentang tanggal, filter status, detail pesanan, pembaruan status pembayaran, serta serah terima (`Sudah Diambil` khusus pesanan `Siap Diambil` & `Lunas`).
- **Pegawai Bagian Belakang (`/belakang`)**:
  - Antrean operasional cucian (`Baru Masuk` → `Diproses` → `Siap Diambil`).
  - Pengelolaan stok barang (`barang_stok`), pencatatan barang masuk (`penerimaan_stok` / `menambah_stok`), dan pemakaian stok (`pengeluaran_stok` / `mengurangi_stok`).
- **Owner (`/owner`)**:
  - Ringkasan transaksi, laporan keuangan, pemantauan stok/pengeluaran, dan manajemen akun pegawai.
- **Fitur Bersama**:
  - Autentikasi login/logout, pemilihan area kerja pegawai, pembaruan profil/kata sandi, serta ekspor & impor backup JSON tervalidasi.

## Prasyarat

- PHP `>= 8.3` (dengan ekstensi `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`)
- Composer `>= 2.x`
- MySQL / MariaDB (misal via Laragon / XAMPP)

## Panduan Setup Lokal

1. **Install dependency PHP:**
   ```bash
   composer install
   ```
2. **Salin konfigurasi environment & generate app key:**
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
3. **Atur koneksi MySQL di `.env`:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=proyek_laundry
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Pastikan database `proyek_laundry` sudah dibuat di MySQL (phpMyAdmin / HeidiSQL).
4. **Jalankan migration dan seeder awal:**
   ```bash
   php artisan migrate:fresh --seed
   ```
   Seeder otomatis mengisi:
   - Akun Owner default (`username`: `owner`, `password`: `larisma123`)
   - 20 kategori layanan Larisma Laundry (`KAT-001` s/d `KAT-020`)
5. **Jalankan server pengembangan:**
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

## Menjalankan Pengujian Otomatis

```bash
php artisan test
```
Untuk menjalankan pengujian khusus bagian depan:
```bash
php artisan test --filter=PesananControllerTest
```
