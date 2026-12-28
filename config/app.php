<?php
/**
 * Konfigurasi Global & Helper Aplikasi
 * SiStok UMKM
 */

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Nama aplikasi
define('APP_NAME', 'SiStok UMKM');
define('APP_TAGLINE', 'Sistem Informasi Pengelolaan Stok Barang');
define('APP_AUTHOR', 'Aditya D. Nugraha');

// Base URL otomatis mendeteksi path folder di localhost (XAMPP / Laragon) maupun Hosting (HTTP/HTTPS Proxy)
$is_https = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
    (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
    (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
);
$protocol = $is_https ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script_path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$project_root = preg_replace('/(\/(auth|dashboard|modules|config|includes).*)/', '', $script_path);
define('BASE_URL', rtrim($protocol . $host . $project_root, '/'));

// Helper: Format Rupiah
function formatRupiah($nominal) {
    return 'Rp ' . number_format((float)$nominal, 0, ',', '.');
}

// Helper: Format Tanggal Indonesia
function formatTanggal($date_str) {
    if (empty($date_str)) return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $ts = strtotime($date_str);
    if (!$ts) return htmlspecialchars($date_str);
    $tgl = date('d', $ts);
    $bln = $bulan[(int)date('m', $ts)];
    $thn = date('Y', $ts);
    return "{$tgl} {$bln} {$thn}";
}

// Helper: Sanitasi Input
function sanitize($data) {
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

// Helper: Flash Message (Notifikasi Sesi)
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'error', 'warning'
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
