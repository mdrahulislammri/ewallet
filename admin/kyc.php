<?php
// admin/kyc.php - KYC Verification Management Page
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Require admin access
require_admin($pdo);

$errors = [];
$success = '';

// Get status filter
$status_filter = $_GET['status'] ?? 'Pending';
if (!in_array($status_filter, ['Pending', 'Approved', 'Rejected'])) {
    $status_filter = 'Pending';
}

// Handle KYC approval or rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $errors[] = "CSRF ভেরিফিকেশন ব্যর্থ হয়েছে। আবার চেষ্টা করুন।";
    } else {
        $action = $_POST['action'] ?? '';
        $kyc_id = (int)($_POST['id'] ?? 0);

        if ($action === 'approve') {
            try {
                // Fetch user_id for notification
                $ust = $pdo->prepare("SELECT user_id FROM kyc_submissions WHERE id = ? LIMIT 1");
                $ust->execute([$kyc_id]);
                $sub_user_id = $ust->fetchColumn();

                $stmt = $pdo->prepare("UPDATE kyc_submissions SET status = 'Approved', admin_feedback = NULL WHERE id = ?");
                $stmt->execute([$kyc_id]);

                if ($sub_user_id) {
                    create_notification($pdo, $sub_user_id, 'KYC ভেরিফিকেশন অনুমোদিত', 'আপনার KYC ভেরিফিকেশন আবেদনটি সফলভাবে অনুমোদিত হয়েছে। এখন আপনি অ্যাকাউন্ট থেকে লেনদেন করতে পারবেন।');
                }
                
                set_flash_message('success', "KYC ভেরিফিকেশন আবেদনটি সফলভাবে অনুমোদিত হয়েছে।");
                header("Location: kyc.php?status=" . urlencode($status_filter));
                exit;
            } catch (PDOException $e) {
                $errors[] = "আবেদনটি অনুমোদন করতে ত্রুটি হয়েছে: " . $e->getMessage();
            }
        } elseif ($action === 'reject') {
            $feedback = trim($_POST['feedback'] ?? '');
            if (empty($feedback)) {
                $errors[] = "বাতিল করার জন্য কারণ/ফিডব্যাক প্রদান করা আবশ্যক।";
            } else {
                try {
                    // Fetch user_id for notification
                    $ust = $pdo->prepare("SELECT user_id FROM kyc_submissions WHERE id = ? LIMIT 1");
                    $ust->execute([$kyc_id]);
                    $sub_user_id = $ust->fetchColumn();

                    $stmt = $pdo->prepare("UPDATE kyc_submissions SET status = 'Rejected', admin_feedback = ? WHERE id = ?");
                    $stmt->execute([$feedback, $kyc_id]);

                    if ($sub_user_id) {
                        create_notification($pdo, $sub_user_id, 'KYC ভেরিফিকেশন প্রত্যাখ্যান', 'আপনার KYC ভেরিফিকেশন আবেদনটি প্রত্যাখ্যান করা হয়েছে। কারণ: ' . $feedback);
                    }
                    
                    set_flash_message('success', "KYC ভেরিফিকেশন আবেদনটি বাতিল করা হয়েছে।");
                    header("Location: kyc.php?status=" . urlencode($status_filter));
                    exit;
                } catch (PDOException $e) {
                    $errors[] = "আবেদনটি বাতিল করতে ত্রুটি হয়েছে: " . $e->getMessage();
                }
            }
        }
    }
}

// Fetch KYC requests based on status
try {
    $stmt = $pdo->prepare("
        SELECT k.*, u.username, u.email, u.full_name as user_full_name
        FROM kyc_submissions k
        JOIN users u ON k.user_id = u.id
        WHERE k.status = ?
        ORDER BY k.created_at DESC
    ");
    $stmt->execute([$status_filter]);
    $kyc_requests = $stmt->fetchAll();
} catch (PDOException $e) {
    die("ডাটাবেজ ত্রুটি: " . $e->getMessage());
}

// Include admin header
require_once __DIR__ . '/includes/header.php';
?>

<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white to-slate-400">KYC যাচাইকরণ (KYC Verification)</h2>
        <p class="text-sm text-slate-400 mt-1">গ্রাহকদের প্রেরিত জাতীয় পরিচয়পত্র/পাসপোর্ট তথ্য যাচাই করে অনুমোদন বা বাতিল করুন।</p>
    </div>
</div>

<!-- Status Filter Tabs -->
<div class="flex gap-2 mb-8 bg-white/5 border border-white/10 p-1.5 rounded-2xl w-fit">
    <a href="kyc?status=Pending" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Pending' ? 'bg-gradient-to-r from-violet-600 to-indigo-700 text-white shadow-soft' : 'text-muted-foreground hover:text-foreground' ?>">
        পেন্ডিং (Pending)
    </a>
    <a href="kyc?status=Approved" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Approved' ? 'bg-success/20 text-success border border-success/10' : 'text-muted-foreground hover:text-foreground' ?>">
        অনুমোদিত (Approved)
    </a>
    <a href="kyc?status=Rejected" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Rejected' ? 'bg-warning/20 text-warning border border-warning/10' : 'text-muted-foreground hover:text-foreground' ?>">
        বাতিলকৃত (Rejected)
    </a>
</div>

<!-- KYC Requests Table Card -->
<div class="rounded-2xl border bg-card shadow-soft overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-white/10 text-muted-foreground text-xs font-bold uppercase tracking-wider">
                    <th class="px-6 py-4">গ্রাহক</th>
                    <th class="px-6 py-4">মোবাইল ও ঠিকানা</th>
                    <th class="px-6 py-4">ডকুমেণ্ট টাইপ ও নম্বর</th>
                    <th class="px-6 py-4">ডকুমেন্টের ছবি (NID Images)</th>
                    <th class="px-6 py-4">তারিখ</th>
                    <?php if ($status_filter === 'Pending'): ?>
                        <th class="px-6 py-4 text-center">অ্যাকশন</th>
                    <?php else: ?>
                        <th class="px-6 py-4">ফিডব্যাক / স্ট্যাটাস</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/5 text-sm">
                <?php if (empty($kyc_requests)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-muted-foreground">কোনো আবেদন পাওয়া যায়নি।</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($kyc_requests as $k): ?>
                        <tr class="hover:bg-white/5 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-foreground"><?php echo esc($k['full_name']); ?></div>
                                <div class="text-xs text-muted-foreground">@<?php echo esc($k['username']); ?></div>
                                <div class="text-xs text-muted-foreground"><?php echo esc($k['email']); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-foreground"><?php echo esc($k['phone']); ?></div>
                                <div class="text-xs text-muted-foreground max-w-xs truncate" title="<?php echo esc($k['address']); ?>"><?php echo esc($k['address']); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-white/10 text-foreground">
                                    <?php echo esc($k['document_type']); ?>
                                </span>
                                <div class="mt-1.5 font-mono font-bold text-primary"><?php echo esc($k['document_number']); ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2.5">
                                    <?php
                                    $front_path = '/' . $k['front_image'];
                                    $back_path = '/' . $k['back_image'];
                                    ?>
                                    <button onclick="openImageModal('<?php echo $front_path; ?>')" class="relative h-12 w-20 rounded-lg overflow-hidden border border-white/10 hover:border-primary/60 transition-colors group">
                                        <img src="<?php echo $front_path; ?>" class="h-full w-full object-cover" alt="Front">
                                        <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                            <i data-lucide="eye" class="h-4 w-4 text-white"></i>
                                        </div>
                                    </button>
                                    <button onclick="openImageModal('<?php echo $back_path; ?>')" class="relative h-12 w-20 rounded-lg overflow-hidden border border-white/10 hover:border-primary/60 transition-colors group">
                                        <img src="<?php echo $back_path; ?>" class="h-full w-full object-cover" alt="Back">
                                        <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                            <i data-lucide="eye" class="h-4 w-4 text-white"></i>
                                        </div>
                                    </button>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-xs text-muted-foreground"><?php echo date('d/m/Y H:i', strtotime($k['created_at'])); ?></td>
                            <?php if ($status_filter === 'Pending'): ?>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex gap-2 justify-center">
                                        <button onclick="openApproveModal(<?php echo $k['id']; ?>, '<?php echo esc($k['username']); ?>')" class="bg-success/10 hover:bg-success/20 text-success border border-success/20 hover:scale-105 active:scale-95 text-xs font-semibold py-1.5 px-3 rounded-xl transition-all">
                                            অনুমোদন
                                        </button>
                                        <button onclick="openRejectModal(<?php echo $k['id']; ?>, '<?php echo esc($k['username']); ?>')" class="bg-warning/10 hover:bg-warning/20 text-warning border border-warning/20 hover:scale-105 active:scale-95 text-xs font-semibold py-1.5 px-3 rounded-xl transition-all">
                                            বাতিল
                                        </button>
                                    </div>
                                </td>
                            <?php else: ?>
                                <td class="px-6 py-4 text-xs text-muted-foreground italic max-w-xs truncate" title="<?php echo esc($k['admin_feedback'] ?: 'N/A'); ?>">
                                    <?php echo !empty($k['admin_feedback']) ? esc($k['admin_feedback']) : 'N/A'; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Image View Modal -->
<div id="image-modal" class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/90 hidden px-4">
    <div class="relative max-w-3xl max-h-[85vh]">
        <button onclick="closeImageModal()" class="absolute -top-12 right-0 h-10 w-10 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center">
            <i data-lucide="x" class="h-6 w-6"></i>
        </button>
        <img id="modal-img" src="" class="rounded-2xl max-w-full max-h-[80vh] object-contain shadow-2xl border border-white/10" alt="Document Preview">
    </div>
</div>

<!-- Approve Confirmation Modal -->
<div id="approve-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm hidden px-4">
    <div class="bg-card border border-white/10 shadow-glow shadow-primary/5 rounded-3xl w-full max-w-md p-6 relative overflow-hidden animate-scale-in">
        <h3 class="font-bold text-base flex items-center gap-2 mb-4 text-success">
            <i data-lucide="check-circle" class="h-5 w-5"></i>
            <span>KYC আবেদন অনুমোদন</span>
        </h3>
        <p class="text-sm text-muted-foreground">আপনি কি নিশ্চিত যে আপনি গ্রাহক <span id="approve-username" class="font-bold text-foreground"></span>-এর KYC আবেদনটি অনুমোদন করতে চান?</p>
        
        <form method="POST" class="mt-6 flex gap-2 justify-end">
            <?php csrf_input(); ?>
            <input type="hidden" name="action" value="approve">
            <input type="hidden" id="approve-id" name="id" value="">
            <button type="button" onclick="closeApproveModal()" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-white/5 hover:bg-white/10 border border-white/5 hover:scale-105 active:scale-95 text-white transition-all">
                বাতিল করুন
            </button>
            <button type="submit" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-success hover:opacity-95 hover:scale-105 active:scale-95 text-white shadow-soft transition-all">
                হ্যাঁ, অনুমোদন করুন
            </button>
        </form>
    </div>
</div>

<!-- Reject Confirmation Modal -->
<div id="reject-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm hidden px-4">
    <div class="bg-card border border-white/10 shadow-glow shadow-primary/5 rounded-3xl w-full max-w-md p-6 relative overflow-hidden animate-scale-in">
        <h3 class="font-bold text-base flex items-center gap-2 mb-4 text-warning">
            <i data-lucide="x-circle" class="h-5 w-5"></i>
            <span>KYC আবেদন বাতিল</span>
        </h3>
        <p class="text-sm text-muted-foreground">গ্রাহক <span id="reject-username" class="font-bold text-foreground"></span>-এর KYC আবেদনটি বাতিল করার কারণ লিখুন:</p>
        
        <form method="POST" class="mt-4 space-y-4">
            <?php csrf_input(); ?>
            <input type="hidden" name="action" value="reject">
            <input type="hidden" id="reject-id" name="id" value="">
            <div>
                <textarea name="feedback" rows="3" required class="w-full rounded-2xl bg-white/5 border border-white/10 px-4 py-3 text-sm text-foreground focus:outline-none focus:border-warning/60 placeholder-muted-foreground transition-all" placeholder="বাতিল করার কারণ লিখুন (যেমন: ঝাপসা ছবি, ভুয়া তথ্য ইত্যাদি)"></textarea>
            </div>
            <div class="flex gap-2 justify-end">
                <button type="button" onclick="closeRejectModal()" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-white/5 hover:bg-white/10 border border-white/5 hover:scale-105 active:scale-95 text-white transition-all">
                    বন্ধ করুন
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-warning hover:opacity-95 hover:scale-105 active:scale-95 text-white shadow-soft transition-all">
                    হ্যাঁ, বাতিল করুন
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Image Preview Modal functions
    function openImageModal(src) {
        const modal = document.getElementById('image-modal');
        const img = document.getElementById('modal-img');
        img.src = src;
        modal.classList.remove('hidden');
    }
    function closeImageModal() {
        document.getElementById('image-modal').classList.add('hidden');
    }

    // Approve Modal functions
    function openApproveModal(id, username) {
        document.getElementById('approve-id').value = id;
        document.getElementById('approve-username').innerText = '@' + username;
        document.getElementById('approve-modal').classList.remove('hidden');
    }
    function closeApproveModal() {
        document.getElementById('approve-modal').classList.add('hidden');
    }

    // Reject Modal functions
    function openRejectModal(id, username) {
        document.getElementById('reject-id').value = id;
        document.getElementById('reject-username').innerText = '@' + username;
        document.getElementById('reject-modal').classList.remove('hidden');
    }
    function closeRejectModal() {
        document.getElementById('reject-modal').classList.add('hidden');
    }
</script>

<?php
// Include admin footer
require_once __DIR__ . '/includes/footer.php';
// Render Toast Notifications
render_toasts($errors, $success);
?>
