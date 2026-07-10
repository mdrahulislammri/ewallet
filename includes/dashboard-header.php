<?php
// includes/dashboard-header.php - Header component for dashboard layout
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

require_login();
$user = get_logged_in_user($pdo);

if (!$user) {
    // If session is active but user doesn't exist in DB (e.g. deleted user)
    session_destroy();
    header("Location: /login");
    exit;
}

$flash = get_flash_message();
?>
<?php
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark';
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo $theme === 'dark' ? 'dark' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - eWalletPay24</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#0F172A',
                        accent: '#0D9488',
                        accentHover: '#0F766E',
                        cardBg: '#1E293B',
                        bodyBg: '#0B0F19',
                        textMuted: '#94A3B8',
                    },
                    fontSize: {
                        'xxs': '0.65rem',
                    }
                }
            }
        }
    </script>
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .nav-transition {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #0B0F19;
        }
        ::-webkit-scrollbar-thumb {
            background: #1E293B;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #0D9488;
        }
    </style>
</head>
<body class="bg-[#0B0F19] text-slate-100 font-sans min-h-screen flex">

    <!-- Sidebar (Desktop) -->
    <?php include __DIR__ . '/dashboard-sidebar.php'; ?>

    <!-- Mobile Drawer Sidebar (Hidden by default, toggled via JS) -->
    <div id="dashboard-mobile-drawer" class="fixed inset-0 z-50 flex hidden lg:hidden" role="dialog" aria-modal="true">
        <!-- Backdrop overlay -->
        <div class="fixed inset-0 bg-[#0B0F19]/80 backdrop-blur-sm" id="drawer-overlay"></div>

        <!-- Drawer Content -->
        <div class="relative flex-1 flex flex-col max-w-xs w-full bg-[#0D1321] border-r border-slate-800">
            <!-- Close button -->
            <div class="absolute top-0 right-0 -mr-12 pt-4">
                <button type="button" id="drawer-close-btn" class="ml-1 flex items-center justify-center h-10 w-10 rounded-full focus:outline-none focus:ring-2 focus:ring-inset focus:ring-white">
                    <i data-lucide="x" class="h-6 w-6 text-white"></i>
                </button>
            </div>

            <!-- Logo -->
            <div class="h-20 flex items-center px-6 border-b border-slate-800/60">
                <a href="/" class="flex items-center space-x-2 text-xl font-extrabold bg-gradient-to-r from-teal-400 to-emerald-400 bg-clip-text text-transparent">
                    <i data-lucide="wallet" class="h-6 w-6 text-teal-400"></i>
                    <span>eWalletPay24</span>
                </a>
            </div>

            <!-- Links -->
            <nav class="flex-grow p-4 space-y-1.5 overflow-y-auto">
                <a href="/dashboard" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-300 hover:bg-slate-800/40">
                    <i data-lucide="layout-dashboard" class="h-5 w-5"></i>
                    <span>Dashboard</span>
                </a>
                <a href="/dashboard/add-balance" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-300 hover:bg-slate-800/40">
                    <i data-lucide="plus-circle" class="h-5 w-5"></i>
                    <span>Add Balance</span>
                </a>
                <a href="/dashboard/withdraw" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-300 hover:bg-slate-800/40">
                    <i data-lucide="arrow-down-to-line" class="h-5 w-5"></i>
                    <span>Withdraw</span>
                </a>
                <a href="/dashboard/gateway" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-300 hover:bg-slate-800/40">
                    <i data-lucide="credit-card" class="h-5 w-5"></i>
                    <span>Payment Gateways</span>
                </a>
                <a href="/dashboard/transactions" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-300 hover:bg-slate-800/40">
                    <i data-lucide="history" class="h-5 w-5"></i>
                    <span>Transactions</span>
                </a>
                <a href="/dashboard/vip" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-amber-400 hover:bg-slate-800/40">
                    <i data-lucide="gem" class="h-5 w-5"></i>
                    <span>VIP Upgrade</span>
                </a>
                <a href="/dashboard/insight" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-300 hover:bg-slate-800/40">
                    <i data-lucide="bar-chart-3" class="h-5 w-5"></i>
                    <span>Insights</span>
                </a>
                <a href="/dashboard/account" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-300 hover:bg-slate-800/40">
                    <i data-lucide="user" class="h-5 w-5"></i>
                    <span>My Profile</span>
                </a>
                <a href="/dashboard/user-requests" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-300 hover:bg-slate-800/40">
                    <i data-lucide="help-circle" class="h-5 w-5"></i>
                    <span>Support Requests</span>
                </a>
            </nav>

            <div class="p-4 border-t border-slate-800">
                <a href="/logout" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-red-400 hover:bg-red-500/10">
                    <i data-lucide="log-out" class="h-5 w-5"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content Panel -->
    <div class="flex-grow flex flex-col min-h-screen min-w-0">
        <!-- Top Navbar -->
        <header class="h-20 bg-[#0B0F19] border-b border-slate-800/60 flex items-center px-4 sm:px-6 lg:px-8 justify-between z-10">
            <!-- Mobile Menu Toggle Button -->
            <div class="flex items-center lg:hidden">
                <button type="button" id="drawer-open-btn" class="p-2 rounded-xl text-slate-400 hover:text-teal-400 hover:bg-slate-800/50 nav-transition">
                    <i data-lucide="menu" class="h-6 w-6"></i>
                </button>
                <span class="ml-3 text-lg font-bold text-slate-100">Dashboard</span>
            </div>

            <!-- Page Title (Desktop only) -->
            <div class="hidden lg:block">
                <h1 class="text-xl font-bold text-slate-100">Welcome Back, <?php echo esc($user['username']); ?>!</h1>
            </div>

            <!-- User Quick Stats (VIP status, Balance) -->
            <div class="flex items-center space-x-4 sm:space-x-6">
                <!-- VIP Badge -->
                <div class="flex items-center space-x-1.5 px-3 py-1.5 rounded-full text-xs font-bold border <?php echo $user['vip_status'] !== 'Regular' ? 'bg-amber-500/10 border-amber-500/30 text-amber-400' : 'bg-slate-800 border-slate-700 text-slate-400'; ?>">
                    <i data-lucide="gem" class="h-3.5 w-3.5"></i>
                    <span><?php echo esc($user['vip_status']); ?></span>
                </div>

                <!-- Current Balance Display -->
                <div class="text-right">
                    <p class="text-xxs font-semibold text-slate-400 uppercase tracking-wider">Balance</p>
                    <p class="text-sm sm:text-base font-extrabold text-teal-400"><?php echo format_amount($user['balance']); ?></p>
                </div>

                <!-- Vertical Separator -->
                <div class="h-8 w-px bg-slate-800"></div>

                <!-- Notifications & Profile Menu -->
                <div class="flex items-center space-x-2">
                    <!-- Notifications Trigger -->
                    <?php
                    $unread_notif_count = 0;
                    if (isset($pdo) && isset($user)) {
                        try {
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                            $stmt->execute([$user['id']]);
                            $unread_notif_count = (int)$stmt->fetchColumn();
                        } catch (PDOException $e) {}
                    }
                    ?>
                    <button class="p-2 rounded-xl text-slate-400 hover:text-teal-400 hover:bg-slate-800/40 nav-transition relative">
                        <i data-lucide="bell" class="h-5 w-5"></i>
                        <?php if ($unread_notif_count > 0): ?>
                            <span class="absolute top-2 right-2 h-2 w-2 rounded-full bg-teal-500 animate-pulse"></span>
                        <?php endif; ?>
                    </button>

                    <!-- Avatar/Profile Icon Link -->
                    <a href="/dashboard/account" class="flex items-center justify-center h-10 w-10 rounded-xl bg-slate-800 border border-slate-700 hover:border-teal-500 nav-transition">
                        <i data-lucide="user" class="h-5 w-5 text-slate-300"></i>
                    </a>
                </div>
            </div>
        </header>

        <!-- Flash alerts for dashboard pages -->
        <?php if ($flash): ?>
            <div class="px-4 sm:px-6 lg:px-8 mt-6">
                <div class="flex items-center p-4 rounded-xl border <?php echo $flash['type'] === 'success' ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border-red-500/20 text-red-400'; ?>">
                    <i data-lucide="<?php echo $flash['type'] === 'success' ? 'check-circle-2' : 'alert-circle'; ?>" class="h-5 w-5 mr-3 flex-shrink-0"></i>
                    <div class="text-sm font-semibold flex-grow"><?php echo esc($flash['text']); ?></div>
                    <button type="button" class="ml-auto text-slate-400 hover:text-white" onclick="this.parentElement.style.display='none'">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Dashboard Page Content Area -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8">
