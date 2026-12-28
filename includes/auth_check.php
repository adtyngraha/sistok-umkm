<?php
/**
 * RBAC (Role-Based Access Control) & Session Middleware
 */

require_once __DIR__ . '/../config/app.php';

// Cek apakah user sudah login
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/auth/login.php?error=silakan_login');
        exit;
    }
}

// Cek apakah user memiliki salah satu role yang diizinkan
function require_role($allowed_roles = []) {
    require_login();
    
    $user_role = $_SESSION['role_name'] ?? '';
    
    if (!in_array($user_role, $allowed_roles)) {
        // Tampilkan halaman Akses Ditolak (403 Forbidden)
        http_response_code(403);
        include __DIR__ . '/../includes/header.php';
        ?>
        <div class="flex items-center justify-center min-h-[60vh]">
            <div class="max-w-md w-full bg-white p-8 rounded-xl shadow-lg border border-red-200 text-center">
                <div class="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl font-bold">
                    ✕
                </div>
                <h2 class="text-2xl font-bold text-gray-800 mb-2">Akses Ditolak (403)</h2>
                <p class="text-gray-600 text-sm mb-6">
                    Akun Anda dengan role <strong><?= htmlspecialchars($_SESSION['role_display'] ?? $user_role); ?></strong> tidak memiliki izin mengakses modul ini.
                </p>
                <a href="<?= BASE_URL; ?>/dashboard/index.php" class="inline-block px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors">
                    Kembali ke Dashboard
                </a>
            </div>
        </div>
        <?php
        include __DIR__ . '/../includes/footer.php';
        exit;
    }
}

// Helper cek role boolean untuk pengaturan tampilan navigasi
function has_role($role_name) {
    return isset($_SESSION['role_name']) && $_SESSION['role_name'] === $role_name;
}

function has_any_role($roles = []) {
    return isset($_SESSION['role_name']) && in_array($_SESSION['role_name'], $roles);
}
