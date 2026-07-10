<?php
// admin/transactions.php - Manage and View All System Transactions
require_once __DIR__ . '/includes/header.php';

$search = trim($_GET['search'] ?? '');
$type_filter = trim($_GET['type'] ?? '');

// Fetch Transactions
try {
    $query_str = "SELECT t.*, u.username, u.full_name, u.email FROM transactions t JOIN users u ON t.user_id = u.id WHERE 1=1";
    $params = [];
    
    if ($search !== '') {
        $query_str .= " AND (u.username LIKE ? OR u.full_name LIKE ? OR t.txid LIKE ? OR t.description LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    if ($type_filter !== '') {
        $query_str .= " AND t.type = ?";
        $params[] = $type_filter;
    }
    
    $query_str .= " ORDER BY t.id DESC";
    $stmt = $pdo->prepare($query_str);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();
} catch (PDOException $e) {
    die("ডাটাবেজ কুয়েরি ত্রুটি: " . $e->getMessage());
}
?>

<!-- Header -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white to-slate-400">লেনদেনের ইতিহাস</h2>
        <p class="text-sm text-slate-400 mt-1">সিস্টেমের সমস্ত ব্যবহারকারীর সফল লেনদেনের ইতিহাস দেখুন এবং অনুসন্ধান করুন।</p>
    </div>
</div>

<!-- Search and Filter Panel -->
<div class="rounded-2xl border bg-card p-5 mb-8 shadow-soft">
    <form method="GET" class="flex flex-col md:flex-row gap-4 items-end">
        <div class="flex-1 w-full">
            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">অনুসন্ধান করুন</label>
            <div class="relative">
                <input type="text" name="search" value="<?php echo esc($search); ?>" placeholder="গ্রাহকের নাম, ইউজারনেম, ট্রানজেকশন আইডি বা বিবরণ..." class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 pl-10 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-muted-foreground">
                    <i data-lucide="search" class="h-4 w-4"></i>
                </div>
            </div>
        </div>

        <div class="w-full md:w-64">
            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">লেনদেনের ধরন</label>
            <select name="type" class="w-full bg-card border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors [&>option]:bg-card [&>option]:text-foreground">
                <option value="">সকল ধরন</option>
                <option value="deposit" <?php echo $type_filter === 'deposit' ? 'selected' : ''; ?>>ডিপোজিট</option>
                <option value="withdraw" <?php echo $type_filter === 'withdraw' ? 'selected' : ''; ?>>উইথড্র</option>
                <option value="transfer_send" <?php echo $type_filter === 'transfer_send' ? 'selected' : ''; ?>>ট্রান্সফার (প্রেরিত)</option>
                <option value="transfer_receive" <?php echo $type_filter === 'transfer_receive' ? 'selected' : ''; ?>>ট্রান্সফার (গৃহীত)</option>
                <option value="system" <?php echo $type_filter === 'system' ? 'selected' : ''; ?>>সিস্টেম</option>
                <option value="vip_upgrade" <?php echo $type_filter === 'vip_upgrade' ? 'selected' : ''; ?>>ভিআইপি আপগ্রেড</option>
            </select>
        </div>

        <div class="flex gap-2 w-full md:w-auto">
            <button type="submit" class="flex-1 md:flex-none bg-gradient-to-br from-violet-600 to-indigo-700 hover:opacity-95 hover:scale-[1.02] active:scale-[0.98] text-white text-sm font-semibold py-3 px-6 rounded-2xl transition-all shadow-soft">
                ফিল্টার করুন
            </button>
            <?php if ($search !== '' || $type_filter !== ''): ?>
                <a href="transactions" class="flex-1 md:flex-none bg-white/5 hover:bg-white/10 border border-white/5 hover:scale-105 active:scale-95 text-white text-sm font-semibold py-3 px-6 rounded-2xl text-center transition-all">
                    রিসেট
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Transactions Table -->
<div class="rounded-2xl border bg-card shadow-soft overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-white/10 text-muted-foreground text-xs font-bold uppercase tracking-wider">
                    <th class="px-6 py-4">গ্রাহক</th>
                    <th class="px-6 py-4">ধরন</th>
                    <th class="px-6 py-4">পরিমাণ</th>
                    <th class="px-6 py-4">চার্জ</th>
                    <th class="px-6 py-4">পোস্ট ব্যালেন্স</th>
                    <th class="px-6 py-4">ট্রানজেকশন আইডি</th>
                    <th class="px-6 py-4">বিবরণ</th>
                    <th class="px-6 py-4">তারিখ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5 text-sm">
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-10 text-center text-muted-foreground">কোনো লেনদেন পাওয়া যায়নি।</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $t): 
                        $is_credit = ($t['type'] === 'deposit' || $t['type'] === 'transfer_receive' || strpos($t['description'], 'Refund') !== false || strpos($t['description'], '+') !== false);
                        
                        // Badge logic
                        if ($t['type'] === 'deposit') {
                            $type_badge = '<span class="px-2.5 py-1 rounded-full text-xs font-bold bg-success/15 text-success border border-success/10">ডিপোজিট</span>';
                        } elseif ($t['type'] === 'withdraw') {
                            $type_badge = '<span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-500/15 text-rose-400 border border-rose-500/10">উইথড্র</span>';
                        } elseif ($t['type'] === 'transfer_send') {
                            $type_badge = '<span class="px-2.5 py-1 rounded-full text-xs font-bold bg-warning/15 text-warning border border-warning/10">প্রেরিত ট্রান্সফার</span>';
                        } elseif ($t['type'] === 'transfer_receive') {
                            $type_badge = '<span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-500/15 text-blue-400 border border-blue-500/10">গৃহীত ট্রান্সফার</span>';
                        } elseif ($t['type'] === 'vip_upgrade') {
                            $type_badge = '<span class="px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-500/15 text-indigo-400 border border-indigo-500/10">ভিআইপি</span>';
                        } else {
                            $type_badge = '<span class="px-2.5 py-1 rounded-full text-xs font-bold bg-purple-500/15 text-purple-400 border border-purple-500/10">সিস্টেম</span>';
                        }
                    ?>
                        <tr class="hover:bg-white/5 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-foreground"><?php echo esc($t['full_name']); ?></div>
                                <div class="text-xs text-muted-foreground">@<?php echo esc($t['username']); ?></div>
                            </td>
                            <td class="px-6 py-4"><?php echo $type_badge; ?></td>
                            <td class="px-6 py-4 font-bold <?php echo $is_credit ? 'text-success' : 'text-rose-400'; ?>">
                                <?php echo ($is_credit ? '+' : '-') . '৳' . number_format($t['amount'], 2); ?>
                            </td>
                            <td class="px-6 py-4 text-foreground">৳<?php echo number_format($t['charge'], 2); ?></td>
                            <td class="px-6 py-4 text-foreground font-bold">৳<?php echo number_format($t['post_balance'], 2); ?></td>
                            <td class="px-6 py-4 font-mono font-bold text-primary"><?php echo esc($t['txid']); ?></td>
                            <td class="px-6 py-4 text-xs text-foreground max-w-xs truncate" title="<?php echo esc($t['description']); ?>">
                                <?php echo esc($t['description']); ?>
                            </td>
                            <td class="px-6 py-4 text-xs text-muted-foreground">
                                <?php echo date('d/m/Y H:i', strtotime($t['created_at'])); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
