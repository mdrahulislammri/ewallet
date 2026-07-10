<?php
// admin/deposits.php - Manage Deposit Requests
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

        // Fetch request details
        $stmt = $pdo->prepare("SELECT br.*, u.id AS user_id, u.balance AS user_balance, g.name AS gateway_name FROM balance_requests br JOIN users u ON br.user_id = u.id JOIN gateways g ON br.gateway_id = g.id WHERE br.id = ?");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();

        if (!$request) {
            $errors[] = "ডিপোজিট রিকোয়েস্ট পাওয়া যায়নি।";
        } elseif ($request['status'] !== 'Pending') {
            $errors[] = "এই রিকোয়েস্টটি ইতিমধ্যে নিষ্পত্তি করা হয়েছে।";
        } else {
            try {
                $pdo->beginTransaction();

                if ($action === 'approve') {
                    // Update request status
                    $stmt = $pdo->prepare("UPDATE balance_requests SET status = 'Approved', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$request_id]);

                    // Add balance to user
                    $new_balance = (float)$request['user_balance'] + (float)$request['amount'];
                    $stmt = $pdo->prepare("UPDATE users SET balance = ? WHERE id = ?");
                    $stmt->execute([$new_balance, $request['user_id']]);

                    // Create transaction record
                    $txid = $request['transaction_id']; // Use user's supplied sender TxID as the key transaction ref, or prefix it
                    $desc = "Approved Deposit of ৳" . number_format($request['amount'], 2) . " via " . $request['gateway_name'];
                    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, charge, post_balance, txid, description) VALUES (?, 'deposit', ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $request['user_id'],
                        $request['amount'],
                        $request['charge'],
                        $new_balance,
                        $txid,
                        $desc
                    ]);

                    create_notification($pdo, $request['user_id'], 'ডিপোজিট অনুমোদিত', 'আপনার BDT ' . number_format($request['amount'], 2) . ' ডিপোজিট আবেদনটি অনুমোদিত হয়েছে এবং ব্যালেন্স যোগ করা হয়েছে।');

                    $success = "ডিপোজিট রিকোয়েস্ট সফলভাবে অনুমোদন করা হয়েছে!";
                } elseif ($action === 'reject') {
                    if (empty($feedback)) {
                        $errors[] = "বাতিল করার জন্য কারণ/ফিডব্যাক প্রদান করা আবশ্যক।";
                    } else {
                        // Update request status
                        $stmt = $pdo->prepare("UPDATE balance_requests SET status = 'Rejected', admin_feedback = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                        $stmt->execute([$feedback, $request_id]);

                        create_notification($pdo, $request['user_id'], 'ডিপোজিট বাতিল', 'আপনার BDT ' . number_format($request['amount'], 2) . ' ডিপোজিট আবেদনটি বাতিল করা হয়েছে। কারণ: ' . $feedback);

                        $success = "ডিপোজিট রিকোয়েস্টটি সফলভাবে বাতিল করা হয়েছে।";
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

// Fetch Deposit Requests
try {
    $query_str = "SELECT br.*, u.username, u.full_name, g.name AS gateway_name FROM balance_requests br JOIN users u ON br.user_id = u.id JOIN gateways g ON br.gateway_id = g.id";
    $params = [];
    
    if ($status_filter !== '') {
        $query_str .= " WHERE br.status = ?";
        $params[] = $status_filter;
    }
    
    $query_str .= " ORDER BY br.id DESC";
    $stmt = $pdo->prepare($query_str);
    $stmt->execute($params);
    $deposits = $stmt->fetchAll();
} catch (PDOException $e) {
    die("ডাটাবেজ কুয়েরি ত্রুটি: " . $e->getMessage());
}
?>

<!-- Header -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white to-slate-400">ডিপোজিট রিকোয়েস্ট</h2>
        <p class="text-sm text-slate-400 mt-1">গ্রাহকদের প্রেরিত ডিপোজিট রিকোয়েস্ট যাচাই করে অনুমোদন বা বাতিল করুন।</p>
    </div>
</div>



<?php if ($success !== ''): ?>
    <div class="mb-6 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm">
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<!-- Status Filter Tabs -->
<div class="flex gap-2 mb-8 bg-white/5 border border-white/10 p-1.5 rounded-2xl w-fit">
    <a href="deposits?status=Pending" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Pending' ? 'bg-gradient-to-r from-violet-600 to-indigo-700 text-white shadow-soft' : 'text-muted-foreground hover:text-foreground' ?>">
        পেন্ডিং (Pending)
    </a>
    <a href="deposits?status=Approved" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Approved' ? 'bg-success/20 text-success border border-success/10' : 'text-muted-foreground hover:text-foreground' ?>">
        অনুমোদিত (Approved)
    </a>
    <a href="deposits?status=Rejected" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Rejected' ? 'bg-warning/20 text-warning border border-warning/10' : 'text-muted-foreground hover:text-foreground' ?>">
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
                    <th class="px-6 py-4">পরিমাণ (payable)</th>
                    <th class="px-6 py-4">প্রেরক নম্বর</th>
                    <th class="px-6 py-4">ট্রানজেকশন আইডি</th>
                    <th class="px-6 py-4">তারিখ</th>
                    <?php if ($status_filter === 'Pending'): ?>
                        <th class="px-6 py-4 text-center">অ্যাকশন</th>
                    <?php else: ?>
                        <th class="px-6 py-4">ফিডব্যাক</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5 text-sm">
                <?php if (empty($deposits)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-muted-foreground">কোনো ডিপোজিট রিকোয়েস্ট নেই।</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($deposits as $d): ?>
                        <tr class="hover:bg-white/5 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-foreground"><?php echo esc($d['full_name']); ?></div>
                                <div class="text-xs text-muted-foreground">@<?php echo esc($d['username']); ?></div>
                            </td>
                            <td class="px-6 py-4 font-semibold text-foreground"><?php echo esc($d['gateway_name']); ?></td>
                            <td class="px-6 py-4 font-bold text-success">
                                ৳<?php echo number_format($d['amount'], 2); ?>
                                <span class="text-[10px] text-muted-foreground block font-normal">(payable: ৳<?php echo number_format($d['payable'], 2); ?>)</span>
                            </td>
                            <td class="px-6 py-4 font-mono text-foreground"><?php echo esc($d['sender_number']); ?></td>
                            <td class="px-6 py-4 font-mono font-bold text-primary"><?php echo esc($d['transaction_id']); ?></td>
                            <td class="px-6 py-4 text-xs text-muted-foreground"><?php echo date('d/m/Y H:i', strtotime($d['created_at'])); ?></td>
                            <?php if ($status_filter === 'Pending'): ?>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex gap-2 justify-center">
                                        <button onclick="openApproveModal(<?php echo $d['id']; ?>, '<?php echo esc($d['username']); ?>', <?php echo $d['amount']; ?>)" class="bg-success/10 hover:bg-success/20 text-success border border-success/20 hover:scale-105 active:scale-95 text-xs font-semibold py-1.5 px-3 rounded-xl transition-all">
                                            অনুমোদন
                                        </button>
                                        <button onclick="openRejectModal(<?php echo $d['id']; ?>, '<?php echo esc($d['username']); ?>')" class="bg-warning/10 hover:bg-warning/20 text-warning border border-warning/20 hover:scale-105 active:scale-95 text-xs font-semibold py-1.5 px-3 rounded-xl transition-all">
                                            বাতিল
                                        </button>
                                    </div>
                                </td>
                            <?php else: ?>
                                <td class="px-6 py-4 text-xs text-muted-foreground italic max-w-xs truncate">
                                    <?php echo !empty($d['admin_feedback']) ? esc($d['admin_feedback']) : 'N/A'; ?>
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
            <span>ডিপোজিট রিকোয়েস্ট অনুমোদন</span>
        </h3>
        <p class="text-sm text-muted-foreground">আপনি কি নিশ্চিত যে আপনি গ্রাহক <span id="approve-username" class="font-bold text-foreground"></span>-এর <span id="approve-amount" class="font-bold text-success"></span> BDT ডিপোজিট রিকোয়েস্টটি অনুমোদন করতে চান?</p>
        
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
            <span>ডিপোজিট রিকোয়েস্ট বাতিল</span>
        </h3>
        <p class="text-sm text-muted-foreground mb-4">গ্রাহক <span id="reject-username" class="font-bold text-foreground"></span>-এর রিকোয়েস্টটি বাতিল করার কারণ লিখুন:</p>
        
        <form method="POST" class="space-y-4">
            <?php csrf_input(); ?>
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="request_id" id="reject-request-id">
            
            <textarea name="feedback" required placeholder="ফিডব্যাক (যেমন: ভুল ট্রানজেকশন আইডি বা সেন্ডার নম্বর)" class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-warning/60 placeholder-muted-foreground h-24 resize-none transition-all"></textarea>
            
            <div class="flex gap-2 justify-end">
                <button type="button" onclick="closeRejectModal()" class="bg-white/5 hover:bg-white/10 border border-white/5 hover:scale-105 active:scale-95 text-white text-sm font-semibold py-2.5 px-6 rounded-2xl transition-all">
                    বাতিল
                </button>
                <button type="submit" class="bg-warning hover:opacity-95 hover:scale-105 active:scale-95 text-white text-sm font-semibold py-2.5 px-6 rounded-2xl transition-all shadow-soft">
                    বাতিল করুন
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
