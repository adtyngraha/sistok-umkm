<?php
/**
 * Konfigurasi Koneksi Database (PDO)
 * Sistem Informasi Pengelolaan Stok Barang pada UMKM
 * Pengembang: Aditya D. Nugraha
 *
 * PANDUAN HOSTING:
 * Saat upload ke hosting (cPanel / InfinityFree / DomaiNesia / dll),
 * sesuaikan 4 variabel di bawah ini (host, user, pass, name) sesuai akun MySQL hosting Anda,
 * atau buat file config/database.hosting.php agar terpisah dari konfigurasi lokal.
 */

// Nilai default hanya untuk pengembangan lokal. Di server, gunakan
// environment variable atau config/database.hosting.php (tidak di-commit).
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'sistok_umkm';
$db_port = getenv('DB_PORT') ?: '3306';

// Opsional: Override otomatis jika file config/database.hosting.php tersedia di server hosting
if (file_exists(__DIR__ . '/database.hosting.php')) {
    require __DIR__ . '/database.hosting.php';
}

try {
    $dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    $is_local = in_array($_SERVER['SERVER_NAME'] ?? 'localhost', ['localhost', '127.0.0.1'], true);
    $detail = $is_local
        ? "<p style='font-size: 13px; color: #dc2626; background: #fee2e2; padding: 10px; border-radius: 4px;'><strong>Detail Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>"
        : "<p style='font-size: 13px; color: #dc2626; background: #fee2e2; padding: 10px; border-radius: 4px;'>Periksa kembali konfigurasi host, username, password, dan nama database di <code>config/database.php</code>.</p>";

    die("
    <div style='font-family: Arial, sans-serif; max-width: 650px; margin: 50px auto; padding: 25px; border: 1px solid #f87171; background-color: #fef2f2; border-radius: 8px;'>
        <h3 style='color: #991b1b; margin-top: 0;'>&#9888;&#65039; Koneksi Database Gagal!</h3>
        <p style='color: #4b5563;'>Pastikan layanan MySQL sudah berjalan dan database <code>" . htmlspecialchars($db_name) . "</code> sudah dibuat &amp; di-import.</p>
        {$detail}
        <hr style='border: 0; border-top: 1px solid #fecaca; margin: 15px 0;'>
        <p style='font-size: 13px; color: #6b7280;'>File SQL tersedia di: <code>database/database.sql</code> (lokal) atau <code>database/database_hosting.sql</code> (hosting).</p>
    </div>
    ");
}
