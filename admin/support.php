<?php
// admin/support.php - Manage Support Tickets
require_once __DIR__ . '/includes/header.php';

$status_filter = trim($_GET['status'] ?? 'Pending');
$errors = [];
$success = '';

// Handle POST: Reply to support request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply_ticket') {
    if (!verify_csrf_token()) {
        $errors[] = "CSRF ভেরিফিকেশন ব্যর্থ হয়েছে।";
    } else {
        $ticket_id = (int)($_POST['ticket_id'] ?? 0);
        $reply_text = trim($_POST['reply_text'] ?? '');
        $new_status = trim($_POST['status'] ?? 'Answered'); // 'Answered' or 'Closed'

        if (empty($reply_text)) {
            $errors[] = "উত্তর/রিপ্লাই বার্তা প্রদান করা আবশ্যক।";
        }

        // Check if ticket exists
        $stmt = $pdo->prepare("SELECT * FROM user_requests WHERE id = ?");
        $stmt->execute([$ticket_id]);
        $ticket = $stmt->fetch();

        if (!$ticket) {
            $errors[] = "সাপোর্ট টিকিটটি খুঁজে পাওয়া যায়নি।";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE user_requests SET admin_reply = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$reply_text, $new_status, $ticket_id]);
                $success = "টিকিটের উত্তর সফলভাবে পাঠানো হয়েছে!";
            } catch (PDOException $e) {
                $errors[] = "উত্তর সংরক্ষণ করতে ত্রুটি: " . $e->getMessage();
            }
        }
    }
}

// Fetch Support Tickets
try {
    $query_str = "SELECT ur.*, u.username, u.full_name FROM user_requests ur JOIN users u ON ur.user_id = u.id";
    $params = [];
    
    if ($status_filter !== '') {
        $query_str .= " WHERE ur.status = ?";
        $params[] = $status_filter;
    }
    
    $query_str .= " ORDER BY ur.id DESC";
    $stmt = $pdo->prepare($query_str);
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    die("ডাটাবেজ কুয়েরি ত্রুটি: " . $e->getMessage());
}
?>

<!-- Header -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white to-slate-400">সাপোর্ট টিকিট ও বার্তা</h2>
        <p class="text-sm text-slate-400 mt-1">গ্রাহকদের উত্থাপিত সাপোর্ট টিকিটগুলো পড়ে উত্তর দিন অথবা টিকিট বন্ধ করুন।</p>
    </div>
</div>



<?php if ($success !== ''): ?>
    <div class="mb-6 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm">
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<!-- Status Filter Tabs -->
<div class="flex gap-2 mb-8 bg-white/5 border border-white/10 p-1.5 rounded-2xl w-fit">
    <a href="support?status=Pending" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Pending' ? 'bg-gradient-to-r from-violet-600 to-indigo-700 text-white shadow-soft' : 'text-muted-foreground hover:text-foreground' ?>">
        পেন্ডিং (Pending)
    </a>
    <a href="support?status=Answered" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Answered' ? 'bg-success/20 text-success border border-success/10' : 'text-muted-foreground hover:text-foreground' ?>">
        উত্তর দেওয়া (Answered)
    </a>
    <a href="support?status=Closed" class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-all <?php echo $status_filter === 'Closed' ? 'bg-white/5 border border-white/10 text-muted-foreground' : 'text-muted-foreground hover:text-foreground' ?>">
        বন্ধকৃত (Closed)
    </a>
</div>

<!-- Tickets List -->
<div class="space-y-6 mb-8">
    <?php if (empty($tickets)): ?>
        <div class="rounded-2xl border bg-card p-10 text-center text-muted-foreground shadow-soft">কোনো সাপোর্ট টিকিট পাওয়া যায়নি।</div>
    <?php else: ?>
        <?php foreach ($tickets as $t): ?>
            <div class="rounded-2xl border bg-card p-6 shadow-soft hover:border-white/10 transition-all duration-300">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-white/10 pb-4 mb-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] uppercase font-bold tracking-wider <?php echo $t['status'] === 'Pending' ? 'bg-warning/15 text-warning border border-warning/10' : ($t['status'] === 'Answered' ? 'bg-success/15 text-success border border-success/10' : 'bg-white/10 text-muted-foreground border border-white/5') ?>">
                                <?php echo esc($t['status']); ?>
                            </span>
                            <h4 class="font-bold text-foreground text-base"><?php echo esc($t['subject']); ?></h4>
                        </div>
                        <p class="text-xs text-muted-foreground mt-1">প্রেরক: <?php echo esc($t['full_name']); ?> (@<?php echo esc($t['username']); ?>) · তারিখ: <?php echo date('d/m/Y H:i', strtotime($t['created_at'])); ?></p>
                    </div>
                    <?php if ($t['status'] === 'Pending'): ?>
                        <button onclick="openReplySection(<?php echo $t['id']; ?>)" class="bg-primary/10 hover:bg-primary/20 text-primary border border-primary/20 hover:scale-105 active:scale-95 text-xs font-semibold py-2 px-4 rounded-xl transition-all flex items-center gap-1.5 self-start md:self-auto shadow-soft">
                            <i data-lucide="corner-up-left" class="h-3.5 w-3.5"></i>
                            <span>উত্তর দিন</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Ticket Message -->
                <div class="text-sm text-foreground bg-white/5 border border-white/10 rounded-2xl p-4 mb-4 whitespace-pre-line leading-relaxed">
                    <?php echo esc($t['message']); ?>
                </div>

                <!-- Admin Reply (If exists) -->
                <?php if (!empty($t['admin_reply'])): ?>
                    <div class="border-l-4 border-success pl-4 py-2 mt-4">
                        <p class="text-[10px] font-bold text-success uppercase tracking-widest">অ্যাডমিন উত্তর:</p>
                        <p class="text-sm text-muted-foreground mt-1 whitespace-pre-line leading-relaxed"><?php echo esc($t['admin_reply']); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Collapsible Reply Form -->
                <div id="reply-form-<?php echo $t['id']; ?>" class="hidden mt-4 pt-4 border-t border-white/10">
                    <form method="POST" class="space-y-4">
                        <?php csrf_input(); ?>
                        <input type="hidden" name="action" value="reply_ticket">
                        <input type="hidden" name="ticket_id" value="<?php echo $t['id']; ?>">
                        
                        <div>
                            <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">আপনার উত্তর বার্তা</label>
                            <textarea name="reply_text" required placeholder="গ্রাহককে প্রদানের জন্য উত্তরটি লিখুন..." class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors h-24 resize-none"></textarea>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-2">
                                <label class="text-xs font-bold text-muted-foreground uppercase tracking-wider">উত্তর প্রদানের পর অবস্থা (Status):</label>
                                <select name="status" class="bg-card border border-white/10 rounded-xl px-3 py-1.5 text-xs text-foreground focus:outline-none focus:border-primary/60 [&>option]:bg-card [&>option]:text-foreground">
                                    <option value="Answered">Answered</option>
                                    <option value="Closed">Closed</option>
                                </select>
                            </div>
                            <div class="flex gap-2 justify-end">
                                <button type="button" onclick="closeReplySection(<?php echo $t['id']; ?>)" class="bg-white/5 hover:bg-white/10 border border-white/5 hover:scale-105 active:scale-95 text-white text-xs font-semibold py-2 px-4 rounded-xl transition-all">
                                    বাতিল
                                </button>
                                <button type="submit" class="bg-gradient-to-br from-violet-600 to-indigo-700 hover:opacity-95 hover:scale-105 active:scale-95 text-white text-xs font-semibold py-2 px-4 rounded-xl transition-all shadow-soft">
                                    উত্তর পাঠান
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
    function openReplySection(id) {
        document.getElementById('reply-form-' + id).classList.remove('hidden');
    }

    function closeReplySection(id) {
        document.getElementById('reply-form-' + id).classList.add('hidden');
    }
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

<?php render_toasts($errors, $success); ?>
