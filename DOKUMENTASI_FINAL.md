# Dokumentasi SiStok UMKM
**Sistem Informasi Pengelolaan Stok Barang pada UMKM (SiStok UMKM)**

* **Pengembang:** Aditya D. Nugraha
* **Kelas:** 
* **Tech Stack:** PHP 8 Native (PDO Prepared Statements) + MySQL/MariaDB + Tailwind CSS + Font Awesome

---

## Ringkasan Fitur Lengkap (Semua Tahap Selesai)

1. **Tahap 1 — Fondasi, Database Relasional & RBAC Multi-Role:**
   - 9 tabel relasional dengan *Foreign Key Constraints* (`roles`, `users`, `categories`, `suppliers`, `products`, `stock_in`, `stock_in_details`, `stock_out`, `stock_out_details`).
   - Autentikasi `password_hash()` & `password_verify()`.
   - 3 Role aktif: **Super Admin / Owner (`admin`)**, **Staff Gudang (`gudang`)**, **Kasir / Penjualan (`kasir`)**.
   - Proteksi rute berbasis role (`require_login()`, `require_role()`) dengan halaman `403 Forbidden`.

2. **Tahap 2 — CRUD Master Data:**
   - **Kategori Barang** (`modules/categories/`): CRUD + pencarian + proteksi hapus jika masih dipakai barang.
   - **Data Supplier** (`modules/suppliers/`): CRUD + pencarian + proteksi hapus jika ada riwayat inbound.
   - **Data Barang** (`modules/products/`): CRUD + auto saran SKU (`PRD-xxx`) + filter kategori & status stok (Aman, Kritis, Habis) + proteksi hapus jika ada riwayat transaksi.

3. **Tahap 3 — Transaksi Stok Masuk & Keluar:**
   - **Barang Masuk / Inbound** (`modules/stock_in/`): Multi-item faktur, otomatis menambah `products.stock`, opsi perbarui harga beli master, detail & cetak bukti penerimaan, serta pembatalan aman (khusus Admin).
   - **Barang Keluar / Kasir** (`modules/stock_out/`): Multi-item nota penjualan, **proteksi stok minus** di client & server (`SELECT ... FOR UPDATE` dalam database transaction), cetak struk/nota (`@media print`), serta menu **Cek Ketersediaan Stok** khusus Kasir.

4. **Tahap 4 — Manajemen User RBAC & Laporan Keuangan:**
   - **Kelola User & Role** (`modules/users/`): CRUD akun pengguna, aktif/nonaktifkan akun, ganti password opsional, proteksi diri sendiri, serta matriks hak akses RBAC.
   - **Laporan Stok & Keuangan** (`modules/reports/`): Filter rentang tanggal, 4 jenis laporan (Ringkasan Periode, Penjualan, Barang Masuk, Posisi Stok & Valuasi Aset), **Cetak Laporan Resmi**, dan **Export CSV / Excel**.

5. **Tahap 5 — Dukungan Hosting & Responsif:**
   - Support penuh tampilan mobile/HP (hamburger drawer menu pada sidebar).
   - Deteksi `BASE_URL` otomatis termasuk di balik HTTPS reverse proxy/Cloudflare.
   - Timezone `Asia/Jakarta` (WIB).
   - Keamanan `.htaccess` (blokir akses file `.sql`/`.md` dan directory listing).
   - File SQL khusus shared hosting (`database/database_hosting.sql`).
