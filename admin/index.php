<?php
// admin/index.php - Admin Dashboard page
require_once __DIR__ . '/includes/header.php';

// Fetch Statistics
try {
    // Total Users
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 0");
    $total_users = $stmt->fetchColumn();

    // Total System Balance & Commission
    $stmt = $pdo->query("SELECT SUM(balance) AS bal, SUM(commission) AS comm FROM users");
    $res = $stmt->fetch();
    $total_balance = (float)($res['bal'] ?? 0.00);
    $total_commission = (float)($res['comm'] ?? 0.00);

    // Pending Deposits Count & Amount
    $stmt = $pdo->query("SELECT COUNT(*) AS cnt, SUM(amount) AS amt FROM balance_requests WHERE status = 'Pending'");
    $res = $stmt->fetch();
    $pending_deposits_count = $res['cnt'];
    $pending_deposits_amount = (float)($res['amt'] ?? 0.00);

    // Pending Withdrawals Count & Amount
    $stmt = $pdo->query("SELECT COUNT(*) AS cnt, SUM(amount) AS amt FROM withdrawal_requests WHERE status = 'Pending'");
    $res = $stmt->fetch();
    $pending_withdrawals_count = $res['cnt'];
    $pending_withdrawals_amount = (float)($res['amt'] ?? 0.00);

    // Open Support Tickets
    $stmt = $pdo->query("SELECT COUNT(*) FROM user_requests WHERE status = 'Pending'");
    $open_tickets = $stmt->fetchColumn();

    // Latest 5 Pending Deposits
    $stmt = $pdo->query("SELECT br.*, u.username, g.name AS gateway_name FROM balance_requests br JOIN users u ON br.user_id = u.id JOIN gateways g ON br.gateway_id = g.id WHERE br.status = 'Pending' ORDER BY br.created_at DESC LIMIT 5");
    $latest_deposits = $stmt->fetchAll();

    // Latest 5 Pending Withdrawals
    $stmt = $pdo->query("SELECT wr.*, u.username, g.name AS gateway_name FROM withdrawal_requests wr JOIN users u ON wr.user_id = u.id JOIN gateways g ON wr.gateway_id = g.id WHERE wr.status = 'Pending' ORDER BY wr.created_at DESC LIMIT 5");
    $latest_withdrawals = $stmt->fetchAll();

} catch (PDOException $e) {
    die("ডাটাবেজ ত্রুটি: " . $e->getMessage());
}
?>

<!-- Dashboard Header -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white to-slate-400">অ্যাডমিন ড্যাশবোর্ড</h2>
        <p class="text-sm text-slate-400 mt-1">সিস্টেমের সম্পূর্ণ পরিসংখ্যান এবং সংক্ষিপ্ত বিবরণ।</p>
    </div>
    <div class="text-xs text-slate-400 bg-white/5 border border-white/5 rounded-2xl px-4 py-2 flex items-center gap-2">
        <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
        <span>সার্ভার সচল রয়েছে</span>
    </div>
</div>

<!-- Stats Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-10">
    <!-- Total Users -->
    <div class="rounded-2xl border bg-card p-5 shadow-soft hover:scale-[1.02] transition-all duration-300 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold text-muted-foreground uppercase tracking-wider">মোট গ্রাহক</p>
            <h3 class="text-2xl font-bold mt-1 text-foreground"><?php echo number_format($total_users); ?></h3>
        </div>
        <div class="h-9 w-9 rounded-xl flex items-center justify-center text-white shadow-soft" style="background: var(--brand);">
            <i data-lucide="users" class="h-4.5 w-4.5"></i>
        </div>
    </div>

    <!-- Total System Balance -->
    <div class="rounded-2xl border bg-card p-5 shadow-soft hover:scale-[1.02] transition-all duration-300 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold text-muted-foreground uppercase tracking-wider">সিস্টেম মেইন ব্যালেন্স</p>
            <h3 class="text-2xl font-bold mt-1 text-success">৳<?php echo number_format($total_balance, 2); ?></h3>
        </div>
        <div class="h-9 w-9 rounded-xl flex items-center justify-center text-white shadow-soft" style="background: var(--success);">
            <i data-lucide="banknote" class="h-4.5 w-4.5"></i>
        </div>
    </div>

    <!-- Total System Commission -->
    <div class="rounded-2xl border bg-card p-5 shadow-soft hover:scale-[1.02] transition-all duration-300 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold text-muted-foreground uppercase tracking-wider">সিস্টেম কমিশন ব্যালেন্স</p>
            <h3 class="text-2xl font-bold mt-1 text-primary">৳<?php echo number_format($total_commission, 2); ?></h3>
        </div>
        <div class="h-9 w-9 rounded-xl flex items-center justify-center text-white shadow-soft" style="background: var(--brand-2);">
            <i data-lucide="sparkles" class="h-4.5 w-4.5"></i>
        </div>
    </div>

    <!-- Pending Deposits -->
    <div class="rounded-2xl border bg-card p-5 shadow-soft hover:scale-[1.02] transition-all duration-300 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold text-muted-foreground uppercase tracking-wider">পেন্ডিং ডিপোজিট</p>
            <h3 class="text-2xl font-bold mt-1 text-success"><?php echo $pending_deposits_count; ?> <span class="text-xs font-normal text-muted-foreground">(৳<?php echo number_format($pending_deposits_amount, 2); ?>)</span></h3>
        </div>
        <div class="h-9 w-9 rounded-xl flex items-center justify-center text-white shadow-soft" style="background: var(--success);">
            <i data-lucide="arrow-down-to-line" class="h-4.5 w-4.5"></i>
        </div>
    </div>

    <!-- Pending Withdrawals -->
    <div class="rounded-2xl border bg-card p-5 shadow-soft hover:scale-[1.02] transition-all duration-300 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold text-muted-foreground uppercase tracking-wider">পেন্ডিং উইথড্র</p>
            <h3 class="text-2xl font-bold mt-1 text-warning"><?php echo $pending_withdrawals_count; ?> <span class="text-xs font-normal text-muted-foreground">(৳<?php echo number_format($pending_withdrawals_amount, 2); ?>)</span></h3>
        </div>
        <div class="h-9 w-9 rounded-xl flex items-center justify-center text-white shadow-soft" style="background: var(--warning);">
            <i data-lucide="arrow-up-from-line" class="h-4.5 w-4.5"></i>
        </div>
    </div>

    <!-- Open Tickets -->
    <div class="rounded-2xl border bg-card p-5 shadow-soft hover:scale-[1.02] transition-all duration-300 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold text-muted-foreground uppercase tracking-wider">ওপেন সাপোর্ট টিকিট</p>
            <h3 class="text-2xl font-bold mt-1 text-foreground"><?php echo $open_tickets; ?></h3>
        </div>
        <div class="h-9 w-9 rounded-xl flex items-center justify-center text-white shadow-soft" style="background: var(--brand);">
            <i data-lucide="message-square" class="h-4.5 w-4.5"></i>
        </div>
    </div>
</div>

<!-- Pending Lists Section -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- Pending Deposits List -->
    <div class="rounded-2xl border bg-card p-5 shadow-soft">
        <div class="flex items-center justify-between mb-6">
            <h4 class="font-bold text-base flex items-center gap-2">
                <i data-lucide="arrow-down-to-line" class="h-5 w-5 text-success"></i>
                <span>সাম্প্রতিক ডিপোজিট রিকোয়েস্ট</span>
            </h4>
            <a href="deposits" class="text-xs font-bold text-primary hover:underline">সব দেখুন</a>
        </div>

        <div class="space-y-4">
            <?php if (empty($latest_deposits)): ?>
                <div class="text-center py-8 text-sm text-muted-foreground">কোনো পেন্ডিং ডিপোজিট নেই।</div>
            <?php else: ?>
                <?php foreach ($latest_deposits as $d): ?>
                    <div class="flex items-center justify-between p-4 rounded-2xl bg-white/5 border border-white/5 hover:border-white/10 transition-colors">
                        <div>
                            <p class="text-sm font-bold text-foreground">@<?php echo esc($d['username']); ?></p>
                            <p class="text-xs text-muted-foreground mt-1"><?php echo esc($d['gateway_name']); ?> · TxID: <span class="font-mono text-slate-300"><?php echo esc($d['transaction_id']); ?></span></p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-bold text-success">+৳<?php echo number_format($d['amount'], 2); ?></p>
                            <p class="text-[10px] text-muted-foreground mt-1"><?php echo date('d/m/Y H:i', strtotime($d['created_at'])); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Pending Withdrawals List -->
    <div class="rounded-2xl border bg-card p-5 shadow-soft">
        <div class="flex items-center justify-between mb-6">
            <h4 class="font-bold text-base flex items-center gap-2">
                <i data-lucide="arrow-up-from-line" class="h-5 w-5 text-rose-400"></i>
                <span>সাম্প্রতিক উইথড্র রিকোয়েস্ট</span>
            </h4>
            <a href="withdrawals" class="text-xs font-bold text-primary hover:underline">সব দেখুন</a>
        </div>

        <div class="space-y-4">
            <?php if (empty($latest_withdrawals)): ?>
                <div class="text-center py-8 text-sm text-muted-foreground">কোনো পেন্ডিং উইথড্রয়াল নেই।</div>
            <?php else: ?>
                <?php foreach ($latest_withdrawals as $w): ?>
                    <div class="flex items-center justify-between p-4 rounded-2xl bg-white/5 border border-white/5 hover:border-white/10 transition-colors">
                        <div>
                            <p class="text-sm font-bold text-foreground">@<?php echo esc($w['username']); ?></p>
                            <p class="text-xs text-muted-foreground mt-1"><?php echo esc($w['gateway_name']); ?> · <?php echo esc(ucfirst($w['balance_type'])); ?> ব্যালেন্স</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-bold text-rose-400">-৳<?php echo number_format($w['amount'], 2); ?></p>
                            <p class="text-[10px] text-muted-foreground mt-1"><?php echo date('d/m/Y H:i', strtotime($w['created_at'])); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
