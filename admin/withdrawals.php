<?php
// admin/withdrawals.php - Manage Withdrawal Requests
require_once __DIR__ . '/includes/header.php';

$status_filter = trim($_GET['status'] ?? 'Pending');
$errors = [];
$success = '';

// Handle POST: Approve / Reject request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token()) {
        $errors[] = "CSRF ভেরিফিকেশন ব্যর্থ হয়েছে।";
    } else {
        $request_id = (int)($_POST['request_id'] ?? 0);
        $action = $_POST['action']; // 'approve' or 'reject'
        $feedback = trim($_POST['feedback'] ?? '');

        // Fetch request details join with user
        $stmt = $pdo->prepare("SELECT wr.*, u.id AS user_id, u.balance AS user_balance, u.commission AS user_commission, g.name AS gateway_name FROM withdrawal_requests wr JOIN users u ON wr.user_id = u.id JOIN gateways g ON wr.gateway_id = g.id WHERE wr.id = ?");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();

        if (!$request) {
            $errors[] = "উইথড্র রিকোয়েস্ট পাওয়া যায়নি।";
        } elseif ($request['status'] !== 'Pending') {
            $errors[] = "এই রিকোয়েস্টটি ইতিমধ্যে নিষ্পত্তি করা হয়েছে।";
        } else {
            try {
                $pdo->beginTransaction();

                if ($action === 'approve') {
                    // Update request status to Approved
                    $stmt = $pdo->prepare("UPDATE withdrawal_requests SET status = 'Approved', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$request_id]);

                    // Determine post_balance
                    $post_balance = ($request['balance_type'] === 'commission') ? (float)$request['user_commission'] : (float)$request['user_balance'];

                    // Create transaction record
                    $txid = generate_txid('WD');
                    $desc = "Withdraw (" . ucfirst($request['balance_type']) . " Balance) via " . $request['gateway_name'] . " to " . $request['receiver_number_or_address'];
                    
                    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, charge, post_balance, txid, description) VALUES (?, 'withdraw', ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $request['user_id'],
                        $request['amount'],
                        $request['charge'],
                        $post_balance,
                        $txid,
                        $desc
                    ]);

                    create_notification($pdo, $request['user_id'], 'উইথড্রাল অনুমোদিত', 'আপনার BDT ' . number_format($request['amount'], 2) . ' উইথড্রাল আবেদনটি অনুমোদিত হয়েছে।');

                    $success = "উইথড্র রিকোয়েস্টটি সফলভাবে অনুমোদন করা হয়েছে!";
                } elseif ($action === 'reject') {
                    if (empty($feedback)) {
                        $errors[] = "বাতিল করার জন্য কারণ/ফিডব্যাক প্রদান করা আবশ্যক।";
                    } else {
                        // 1. Update request status to Rejected
                        $stmt = $pdo->prepare("UPDATE withdrawal_requests SET status = 'Rejected', admin_feedback = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                        $stmt->execute([$feedback, $request_id]);

                        // 2. Refund balance to user
                        $refund_amount = (float)$request['amount'] + (float)$request['charge'];
                        $balance_type = $request['balance_type'];
                        
                        if ($balance_type === 'commission') {
                            $new_balance = (float)$request['user_commission'] + $refund_amount;
                            $stmt = $pdo->prepare("UPDATE users SET commission = ? WHERE id = ?");
                            $stmt->execute([$new_balance, $request['user_id']]);
                        } else {
                            $new_balance = (float)$request['user_balance'] + $refund_amount;
                            $stmt = $pdo->prepare("UPDATE users SET balance = ? WHERE id = ?");
                            $stmt->execute([$new_balance, $request['user_id']]);
                        }

                        // 3. Create a refund transaction record
                        $txid = generate_txid('RFD');
                        $desc = "Refund: Withdraw Rejected via " . $request['gateway_name'];
                        
                        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, charge, post_balance, txid, description) VALUES (?, 'system', ?, 0, ?, ?, ?)");
                        $stmt->execute([
                            $request['user_id'],
                            $refund_amount,
                            $new_balance,
                            $txid,
                            $desc
                        ]);

                        create_notification($pdo, $request['user_id'], 'উইথড্রাল বাতিল ও রিফান্ড', 'আপনার BDT ' . number_format($request['amount'], 2) . ' উইথড্রাল আবেদনটি বাতিল করা হয়েছে এবং ফি সহ রিফান্ড করা হয়েছে। কারণ: ' . $feedback);

                        $success = "উইথড্র রিকোয়েস্টটি বাতিল করা হয়েছে এবং অর্থ গ্রাহকের অ্যাকাউন্টে রিফান্ড করা হয়েছে।";
                    }
                }

                if (empty($errors)) {
                    $pdo->commit();
                } else {
                    $pdo->rollBack();
                }
            } catch (PDOException $e) {
                $pdo->rollBack();
                $errors[] = "রিকোয়েস্ট প্রসেস করতে ব্যর্থ হয়েছে: " . $e->getMessage();
            }
        }
    }
}

// Fetch Withdrawal Requests
try {
    $query_str = "SELECT wr.*, u.username, u.full_name, g.name AS gateway_name FROM withdrawal_requests wr JOIN users u ON wr.user_id = u.id JOIN gateways g ON wr.gateway_id = g.id";
    $params = [];
    
    if ($status_filter !== '') {
        $query_str .= " WHERE wr.status = ?";
        $params[] = $status_filter;
    }
    
    $query_str .= " ORDER BY wr.id DESC";
    $stmt = $pdo->prepare($query_str);
    $stmt->execute($params);
    $withdrawals = $stmt->fetchAll();
} catch (PDOException $e) {
    die("ডাটাবেজ কুয়েরি ত্রুটি: " . $e->getMessage());
}
?>

<!-- Header -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white to-slate-400">উইথড্র রিকোয়েস্ট</h2>
        <p class="text-sm text-slate-400 mt-1">গ্রাহকদের প্রেরিত উইথড্রয়াল রিকোয়েস্ট পর্যালোচনা করে পেমেন্ট সম্পন্ন বা বাতিল করুন।</p>
    </div>
</div>



<?php if ($success !== ''): ?>
    <div class="mb-6 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm">
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<!-- Status Filter Tabs -->
<div class="flex gap-2 mb-8 bg-white/5 border border-white/10 p-1.5 rounded-2xl w-fit">
    <a href="withdrawals?status=Pending" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Pending' ? 'bg-gradient-to-r from-violet-600 to-indigo-700 text-white shadow-soft' : 'text-muted-foreground hover:text-foreground' ?>">
        পেন্ডিং (Pending)
    </a>
    <a href="withdrawals?status=Approved" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Approved' ? 'bg-success/20 text-success border border-success/10' : 'text-muted-foreground hover:text-foreground' ?>">
        অনুমোদিত (Approved)
    </a>
    <a href="withdrawals?status=Rejected" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Rejected' ? 'bg-warning/20 text-warning border border-warning/10' : 'text-muted-foreground hover:text-foreground' ?>">
        বাতিলকৃত (Rejected)
    </a>
</div>

<!-- Requests Table -->
<div class="rounded-2xl border bg-card shadow-soft overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-white/10 text-muted-foreground text-xs font-bold uppercase tracking-wider">
                    <th class="px-6 py-4">গ্রাহক</th>
                    <th class="px-6 py-4">পেমেন্ট গেটওয়ে</th>
                    <th class="px-6 py-4">ব্যালেন্স টাইপ</th>
                    <th class="px-6 py-4">পরিমাণ (payable)</th>
                    <th class="px-6 py-4">প্রাপক বিবরণ (Receiver)</th>
                    <th class="px-6 py-4">তারিখ</th>
                    <?php if ($status_filter === 'Pending'): ?>
                        <th class="px-6 py-4 text-center">অ্যাকশন</th>
                    <?php else: ?>
                        <th class="px-6 py-4">ফিডব্যাক</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5 text-sm">
                <?php if (empty($withdrawals)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-muted-foreground">কোনো উইথড্র রিকোয়েস্ট নেই।</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($withdrawals as $w): ?>
                        <tr class="hover:bg-white/5 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-foreground"><?php echo esc($w['full_name']); ?></div>
                                <div class="text-xs text-muted-foreground">@<?php echo esc($w['username']); ?></div>
                            </td>
                            <td class="px-6 py-4 font-semibold text-foreground"><?php echo esc($w['gateway_name']); ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?php echo $w['balance_type'] === 'commission' ? 'bg-indigo-500/10 text-indigo-400 border border-indigo-500/20' : 'bg-blue-500/10 text-blue-400 border border-blue-500/20' ?>">
                                    <?php echo esc(ucfirst($w['balance_type'])); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 font-bold text-rose-400">
                                ৳<?php echo number_format($w['amount'], 2); ?>
                                <span class="text-[10px] text-muted-foreground block font-normal">(fee: ৳<?php echo number_format($w['charge'], 2); ?>)</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-mono font-bold text-foreground"><?php echo esc($w['receiver_number_or_address']); ?></div>
                                <div class="text-[10px] text-muted-foreground">Payout: ৳<?php echo number_format($w['receive_amount'], 2); ?></div>
                            </td>
                            <td class="px-6 py-4 text-xs text-muted-foreground"><?php echo date('d/m/Y H:i', strtotime($w['created_at'])); ?></td>
                            <?php if ($status_filter === 'Pending'): ?>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex gap-2 justify-center">
                                        <button onclick="openApproveModal(<?php echo $w['id']; ?>, '<?php echo esc($w['username']); ?>', <?php echo $w['receive_amount']; ?>)" class="bg-success/10 hover:bg-success/20 text-success border border-success/20 hover:scale-105 active:scale-95 text-xs font-semibold py-1.5 px-3 rounded-xl transition-all">
                                            অনুমোদন
                                        </button>
                                        <button onclick="openRejectModal(<?php echo $w['id']; ?>, '<?php echo esc($w['username']); ?>')" class="bg-warning/10 hover:bg-warning/20 text-warning border border-warning/20 hover:scale-105 active:scale-95 text-xs font-semibold py-1.5 px-3 rounded-xl transition-all">
                                            বাতিল
                                        </button>
                                    </div>
                                </td>
                            <?php else: ?>
                                <td class="px-6 py-4 text-xs text-muted-foreground italic max-w-xs truncate">
                                    <?php echo !empty($w['admin_feedback']) ? esc($w['admin_feedback']) : 'N/A'; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Approve Confirmation Modal -->
<div id="approve-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm hidden px-4">
    <div class="bg-card border border-white/10 shadow-glow shadow-primary/5 rounded-3xl w-full max-w-md p-6 relative overflow-hidden animate-scale-in">
        <h3 class="font-bold text-base flex items-center gap-2 mb-4 text-success">
            <i data-lucide="check-circle" class="h-5 w-5"></i>
            <span>উইথড্র রিকোয়েস্ট অনুমোদন</span>
        </h3>
        <p class="text-sm text-muted-foreground">আপনি কি নিশ্চিত যে গ্রাহক <span id="approve-username" class="font-bold text-foreground"></span>-এর <span id="approve-amount" class="font-bold text-success"></span> BDT উইথড্র পেমেন্টটি সম্পন্ন করেছেন এবং এটি অনুমোদন করতে চান?</p>
        
        <form method="POST" class="mt-6 flex gap-2 justify-end">
            <?php csrf_input(); ?>
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="request_id" id="approve-request-id">
            <button type="button" onclick="closeApproveModal()" class="bg-white/5 hover:bg-white/10 border border-white/5 hover:scale-105 active:scale-95 text-white text-sm font-semibold py-2.5 px-6 rounded-2xl transition-all">
                বাতিল
            </button>
            <button type="submit" class="bg-success hover:opacity-95 hover:scale-105 active:scale-95 text-white text-sm font-semibold py-2.5 px-6 rounded-2xl transition-all shadow-soft">
                হ্যাঁ, অনুমোদন করুন
            </button>
        </form>
    </div>
</div>

<!-- Reject Modal -->
<div id="reject-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm hidden px-4">
    <div class="bg-card border border-white/10 shadow-glow shadow-primary/5 rounded-3xl w-full max-w-md p-6 relative overflow-hidden animate-scale-in">
        <h3 class="font-bold text-base flex items-center gap-2 mb-4 text-warning">
            <i data-lucide="x-circle" class="h-5 w-5"></i>
            <span>উইথড্র রিকোয়েস্ট বাতিল ও রিফান্ড</span>
        </h3>
        <p class="text-sm text-muted-foreground mb-4">গ্রাহক <span id="reject-username" class="font-bold text-foreground"></span>-এর রিকোয়েস্টটি বাতিল এবং তার ব্যালেন্স রিফান্ড করার কারণ লিখুন:</p>
        
        <form method="POST" class="space-y-4">
            <?php csrf_input(); ?>
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="request_id" id="reject-request-id">
            
            <textarea name="feedback" required placeholder="বাতিল করার কারণ (যেমন: ভুল নম্বর/পেমেন্ট গেটওয়েতে পর্যাপ্ত ফান্ড নেই)" class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-warning/60 placeholder-muted-foreground h-24 resize-none transition-all"></textarea>
            
            <div class="flex gap-2 justify-end">
                <button type="button" onclick="closeRejectModal()" class="bg-white/5 hover:bg-white/10 border border-white/5 hover:scale-105 active:scale-95 text-white text-sm font-semibold py-2.5 px-6 rounded-2xl transition-all">
                    বাতিল
                </button>
                <button type="submit" class="bg-warning hover:opacity-95 hover:scale-105 active:scale-95 text-white text-sm font-semibold py-2.5 px-6 rounded-2xl transition-all shadow-soft">
                    বাতিল ও রিফান্ড করুন
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openApproveModal(id, username, amount) {
        document.getElementById('approve-request-id').value = id;
        document.getElementById('approve-username').innerText = '@' + username;
        document.getElementById('approve-amount').innerText = parseFloat(amount).toFixed(2);
        document.getElementById('approve-modal').classList.remove('hidden');
    }

    function closeApproveModal() {
        document.getElementById('approve-modal').classList.add('hidden');
    }

    function openRejectModal(id, username) {
        document.getElementById('reject-request-id').value = id;
        document.getElementById('reject-username').innerText = '@' + username;
        document.getElementById('reject-modal').classList.remove('hidden');
    }

    function closeRejectModal() {
        document.getElementById('reject-modal').classList.add('hidden');
    }
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

<?php render_toasts($errors, $success); ?>
