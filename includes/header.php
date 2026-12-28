<?php
require_once __DIR__ . '/../config/app.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title ?? 'Dashboard'); ?> - <?= APP_NAME; ?></title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#1e40af',
                        secondary: '#3b82f6',
                        accent: '#10b981',
                    }
                }
            }
        }
    </script>
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }
        @media print {
            body { background: #ffffff !important; }
            .print\:hidden { display: none !important; }
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 antialiased">
    <div class="min-h-screen flex flex-col">
        <!-- Top Navigation Bar -->
        <header class="bg-white border-b border-gray-200 sticky top-0 z-30 shadow-sm print:hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16 items-center">
                    <div class="flex items-center gap-3">
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <button type="button" onclick="toggleMobileSidebar()" class="md:hidden p-2 rounded-lg text-gray-600 hover:bg-gray-100 focus:outline-none" aria-label="Buka Menu">
                            <i class="fa-solid fa-bars text-lg"></i>
                        </button>
                        <?php endif; ?>
                        <a href="<?= BASE_URL; ?>/dashboard/index.php" class="flex items-center gap-3">
                            <div class="bg-blue-600 text-white p-2 rounded-lg">
                                <i class="fa-solid fa-boxes-stacked text-xl"></i>
                            </div>
                            <div>
                                <span class="font-bold text-lg text-gray-900 tracking-tight"><?= APP_NAME; ?></span>
                                <span class="text-xs block text-gray-500 font-medium hidden sm:block"><?= APP_TAGLINE; ?></span>
                            </div>
                        </a>
                    </div>

                    <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="flex items-center gap-4">
                        <div class="text-right hidden sm:block">
                            <div class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($_SESSION['name']); ?></div>
                            <div class="text-xs text-blue-600 font-medium">Role: <?= htmlspecialchars($_SESSION['role_display']); ?></div>
                        </div>
                        <a href="<?= BASE_URL; ?>/auth/logout.php" onclick="return confirm('Apakah Anda yakin ingin logout?');" class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 rounded-md border border-red-200 transition">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <!-- Main Body Wrapper -->
        <div class="flex-1 flex max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 gap-6 print:block print:p-0 print:max-w-none">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php include __DIR__ . '/sidebar.php'; ?>
            <?php endif; ?>
            
            <main class="flex-1 min-w-0">
                <?php 
                $flash = get_flash(); 
                if ($flash): 
                ?>
                <div class="mb-5 p-4 rounded-xl flex items-center justify-between gap-3 text-sm shadow-sm transition-all print:hidden <?= $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($flash['type'] === 'warning' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-red-50 text-red-800 border border-red-200'); ?>">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check text-emerald-600' : ($flash['type'] === 'warning' ? 'fa-triangle-exclamation text-amber-600' : 'fa-circle-exclamation text-red-600'); ?> text-base flex-shrink-0"></i>
                        <span class="font-medium"><?= htmlspecialchars($flash['message']); ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-gray-400 hover:text-gray-600 transition p-1">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <?php endif; ?>
