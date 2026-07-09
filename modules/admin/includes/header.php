<?php
// admin/includes/header.php - Admin Common Header Layout
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../includes/functions.php';

// Require admin access
require_admin($pdo);

$admin_user = get_logged_in_user($pdo);

// Determine active page using REQUEST_URI
$current_uri = $_SERVER['REQUEST_URI'];
function is_active_link($path) {
    global $current_uri;
    return (strpos($current_uri, $path) !== false);
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Wallet Admin Panel</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Hind Siliguri', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        primary: '#3b82f6',
                        darkBg: '#090d16',
                        cardBg: 'rgba(17, 24, 39, 0.7)',
                        glassBorder: 'rgba(255, 255, 255, 0.08)',
                    }
                }
            }
        }
    </script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            background: radial-gradient(circle at top right, #1e1b4b, #090d16 60%);
            color: #f1f5f9;
        }
        .glass-panel {
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .glass-card {
            background: rgba(30, 41, 59, 0.45);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col lg:flex-row antialiased">
    <!-- Mobile Header -->
    <header class="lg:hidden flex items-center justify-between px-6 py-4 glass-panel border-b border-white/5 sticky top-0 z-50">
        <div class="flex items-center gap-3">
            <div class="h-9 w-9 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center shadow-lg shadow-blue-500/20 text-white">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </div>
            <span class="font-extrabold text-lg tracking-wide bg-clip-text text-transparent bg-gradient-to-r from-blue-400 to-indigo-400">E-Wallet Admin</span>
        </div>
        <button id="mobile-menu-btn" class="text-white hover:text-blue-400 transition-colors focus:outline-none">
            <i data-lucide="menu" class="h-6 w-6"></i>
        </button>
    </header>

    <!-- Sidebar Navigation -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-72 glass-panel border-r border-white/5 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-300 lg:static lg:h-screen lg:shrink-0">
        <div class="px-6 py-8">
            <!-- Brand Logo -->
            <div class="hidden lg:flex items-center gap-3 mb-8">
                <div class="h-10 w-10 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center shadow-xl shadow-blue-500/20 text-white">
                    <i data-lucide="wallet" class="h-6 w-6"></i>
                </div>
                <div>
                    <h1 class="font-extrabold text-xl tracking-wide bg-clip-text text-transparent bg-gradient-to-r from-blue-400 to-indigo-400">E-Wallet</h1>
                    <span class="text-[10px] font-bold text-blue-400 uppercase tracking-widest">Admin Control</span>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="space-y-1.5">
                <a href="/admin" class="flex items-center gap-3.5 px-4 py-3 rounded-2xl transition-all duration-300 <?php echo ($current_uri === '/admin' || $current_uri === '/admin/') ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-500/20 font-semibold' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <i data-lucide="layout-dashboard" class="h-5 w-5"></i>
                    <span>ড্যাশবোর্ড</span>
                </a>
                <a href="/admin/users" class="flex items-center gap-3.5 px-4 py-3 rounded-2xl transition-all duration-300 <?php echo is_active_link('/admin/users') ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-500/20 font-semibold' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <i data-lucide="users" class="h-5 w-5"></i>
                    <span>গ্রাহক তালিকা</span>
                </a>
                <a href="/admin/kyc" class="flex items-center gap-3.5 px-4 py-3 rounded-2xl transition-all duration-300 <?php echo is_active_link('/admin/kyc') ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-500/20 font-semibold' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <i data-lucide="shield-check" class="h-5 w-5"></i>
                    <span>KYC যাচাইকরণ</span>
                </a>
                <a href="/admin/deposits" class="flex items-center gap-3.5 px-4 py-3 rounded-2xl transition-all duration-300 <?php echo is_active_link('/admin/deposits') ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-500/20 font-semibold' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <i data-lucide="arrow-down-to-line" class="h-5 w-5"></i>
                    <span>ডিপোজিট রিকোয়েস্ট</span>
                </a>
                <a href="/admin/withdrawals" class="flex items-center gap-3.5 px-4 py-3 rounded-2xl transition-all duration-300 <?php echo is_active_link('/admin/withdrawals') ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-500/20 font-semibold' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <i data-lucide="arrow-up-from-line" class="h-5 w-5"></i>
                    <span>উইথড্র রিকোয়েস্ট</span>
                </a>
                <a href="/admin/transactions" class="flex items-center gap-3.5 px-4 py-3 rounded-2xl transition-all duration-300 <?php echo is_active_link('/admin/transactions') ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-500/20 font-semibold' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <i data-lucide="receipt" class="h-5 w-5"></i>
                    <span>লেনদেনের ইতিহাস</span>
                </a>
                <a href="/admin/gateways" class="flex items-center gap-3.5 px-4 py-3 rounded-2xl transition-all duration-300 <?php echo is_active_link('/admin/gateways') ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-500/20 font-semibold' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <i data-lucide="settings-2" class="h-5 w-5"></i>
                    <span>পেমেন্ট গেটওয়ে</span>
                </a>
                <a href="/admin/support" class="flex items-center gap-3.5 px-4 py-3 rounded-2xl transition-all duration-300 <?php echo is_active_link('/admin/support') ? 'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-500/20 font-semibold' : 'text-slate-400 hover:text-white hover:bg-white/5' ?>">
                    <i data-lucide="message-square" class="h-5 w-5"></i>
                    <span>সাপোর্ট টিকিট</span>
                </a>
            </nav>
        </div>

        <!-- Sidebar Footer / Profile -->
        <div class="p-6 border-t border-white/5">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="h-10 w-10 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center font-bold text-white shadow-glow">
                        <?php echo strtoupper(substr($admin_user['username'], 0, 2)); ?>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate"><?php echo esc($admin_user['full_name']); ?></p>
                        <p class="text-[10px] text-blue-400 uppercase font-bold tracking-wider">অ্যাডমিনিস্ট্রেটর</p>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <a href="/dashboard" class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-white/5 hover:bg-white/10 hover:text-white text-slate-300 transition-colors">
                    <i data-lucide="user" class="h-3.5 w-3.5"></i>
                    <span>ইউজার প্যানেল</span>
                </a>
                <a href="/logout" class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 transition-colors">
                    <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
                    <span>লগআউট</span>
                </a>
            </div>
        </div>
    </aside>

    <!-- Overlay for mobile sidebar -->
    <div id="sidebar-overlay" class="fixed inset-0 z-30 bg-black/60 backdrop-blur-sm hidden transition-opacity lg:hidden"></div>

    <!-- Main Content Container -->
    <main class="flex-1 flex flex-col h-screen overflow-y-auto px-6 py-8 lg:px-10 lg:py-10">
