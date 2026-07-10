<?php
// admin/users.php - Manage Users
require_once __DIR__ . '/includes/header.php';

$search = trim($_GET['search'] ?? '');
$vip_filter = trim($_GET['vip_status'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$errors = [];
$success = '';

// Handle POST request to update user details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_user') {
    if (!verify_csrf_token()) {
        $errors[] = "CSRF ভেরিফিকেশন ব্যর্থ হয়েছে।";
    } else {
        $target_user_id = (int)($_POST['user_id'] ?? 0);
        $balance_adjust = (float)($_POST['balance_adjust'] ?? 0.00);
        $commission_adjust = (float)($_POST['commission_adjust'] ?? 0.00);
        $vip_status = trim($_POST['vip_status'] ?? 'Regular');
        $status = trim($_POST['status'] ?? 'Active');

        // Check if user exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$target_user_id]);
        $target_user = $stmt->fetch();

        if (!$target_user) {
            $errors[] = "গ্রাহক খুঁজে পাওয়া যায়নি।";
        } else {
            try {
                $pdo->beginTransaction();

                // 1. Calculate new balance
                $new_balance = (float)$target_user['balance'] + $balance_adjust;
                if ($new_balance < 0) {
                    $errors[] = "ব্যালেন্স শূন্যের নিচে নামানো সম্ভব নয়।";
                }

                // 2. Calculate new commission
                $new_commission = (float)$target_user['commission'] + $commission_adjust;
                if ($new_commission < 0) {
                    $errors[] = "কমিশন শূন্যের নিচে নামানো সম্ভব নয়।";
                }

                if (empty($errors)) {
                    // Update user
                    $stmt = $pdo->prepare("UPDATE users SET balance = ?, commission = ?, vip_status = ?, status = ? WHERE id = ?");
                    $stmt->execute([$new_balance, $new_commission, $vip_status, $status, $target_user_id]);

                    // Add transactions history records for adjustments if amount is non-zero
                    if ($balance_adjust != 0) {
                        $txid = generate_txid('ADJ');
                        $desc = "Admin Balance Adjustment: " . ($balance_adjust > 0 ? '+' : '') . $balance_adjust;
                        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, charge, post_balance, txid, description) VALUES (?, 'system', ?, 0, ?, ?, ?)");
                        $stmt->execute([$target_user_id, abs($balance_adjust), $new_balance, $txid, $desc]);
                    }

                    if ($commission_adjust != 0) {
                        $txid = generate_txid('ADJ');
                        $desc = "Admin Commission Adjustment: " . ($commission_adjust > 0 ? '+' : '') . $commission_adjust;
                        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, charge, post_balance, txid, description) VALUES (?, 'system', ?, 0, ?, ?, ?)");
                        $stmt->execute([$target_user_id, abs($commission_adjust), $new_commission, $txid, $desc]);
                    }

                    $pdo->commit();
                    $success = "গ্রাহক তথ্য সফলভাবে আপডেট করা হয়েছে!";
                } else {
                    $pdo->rollBack();
                }
            } catch (PDOException $e) {
                $pdo->rollBack();
                $errors[] = "আপডেট করতে সমস্যা হয়েছে: " . $e->getMessage();
            }
        }
    }
}

// Build Query
$query_str = "SELECT * FROM users WHERE is_admin = 0";
$params = [];

if ($search !== '') {
    $query_str .= " AND (username LIKE ? OR full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($vip_filter !== '') {
    $query_str .= " AND vip_status = ?";
    $params[] = $vip_filter;
}

if ($status_filter !== '') {
    $query_str .= " AND status = ?";
    $params[] = $status_filter;
}

$query_str .= " ORDER BY id DESC";

try {
    $stmt = $pdo->prepare($query_str);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    die("ডাটাবেজ কুয়েরি ত্রুটি: " . $e->getMessage());
}
?>

<!-- Header -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white to-slate-400">গ্রাহক তালিকা</h2>
        <p class="text-sm text-slate-400 mt-1">গ্রাহকদের অ্যাকাউন্ট তথ্য পরিচালনা ও ব্যালেন্স সমন্বয় করুন।</p>
    </div>
</div>



<?php if ($success !== ''): ?>
    <div class="mb-6 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm">
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<!-- Filters Form -->
<div class="rounded-2xl border bg-card p-5 mb-8 shadow-soft">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
        <div>
            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">অনুসন্ধান</label>
            <div class="relative">
                <input type="text" name="search" value="<?php echo esc($search); ?>" placeholder="ইউজারনেম, ইমেইল, মোবাইল..." class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">ভিআইপি স্ট্যাটাস</label>
            <select name="vip_status" class="w-full bg-card border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors [&>option]:bg-card [&>option]:text-foreground">
                <option value="">সবগুলো</option>
                <option value="Regular" <?php if ($vip_filter === 'Regular') echo 'selected'; ?>>Regular</option>
                <option value="Gold" <?php if ($vip_filter === 'Gold') echo 'selected'; ?>>Gold</option>
                <option value="Platinum" <?php if ($vip_filter === 'Platinum') echo 'selected'; ?>>Platinum</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">অ্যাকাউন্ট স্ট্যাটাস</label>
            <select name="status" class="w-full bg-card border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors [&>option]:bg-card [&>option]:text-foreground">
                <option value="">সবগুলো</option>
                <option value="Active" <?php if ($status_filter === 'Active') echo 'selected'; ?>>সক্রিয় (Active)</option>
                <option value="Suspended" <?php if ($status_filter === 'Suspended') echo 'selected'; ?>>স্থগিত (Suspended)</option>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 bg-gradient-to-br from-violet-600 to-indigo-700 hover:opacity-95 hover:scale-[1.02] active:scale-[0.98] text-white text-sm font-semibold py-3 px-6 rounded-2xl transition-all flex items-center justify-center gap-2 shadow-soft">
                <i data-lucide="search" class="h-4 w-4"></i>
                <span>খুঁজুন</span>
            </button>
            <a href="users" class="bg-white/5 hover:bg-white/10 border border-white/5 hover:scale-105 active:scale-95 text-white text-sm font-semibold py-3 px-6 rounded-2xl transition-all flex items-center justify-center">
                <span>রিসেট</span>
            </a>
        </div>
    </form>
</div>

<!-- Users List -->
<div class="rounded-2xl border bg-card shadow-soft overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-white/10 text-muted-foreground text-xs font-bold uppercase tracking-wider">
                    <th class="px-6 py-4">গ্রাহক</th>
                    <th class="px-6 py-4">মোবাইল ও ইমেইল</th>
                    <th class="px-6 py-4">মেইন ব্যালেন্স</th>
                    <th class="px-6 py-4">কমিশন</th>
                    <th class="px-6 py-4">ভিআইপি</th>
                    <th class="px-6 py-4">স্ট্যাটাস</th>
                    <th class="px-6 py-4 text-center">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5 text-sm">
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-muted-foreground">কোনো গ্রাহক পাওয়া যায়নি।</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-white/5 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-foreground"><?php echo esc($u['full_name']); ?></div>
                                <div class="text-xs text-muted-foreground">@<?php echo esc($u['username']); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-foreground"><?php echo esc($u['phone']); ?></div>
                                <div class="text-xs text-muted-foreground"><?php echo esc($u['email']); ?></div>
                            </td>
                            <td class="px-6 py-4 font-bold text-success">৳<?php echo number_format($u['balance'], 2); ?></td>
                            <td class="px-6 py-4 font-bold text-primary">৳<?php echo number_format($u['commission'], 2); ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold <?php echo $u['vip_status'] === 'Regular' ? 'bg-slate-500/10 text-slate-400' : ($u['vip_status'] === 'Gold' ? 'bg-amber-500/15 text-amber-500' : 'bg-purple-500/15 text-purple-400') ?>">
                                    <?php echo esc($u['vip_status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold <?php echo $u['status'] === 'Active' ? 'bg-emerald-500/15 text-emerald-500' : 'bg-rose-500/15 text-rose-500' ?>">
                                    <span class="h-1.5 w-1.5 rounded-full <?php echo $u['status'] === 'Active' ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                                    <?php echo $u['status'] === 'Active' ? 'Active' : 'Suspended'; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($u)); ?>)" class="bg-primary/10 hover:bg-primary/20 text-primary border border-primary/20 hover:scale-105 active:scale-95 text-xs font-semibold py-1.5 px-4 rounded-xl transition-all">
                                    পরিচালনা করুন
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit User Modal -->
<div id="edit-user-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm hidden px-4">
    <div class="bg-card border border-white/10 shadow-glow shadow-primary/5 rounded-3xl w-full max-w-lg p-6 relative overflow-hidden animate-scale-in">
        <div class="flex items-center justify-between mb-6 border-b border-white/10 pb-4">
            <h3 class="font-bold text-base flex items-center gap-2">
                <i data-lucide="edit-3" class="h-5 w-5 text-primary"></i>
                <span>গ্রাহক অ্যাকাউন্ট সংশোধন</span>
            </h3>
            <button onclick="closeEditModal()" class="text-muted-foreground hover:text-foreground transition-colors">
                <i data-lucide="x" class="h-6 w-6"></i>
            </button>
        </div>

        <form method="POST" class="space-y-4">
            <?php csrf_input(); ?>
            <input type="hidden" name="action" value="update_user">
            <input type="hidden" name="user_id" id="modal-user-id">

            <div>
                <p class="text-sm font-semibold text-muted-foreground">নাম: <span id="modal-user-name" class="text-foreground font-bold"></span></p>
                <p class="text-xs text-muted-foreground">ইউজারনেম: @<span id="modal-username" class="text-foreground font-semibold"></span></p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">ব্যালেন্স সমন্বয় (BDT)</label>
                    <input type="number" step="0.01" name="balance_adjust" placeholder="যেমন: +১০০ বা -৫০" class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors">
                    <p class="text-[10px] text-muted-foreground mt-1">বর্তমান: ৳<span id="modal-current-balance"></span></p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">কমিশন সমন্বয় (BDT)</label>
                    <input type="number" step="0.01" name="commission_adjust" placeholder="যেমন: +১০ বা -৫" class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors">
                    <p class="text-[10px] text-muted-foreground mt-1">বর্তমান: ৳<span id="modal-current-commission"></span></p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">ভিআইপি স্ট্যাটাস</label>
                    <select name="vip_status" id="modal-vip-status" class="w-full bg-card border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors [&>option]:bg-card [&>option]:text-foreground">
                        <option value="Regular">Regular</option>
                        <option value="Gold">Gold</option>
                        <option value="Platinum">Platinum</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">অ্যাকাউন্ট স্ট্যাটাস</label>
                    <select name="status" id="modal-status" class="w-full bg-card border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors [&>option]:bg-card [&>option]:text-foreground">
                        <option value="Active">Active</option>
                        <option value="Suspended">Suspended</option>
                    </select>
                </div>
            </div>

            <div class="flex gap-2 justify-end mt-6 pt-4 border-t border-white/10">
                <button type="button" onclick="closeEditModal()" class="bg-white/5 hover:bg-white/10 border border-white/5 hover:scale-105 active:scale-95 text-white text-sm font-semibold py-2.5 px-6 rounded-2xl transition-all">
                    বাতিল
                </button>
                <button type="submit" class="bg-gradient-to-br from-violet-600 to-indigo-700 hover:opacity-95 hover:scale-[1.02] active:scale-[0.98] text-white text-sm font-semibold py-2.5 px-6 rounded-2xl transition-all shadow-soft">
                    আপডেট করুন
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditModal(user) {
        document.getElementById('modal-user-id').value = user.id;
        document.getElementById('modal-user-name').innerText = user.full_name;
        document.getElementById('modal-username').innerText = user.username;
        document.getElementById('modal-current-balance').innerText = parseFloat(user.balance).toFixed(2);
        document.getElementById('modal-current-commission').innerText = parseFloat(user.commission).toFixed(2);
        document.getElementById('modal-vip-status').value = user.vip_status;
        document.getElementById('modal-status').value = user.status;
        
        document.getElementById('edit-user-modal').classList.remove('hidden');
    }

    function closeEditModal() {
        document.getElementById('edit-user-modal').classList.add('hidden');
    }
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

<?php render_toasts($errors, $success); ?>
