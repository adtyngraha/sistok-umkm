# SiStok UMKM

Sistem informasi pengelolaan stok dan kasir sederhana untuk UMKM, dibangun
dengan PHP native dan MySQL/MariaDB. Aplikasi ini awalnya dibuat sebagai
project Pemrograman Web, lalu disiapkan sebagai contoh sistem stok yang bisa
dijalankan di Laragon/XAMPP maupun shared hosting.

**Demo:** https://projectraha.kodein.tech

> Demo memakai data contoh. Akun demo di bawah hanya untuk pengujian lokal/demo
> dan wajib diganti sebelum aplikasi dipakai untuk data usaha sungguhan.

## Fitur

- Login dengan `password_hash()` / `password_verify()` dan pembatasan akses
  berbasis role (RBAC).
- Dashboard ringkasan stok dan transaksi.
- Master data kategori, supplier, dan produk, termasuk pencarian, filter
  kategori, status stok aman/kritis/habis, dan saran SKU otomatis.
- Barang masuk multi-item dari supplier; stok produk bertambah otomatis,
  lengkap dengan detail dan cetak bukti penerimaan.
- Barang keluar/kasir multi-item dengan proteksi stok minus, cetak nota,
  dan menu cek ketersediaan stok.
- Laporan ringkasan periode, penjualan, barang masuk, serta posisi stok dan
  valuasi aset; bisa dicetak dan diekspor ke CSV.
- Manajemen user dan role oleh Admin.
- Tampilan responsif untuk desktop dan HP.

## Role Pengguna

| Role | Akses utama |
| --- | --- |
| Admin / Owner | Semua modul, master data, transaksi, laporan, dan manajemen user |
| Gudang | Kategori, supplier, produk, dan barang masuk |
| Kasir | Barang keluar/penjualan dan cek ketersediaan stok |

## Teknologi

- PHP 8 native dengan PDO prepared statement
- MySQL / MariaDB
- Tailwind CSS dan Font Awesome
- Apache (Laragon/XAMPP/shared hosting), `.htaccess` untuk memblokir akses
  langsung ke file SQL dan directory listing

## Cara Menjalankan di Lokal

1. Jalankan Apache dan MySQL dari Laragon atau XAMPP.
2. Salin folder project ke `www` (Laragon) atau `htdocs` (XAMPP), misalnya
   sebagai `sistok-umkm`.
3. Import `database/database.sql` melalui phpMyAdmin. File ini membuat
   database `sistok_umkm`, tabel, role, dan akun demo.
4. Opsional: import `database/seed_demo.sql` setelahnya untuk mengisi
   kategori, supplier, produk, dan transaksi contoh.
5. Buka `http://localhost/sistok-umkm` di browser.

Konfigurasi lokal bawaan ada di `config/database.php`
(`localhost`, user `root`, password kosong, database `sistok_umkm`).
Untuk server/hosting, gunakan environment variable `DB_HOST`, `DB_USER`,
`DB_PASS`, `DB_NAME`, `DB_PORT`, atau salin
`config/database.hosting.example.php` menjadi
`config/database.hosting.php` lalu isi kredensial hosting di file tersebut.
File `database.hosting.php` sudah masuk `.gitignore` dan tidak boleh
di-commit.

Untuk shared hosting yang database-nya sudah dibuat dari panel, gunakan
`database/database_hosting.sql`.

## Akun Demo

Akun berikut dibuat oleh `database/database.sql` untuk demo lokal:

| Role | Username | Password |
| --- | --- | --- |
| Admin | `admin` | `admin123` |
| Gudang | `gudang` | `gudang123` |
| Kasir | `kasir` | `kasir123` |

Ganti semua password demo sebelum aplikasi digunakan di server publik atau
untuk data usaha asli.

## Struktur Folder

```text
auth/        Login dan logout
config/      Konfigurasi aplikasi dan database
dashboard/   Halaman dashboard
database/    Skema SQL dan seed data demo
includes/    Header, sidebar, footer, dan pengecekan login/role
modules/     Kategori, produk, supplier, stok masuk/keluar, laporan, user
```

Dokumentasi fitur yang lebih rinci ada di `DOKUMENTASI_FINAL.md`.

## Catatan Keamanan

- Jangan commit file `.env`, `config/database.hosting.php`, dump database
  berisi data asli, atau kredensial hosting.
- Data pada `seed_demo.sql` adalah data contoh/dummy.
- Sebelum dipakai produksi, ganti akun demo, batasi akses folder `database/`,
  dan gunakan HTTPS.
