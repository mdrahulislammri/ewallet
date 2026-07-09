<?php
// includes/dashboard-sidebar.php - Reusable dashboard sidebar navigation
$current_uri = $_SERVER['REQUEST_URI'];

// Helper function to check if the current link is active
function is_active_link($path) {
    global $current_uri;
    // Check if the current URI ends with or contains the path
    return (strpos($current_uri, $path) !== false);
}
?>
<!-- Sidebar Container -->
<aside class="w-64 bg-[#0D1321] border-r border-slate-800/80 flex flex-col h-screen sticky top-0 hidden lg:flex flex-shrink-0">
    <!-- Logo -->
    <div class="h-20 flex items-center px-6 border-b border-slate-800/60">
        <a href="/" class="flex items-center space-x-2 text-xl font-extrabold tracking-tight bg-gradient-to-r from-teal-400 to-emerald-400 bg-clip-text text-transparent">
            <i data-lucide="wallet" class="h-6 w-6 text-teal-400"></i>
            <span>eWalletPay24</span>
        </a>
    </div>

    <!-- Navigation links -->
    <nav class="flex-grow p-4 space-y-1.5 overflow-y-auto">
        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider px-3 mb-2">Main Panel</div>
        
        <a href="/dashboard" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?php echo is_active_link('/dashboard') && !is_active_link('/dashboard/') ? 'bg-teal-500/10 text-teal-400 border border-teal-500/20' : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/40'; ?>">
            <i data-lucide="layout-dashboard" class="h-5 w-5"></i>
            <span>Dashboard</span>
        </a>

        <a href="/dashboard/add-balance" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?php echo is_active_link('/add-balance') ? 'bg-teal-500/10 text-teal-400 border border-teal-500/20' : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/40'; ?>">
            <i data-lucide="plus-circle" class="h-5 w-5"></i>
            <span>Add Balance</span>
        </a>

        <a href="/dashboard/withdraw" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?php echo is_active_link('/withdraw') ? 'bg-teal-500/10 text-teal-400 border border-teal-500/20' : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/40'; ?>">
            <i data-lucide="arrow-down-to-line" class="h-5 w-5"></i>
            <span>Withdraw</span>
        </a>

        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider px-3 mt-6 mb-2">Services & Info</div>

        <a href="/dashboard/gateway" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?php echo is_active_link('/gateway') ? 'bg-teal-500/10 text-teal-400 border border-teal-500/20' : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/40'; ?>">
            <i data-lucide="credit-card" class="h-5 w-5"></i>
            <span>Payment Gateways</span>
        </a>

        <a href="/dashboard/transactions" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?php echo is_active_link('/transactions') ? 'bg-teal-500/10 text-teal-400 border border-teal-500/20' : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/40'; ?>">
            <i data-lucide="history" class="h-5 w-5"></i>
            <span>Transactions</span>
        </a>

        <a href="/dashboard/vip" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?php echo is_active_link('/vip') ? 'bg-teal-500/10 text-teal-400 border border-teal-500/20' : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/40'; ?>">
            <i data-lucide="gem" class="h-5 w-5 text-amber-400"></i>
            <span class="text-amber-400">VIP Upgrade</span>
        </a>

        <a href="/dashboard/insight" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?php echo is_active_link('/insight') ? 'bg-teal-500/10 text-teal-400 border border-teal-500/20' : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/40'; ?>">
            <i data-lucide="bar-chart-3" class="h-5 w-5"></i>
            <span>Insights</span>
        </a>

        <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider px-3 mt-6 mb-2">Account</div>

        <a href="/dashboard/account" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?php echo is_active_link('/account') ? 'bg-teal-500/10 text-teal-400 border border-teal-500/20' : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/40'; ?>">
            <i data-lucide="user" class="h-5 w-5"></i>
            <span>My Profile</span>
        </a>

        <a href="/dashboard/user-requests" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition <?php echo is_active_link('/user-requests') ? 'bg-teal-500/10 text-teal-400 border border-teal-500/20' : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/40'; ?>">
            <i data-lucide="help-circle" class="h-5 w-5"></i>
            <span>Support Requests</span>
        </a>
    </nav>

    <!-- Logout section at bottom -->
    <div class="p-4 border-t border-slate-800/60">
        <a href="/logout" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-red-400 hover:text-red-300 hover:bg-red-500/10 transition">
            <i data-lucide="log-out" class="h-5 w-5"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>
