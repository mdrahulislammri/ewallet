<?php
// admin/includes/header.php - Admin Common Header Layout
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Require admin access
require_admin($pdo);

$admin_user = get_logged_in_user($pdo);

// Determine active page using PHP_SELF basename for subdomain/subdirectory compatibility
$current_page = basename($_SERVER['PHP_SELF']);
function is_active_link($filename) {
    global $current_page;
    return ($current_page === $filename);
}

// Multilingual translations dictionary
$lang = $_COOKIE['lang'] ?? 'en';
$theme = 'light'; // Admin panel always uses light theme

$translations = [
    'bn' => [
        'admin_dashboard' => 'ড্যাশবোর্ড',
        'user_list' => 'গ্রাহক তালিকা',
        'kyc_verification' => 'KYC যাচাইকরণ',
        'deposit_requests' => 'ডিপোজিট রিকোয়েস্ট',
        'withdraw_requests' => 'উইথড্র রিকোয়েস্ট',
        'transaction_history' => 'লেনদেনের ইতিহাস',
        'payment_gateway' => 'পেমেন্ট গেটওয়ে',
        'support_tickets' => 'সাপোর্ট টিকিট',
        'user_panel' => 'ইউজার প্যানেল',
        'logout' => 'লগআউট',
        'administrator' => 'অ্যাডমিনিস্ট্রেটর',
        'admin_control' => 'অ্যাডমিন কন্ট্রোল',
        'switch_lang_text' => 'English এ পরিবর্তন করুন'
    ],
    'en' => [
        'admin_dashboard' => 'Dashboard',
        'user_list' => 'User List',
        'kyc_verification' => 'KYC Verification',
        'deposit_requests' => 'Deposit Requests',
        'withdraw_requests' => 'Withdrawal Requests',
        'transaction_history' => 'Transaction History',
        'payment_gateway' => 'Payment Gateways',
        'support_tickets' => 'Support Tickets',
        'user_panel' => 'User Panel',
        'logout' => 'Logout',
        'administrator' => 'Administrator',
        'admin_control' => 'Admin Control',
        'switch_lang_text' => 'বাংলায় পরিবর্তন করুন'
    ]
];

if (!function_exists('__')) {
    function __($key) {
        global $translations, $lang;
        return $translations[$lang][$key] ?? $translations['bn'][$key] ?? $key;
    }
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
                        primary: '#8d54ff',
                        adminBg: '#f1f5f9',
                        adminSidebar: '#ffffff',
                        adminCard: '#ffffff',
                        adminBorder: 'rgba(0,0,0,0.08)',
                        success: '#10b981',
                        warning: '#f59e0b',
                        destructive: '#ef4444',
                        muted: '#64748b',
                        border: 'rgba(0,0,0,0.08)',
                        card: '#ffffff',
                        background: '#f1f5f9'
                    }
                }
            }
        }
    </script>
    <!-- Admin Light Theme — overrides all dark Tailwind classes -->
    <link rel="stylesheet" href="assets/css/admin-light.css">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="min-h-screen bg-gradient-soft flex flex-col lg:flex-row antialiased">
    <!-- Mobile Header -->
    <header class="lg:hidden flex items-center justify-between px-6 py-4 bg-card/90 border-b border-white/10 sticky top-0 z-50 shadow-soft">
        <div class="flex items-center gap-3">
            <div class="h-9 w-9 rounded-xl bg-gradient-to-br from-violet-600 to-indigo-700 flex items-center justify-center shadow-lg shadow-violet-500/20 text-white">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </div>
            <span class="font-extrabold text-lg tracking-wide bg-clip-text text-transparent bg-gradient-to-r from-violet-400 to-indigo-400">E-Wallet Admin</span>
        </div>
        <button id="mobile-menu-btn" class="text-white hover:text-violet-400 transition-colors focus:outline-none">
            <i data-lucide="menu" class="h-6 w-6"></i>
        </button>
    </header>

    <!-- Sidebar Navigation -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-72 bg-card border-r border-white/10 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-300 lg:static lg:h-screen lg:shrink-0 shadow-soft">
        <div class="px-6 py-8">
            <!-- Brand Logo -->
            <div class="hidden lg:flex items-center gap-3 mb-8">
                <div class="h-10 w-10 rounded-2xl bg-gradient-to-br from-violet-600 to-indigo-700 flex items-center justify-center shadow-xl shadow-violet-500/20 text-white">
                    <i data-lucide="wallet" class="h-6 w-6"></i>
                </div>
                <div>
                    <h1 class="font-extrabold text-xl tracking-wide bg-clip-text text-transparent bg-gradient-to-r from-violet-400 to-indigo-400">E-Wallet</h1>
                    <span class="text-[10px] font-bold text-violet-400 uppercase tracking-widest"><?php echo __('admin_control'); ?></span>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="space-y-1.5">
                <!-- Dashboard -->
                <a href="index.php" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden transition-all duration-300 hover:translate-x-1 <?php echo is_active_link('index.php') ? 'bg-gradient-to-r from-primary/15 via-primary/8 to-transparent text-primary font-semibold shadow-soft active' : 'hover:bg-accent/60' ?>">
                    <span class="relative flex items-center gap-3">
                        <span class="relative h-9 w-9 rounded-xl bg-gradient-to-br <?php echo is_active_link('index.php') ? 'from-violet-500 to-indigo-600' : 'from-slate-500 to-slate-700' ?> flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <i data-lucide="layout-dashboard" class="h-4.5 w-4.5 drop-shadow"></i>
                        </span>
                        <span class="truncate"><?php echo __('admin_dashboard'); ?></span>
                    </span>
                    <i data-lucide="chevron-right" class="relative h-4 w-4 transition-all duration-300 <?php echo is_active_link('index.php') ? 'opacity-100 text-primary translate-x-0' : 'opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100' ?>"></i>
                </a>

                <!-- User List -->
                <a href="users" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden transition-all duration-300 hover:translate-x-1 <?php echo is_active_link('users.php') ? 'bg-gradient-to-r from-primary/15 via-primary/8 to-transparent text-primary font-semibold shadow-soft active' : 'hover:bg-accent/60' ?>">
                    <span class="relative flex items-center gap-3">
                        <span class="relative h-9 w-9 rounded-xl bg-gradient-to-br <?php echo is_active_link('users.php') ? 'from-violet-500 to-indigo-600' : 'from-slate-500 to-slate-700' ?> flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <i data-lucide="users" class="h-4.5 w-4.5 drop-shadow"></i>
                        </span>
                        <span class="truncate"><?php echo __('user_list'); ?></span>
                    </span>
                    <i data-lucide="chevron-right" class="relative h-4 w-4 transition-all duration-300 <?php echo is_active_link('users.php') ? 'opacity-100 text-primary translate-x-0' : 'opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100' ?>"></i>
                </a>

                <!-- KYC Verification -->
                <a href="kyc" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden transition-all duration-300 hover:translate-x-1 <?php echo is_active_link('kyc.php') ? 'bg-gradient-to-r from-primary/15 via-primary/8 to-transparent text-primary font-semibold shadow-soft active' : 'hover:bg-accent/60' ?>">
                    <span class="relative flex items-center gap-3">
                        <span class="relative h-9 w-9 rounded-xl bg-gradient-to-br <?php echo is_active_link('kyc.php') ? 'from-violet-500 to-indigo-600' : 'from-slate-500 to-slate-700' ?> flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <i data-lucide="shield-check" class="h-4.5 w-4.5 drop-shadow"></i>
                        </span>
                        <span class="truncate"><?php echo __('kyc_verification'); ?></span>
                    </span>
                    <i data-lucide="chevron-right" class="relative h-4 w-4 transition-all duration-300 <?php echo is_active_link('kyc.php') ? 'opacity-100 text-primary translate-x-0' : 'opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100' ?>"></i>
                </a>

                <!-- Deposit Requests -->
                <a href="deposits" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden transition-all duration-300 hover:translate-x-1 <?php echo is_active_link('deposits.php') ? 'bg-gradient-to-r from-primary/15 via-primary/8 to-transparent text-primary font-semibold shadow-soft active' : 'hover:bg-accent/60' ?>">
                    <span class="relative flex items-center gap-3">
                        <span class="relative h-9 w-9 rounded-xl bg-gradient-to-br <?php echo is_active_link('deposits.php') ? 'from-violet-500 to-indigo-600' : 'from-slate-500 to-slate-700' ?> flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <i data-lucide="arrow-down-to-line" class="h-4.5 w-4.5 drop-shadow"></i>
                        </span>
                        <span class="truncate"><?php echo __('deposit_requests'); ?></span>
                    </span>
                    <i data-lucide="chevron-right" class="relative h-4 w-4 transition-all duration-300 <?php echo is_active_link('deposits.php') ? 'opacity-100 text-primary translate-x-0' : 'opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100' ?>"></i>
                </a>

                <!-- Withdrawal Requests -->
                <a href="withdrawals" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden transition-all duration-300 hover:translate-x-1 <?php echo is_active_link('withdrawals.php') ? 'bg-gradient-to-r from-primary/15 via-primary/8 to-transparent text-primary font-semibold shadow-soft active' : 'hover:bg-accent/60' ?>">
                    <span class="relative flex items-center gap-3">
                        <span class="relative h-9 w-9 rounded-xl bg-gradient-to-br <?php echo is_active_link('withdrawals.php') ? 'from-violet-500 to-indigo-600' : 'from-slate-500 to-slate-700' ?> flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <i data-lucide="arrow-up-from-line" class="h-4.5 w-4.5 drop-shadow"></i>
                        </span>
                        <span class="truncate"><?php echo __('withdraw_requests'); ?></span>
                    </span>
                    <i data-lucide="chevron-right" class="relative h-4 w-4 transition-all duration-300 <?php echo is_active_link('withdrawals.php') ? 'opacity-100 text-primary translate-x-0' : 'opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100' ?>"></i>
                </a>

                <!-- Transaction History -->
                <a href="transactions" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden transition-all duration-300 hover:translate-x-1 <?php echo is_active_link('transactions.php') ? 'bg-gradient-to-r from-primary/15 via-primary/8 to-transparent text-primary font-semibold shadow-soft active' : 'hover:bg-accent/60' ?>">
                    <span class="relative flex items-center gap-3">
                        <span class="relative h-9 w-9 rounded-xl bg-gradient-to-br <?php echo is_active_link('transactions.php') ? 'from-violet-500 to-indigo-600' : 'from-slate-500 to-slate-700' ?> flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <i data-lucide="receipt" class="h-4.5 w-4.5 drop-shadow"></i>
                        </span>
                        <span class="truncate"><?php echo __('transaction_history'); ?></span>
                    </span>
                    <i data-lucide="chevron-right" class="relative h-4 w-4 transition-all duration-300 <?php echo is_active_link('transactions.php') ? 'opacity-100 text-primary translate-x-0' : 'opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100' ?>"></i>
                </a>

                <!-- Payment Gateways -->
                <a href="gateways" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden transition-all duration-300 hover:translate-x-1 <?php echo is_active_link('gateways.php') ? 'bg-gradient-to-r from-primary/15 via-primary/8 to-transparent text-primary font-semibold shadow-soft active' : 'hover:bg-accent/60' ?>">
                    <span class="relative flex items-center gap-3">
                        <span class="relative h-9 w-9 rounded-xl bg-gradient-to-br <?php echo is_active_link('gateways.php') ? 'from-violet-500 to-indigo-600' : 'from-slate-500 to-slate-700' ?> flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <i data-lucide="settings-2" class="h-4.5 w-4.5 drop-shadow"></i>
                        </span>
                        <span class="truncate"><?php echo __('payment_gateway'); ?></span>
                    </span>
                    <i data-lucide="chevron-right" class="relative h-4 w-4 transition-all duration-300 <?php echo is_active_link('gateways.php') ? 'opacity-100 text-primary translate-x-0' : 'opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100' ?>"></i>
                </a>

                <!-- Support Tickets -->
                <a href="support" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden transition-all duration-300 hover:translate-x-1 <?php echo is_active_link('support.php') ? 'bg-gradient-to-r from-primary/15 via-primary/8 to-transparent text-primary font-semibold shadow-soft active' : 'hover:bg-accent/60' ?>">
                    <span class="relative flex items-center gap-3">
                        <span class="relative h-9 w-9 rounded-xl bg-gradient-to-br <?php echo is_active_link('support.php') ? 'from-violet-500 to-indigo-600' : 'from-slate-500 to-slate-700' ?> flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <i data-lucide="message-square" class="h-4.5 w-4.5 drop-shadow"></i>
                        </span>
                        <span class="truncate"><?php echo __('support_tickets'); ?></span>
                    </span>
                    <i data-lucide="chevron-right" class="relative h-4 w-4 transition-all duration-300 <?php echo is_active_link('support.php') ? 'opacity-100 text-primary translate-x-0' : 'opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100' ?>"></i>
                </a>

                <!-- Settings -->
                <a href="settings" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden transition-all duration-300 hover:translate-x-1 <?php echo is_active_link('settings.php') ? 'bg-gradient-to-r from-primary/15 via-primary/8 to-transparent text-primary font-semibold shadow-soft active' : 'hover:bg-accent/60' ?>">
                    <span class="relative flex items-center gap-3">
                        <span class="relative h-9 w-9 rounded-xl bg-gradient-to-br <?php echo is_active_link('settings.php') ? 'from-violet-500 to-indigo-600' : 'from-slate-500 to-slate-700' ?> flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
                            <i data-lucide="sliders-horizontal" class="h-4.5 w-4.5 drop-shadow"></i>
                        </span>
                        <span class="truncate">Settings</span>
                    </span>
                    <i data-lucide="chevron-right" class="relative h-4 w-4 transition-all duration-300 <?php echo is_active_link('settings.php') ? 'opacity-100 text-primary translate-x-0' : 'opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100' ?>"></i>
                </a>
            </nav>
        </div>

        <!-- Sidebar Footer / Profile -->
        <div class="p-6 border-t border-white/10">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="h-10 w-10 rounded-full bg-gradient-to-br from-violet-500 to-indigo-600 flex items-center justify-center font-bold text-white shadow-soft">
                        <?php echo strtoupper(substr($admin_user['username'], 0, 2)); ?>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate"><?php echo esc($admin_user['full_name']); ?></p>
                        <p class="text-[10px] text-violet-400 uppercase font-bold tracking-wider"><?php echo __('administrator'); ?></p>
                    </div>
                </div>
            </div>
            <div class="mb-4">
                <button type="button" onclick="toggleAdminLanguage()" class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold bg-white/5 hover:bg-white/10 hover:text-white border border-white/5 text-slate-300 transition-colors w-full justify-center">
                    <i data-lucide="globe" class="h-3.5 w-3.5"></i>
                    <span><?php echo __('switch_lang_text'); ?></span>
                </button>
            </div>
            <?php
            // Build logout URL pointing directly to admin login
            if (isset($_SERVER['HTTP_HOST'])) {
                $host = $_SERVER['HTTP_HOST'];
                if (strpos($host, 'admin.') === 0) {
                    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
                    $main_host = substr($host, 6);
                    $main_domain_url = $protocol . $main_host;
                    $dashboard_url = $main_domain_url . '/dashboard';
                    $logout_url = 'logout'; // relative to admin subdomain
                } else {
                    $base_path = '';
                    if (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) {
                        $base_path = substr($_SERVER['PHP_SELF'], 0, strpos($_SERVER['PHP_SELF'], '/admin/'));
                    }
                    $dashboard_url = $base_path . '/dashboard';
                    $logout_url = $base_path . '/admin/logout';
                }
            }
            ?>
            <div class="grid grid-cols-2 gap-2">
                <a href="<?php echo esc($dashboard_url); ?>" class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-white/5 hover:bg-white/10 hover:text-white border border-white/5 text-slate-300 transition-colors">
                    <i data-lucide="user" class="h-3.5 w-3.5"></i>
                    <span><?php echo __('user_panel'); ?></span>
                </a>
                <a href="<?php echo esc($logout_url); ?>" class="flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/10 text-rose-400 transition-colors">
                    <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
                    <span><?php echo __('logout'); ?></span>
                </a>
            </div>
        </div>
    <script>
function toggleAdminLanguage() {
    const currentLang = document.cookie.split('; ').find(row => row.startsWith('lang='))?.split('=')[1] || 'bn';
    const nextLang = currentLang === 'bn' ? 'en' : 'bn';
    document.cookie = "lang=" + nextLang + ";path=/;max-age=31536000";
    window.location.reload();
}
</script>
</aside>

    <!-- Overlay for mobile sidebar -->
    <div id="sidebar-overlay" class="fixed inset-0 z-30 bg-black/60 backdrop-blur-sm hidden transition-opacity lg:hidden"></div>

    <!-- Main Content Container -->
    <main class="flex-1 flex flex-col h-screen overflow-y-auto px-6 py-8 lg:px-10 lg:py-10">
