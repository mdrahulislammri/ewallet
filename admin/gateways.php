<?php
// admin/gateways.php - Manage Payment Gateways
require_once __DIR__ . '/includes/header.php';

$errors = [];
$success = '';

// Handle POST: Update Gateway Settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_gateway') {
    if (!verify_csrf_token()) {
        $errors[] = "CSRF ভেরিফিকেশন ব্যর্থ হয়েছে।";
    } else {
        $gateway_id = (int)($_POST['gateway_id'] ?? 0);
        $account_number = trim($_POST['account_number'] ?? '');
        $min_limit = (float)($_POST['min_limit'] ?? 0.00);
        $max_limit = (float)($_POST['max_limit'] ?? 0.00);
        $charge_percent = (float)($_POST['charge_percent'] ?? 0.00);
        $charge_fixed = (float)($_POST['charge_fixed'] ?? 0.00);
        $instructions = trim($_POST['instructions'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');

        if (empty($account_number)) {
            $errors[] = "ওয়ালেট/এজেন্ট নম্বরটি আবশ্যক।";
        }
        if ($min_limit < 0 || $max_limit < 0) {
            $errors[] = "লিমিট শূন্যের চেয়ে কম হতে পারবে না।";
        }
        if ($min_limit > $max_limit) {
            $errors[] = "সর্বনিম্ন লিমিট সর্বোচ্চ লিমিটের চেয়ে বেশি হতে পারবে না।";
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("UPDATE gateways SET account_number = ?, min_limit = ?, max_limit = ?, charge_percent = ?, charge_fixed = ?, instructions = ?, status = ? WHERE id = ?");
                $stmt->execute([
                    $account_number,
                    $min_limit,
                    $max_limit,
                    $charge_percent,
                    $charge_fixed,
                    $instructions,
                    $status,
                    $gateway_id
                ]);
                $success = "গেটওয়ে সেটিংস সফলভাবে আপডেট করা হয়েছে!";
            } catch (PDOException $e) {
                $errors[] = "ডাটাবেজ আপডেট ত্রুটি: " . $e->getMessage();
            }
        }
    }
}

// Fetch all Gateways
try {
    $stmt = $pdo->query("SELECT * FROM gateways ORDER BY id ASC");
    $gateways = $stmt->fetchAll();
} catch (PDOException $e) {
    die("ডাটাবেজ কুয়েরি ত্রুটি: " . $e->getMessage());
}
?>

<!-- Header -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white to-slate-400">পেমেন্ট গেটওয়ে সেটিংস</h2>
        <p class="text-sm text-slate-400 mt-1">গ্রাহকদের ডিপোজিট এবং উইথড্রয়াল গেটওয়ে চার্জ, লিমিট এবং ওয়ালেট নম্বর পরিচালনা করুন।</p>
    </div>
</div>



<?php if ($success !== ''): ?>
    <div class="mb-6 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm">
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<!-- Gateways Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
    <?php foreach ($gateways as $g): ?>
        <div class="rounded-2xl border bg-card p-6 flex flex-col justify-between hover:scale-[1.01] transition-all shadow-soft duration-300">
            <div>
                <div class="flex items-center justify-between gap-4 mb-6">
                    <div class="flex items-center gap-3">
                        <div class="h-12 w-12 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-center p-2">
                            <!-- Show generic name / simple icon placeholder as image is local -->
                            <i data-lucide="wallet" class="h-6 w-6 text-primary"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-base text-foreground"><?php echo esc($g['name']); ?></h3>
                            <span class="text-[10px] uppercase font-bold tracking-widest px-2 py-0.5 rounded-full bg-white/5 text-muted-foreground border border-white/5"><?php echo esc($g['currency']); ?></span>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold <?php echo $g['status'] === 'Active' ? 'bg-success/15 text-success border border-success/10' : 'bg-rose-500/15 text-rose-400 border border-rose-500/10' ?>">
                        <span class="h-1.5 w-1.5 rounded-full <?php echo $g['status'] === 'Active' ? 'bg-success' : 'bg-rose-500' ?>"></span>
                        <?php echo esc($g['status']); ?>
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-y-4 gap-x-2 text-sm border-t border-white/10 pt-4 mb-6">
                    <div>
                        <p class="text-xs text-muted-foreground">এজেন্ট/ব্যক্তিগত নম্বর</p>
                        <p class="font-mono font-bold text-foreground mt-1"><?php echo esc($g['account_number']); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">কনভার্সন রেট</p>
                        <p class="font-bold text-foreground mt-1">1 USD = <?php echo number_format($g['rate'], 2); ?> BDT</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">সর্বনিম্ন / সর্বোচ্চ লিমিট</p>
                        <p class="font-bold text-foreground mt-1">৳<?php echo number_format($g['min_limit'], 0); ?> - ৳<?php echo number_format($g['max_limit'], 0); ?></p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">সার্ভিস চার্জ (ফি)</p>
                        <p class="font-bold text-foreground mt-1"><?php echo $g['charge_percent']; ?>% + ৳<?php echo number_format($g['charge_fixed'], 2); ?></p>
                    </div>
                </div>

                <div class="bg-white/5 border border-white/10 rounded-2xl p-4 mb-6">
                    <p class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1.5">গ্রাহক নির্দেশাবলী (Instructions)</p>
                    <p class="text-xs text-foreground leading-relaxed"><?php echo !empty($g['instructions']) ? nl2br(esc($g['instructions'])) : 'কোনো নির্দেশাবলী দেওয়া নেই।'; ?></p>
                </div>
            </div>

            <button onclick="openGatewayModal(<?php echo htmlspecialchars(json_encode($g)); ?>)" class="w-full bg-primary/10 hover:bg-primary/20 text-primary border border-primary/20 hover:scale-[1.02] active:scale-[0.98] text-sm font-semibold py-3 px-6 rounded-2xl transition-all flex items-center justify-center gap-2 shadow-soft">
                <i data-lucide="settings" class="h-4 w-4"></i>
                <span>গেটওয়ে এডিট করুন</span>
            </button>
        </div>
    <?php endforeach; ?>
</div>

<!-- Edit Gateway Modal -->
<div id="edit-gateway-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm hidden px-4">
    <div class="bg-card border border-white/10 shadow-glow shadow-primary/5 rounded-3xl w-full max-w-lg p-6 relative overflow-hidden animate-scale-in">
        <div class="flex items-center justify-between mb-6 border-b border-white/10 pb-4">
            <h3 class="font-bold text-base flex items-center gap-2">
                <i data-lucide="sliders" class="h-5 w-5 text-primary"></i>
                <span>গেটওয়ে প্যারামিটার এডিট</span>
            </h3>
            <button onclick="closeGatewayModal()" class="text-muted-foreground hover:text-foreground transition-colors">
                <i data-lucide="x" class="h-6 w-6"></i>
            </button>
        </div>

        <form method="POST" class="space-y-4">
            <?php csrf_input(); ?>
            <input type="hidden" name="action" value="update_gateway">
            <input type="hidden" name="gateway_id" id="modal-gateway-id">

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">গেটওয়ে নাম</label>
                    <input type="text" id="modal-gateway-name" disabled class="w-full bg-white/5 border border-white/5 rounded-2xl px-4 py-3 text-sm text-muted-foreground cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">নম্বর (ব্যক্তিগত/এজেন্ট)</label>
                    <input type="text" name="account_number" id="modal-gateway-number" required class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">সর্বনিম্ন লিমিট (BDT)</label>
                    <input type="number" step="0.01" name="min_limit" id="modal-gateway-min" required class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors">
                </div>
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">সর্বোচ্চ লিমিট (BDT)</label>
                    <input type="number" step="0.01" name="max_limit" id="modal-gateway-max" required class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">ফি পারসেন্ট (%)</label>
                    <input type="number" step="0.01" name="charge_percent" id="modal-gateway-percent" required class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors">
                </div>
                <div>
                    <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">স্থির ফি (BDT)</label>
                    <input type="number" step="0.01" name="charge_fixed" id="modal-gateway-fixed" required class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">নির্দেশাবলী (Instructions)</label>
                <textarea name="instructions" id="modal-gateway-instructions" class="w-full bg-white/5 border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors h-20 resize-none"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">অবস্থা (Status)</label>
                <select name="status" id="modal-gateway-status" class="w-full bg-card border border-white/10 rounded-2xl px-4 py-3 text-sm text-foreground focus:outline-none focus:border-primary/60 transition-colors [&>option]:bg-card [&>option]:text-foreground">
                    <option value="Active">Active</option>
                    <option value="Deactive">Deactive</option>
                </select>
            </div>

            <div class="flex gap-2 justify-end mt-6 pt-4 border-t border-white/10">
                <button type="button" onclick="closeGatewayModal()" class="bg-white/5 hover:bg-white/10 border border-white/5 hover:scale-105 active:scale-95 text-white text-sm font-semibold py-2.5 px-6 rounded-2xl transition-all">
                    বাতিল
                </button>
                <button type="submit" class="bg-gradient-to-br from-violet-600 to-indigo-700 hover:opacity-95 hover:scale-[1.02] active:scale-[0.98] text-white text-sm font-semibold py-2.5 px-6 rounded-2xl transition-all shadow-soft">
                    সংরক্ষণ করুন
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openGatewayModal(g) {
        document.getElementById('modal-gateway-id').value = g.id;
        document.getElementById('modal-gateway-name').value = g.name;
        document.getElementById('modal-gateway-number').value = g.account_number;
        document.getElementById('modal-gateway-min').value = parseFloat(g.min_limit);
        document.getElementById('modal-gateway-max').value = parseFloat(g.max_limit);
        document.getElementById('modal-gateway-percent').value = parseFloat(g.charge_percent);
        document.getElementById('modal-gateway-fixed').value = parseFloat(g.charge_fixed);
        document.getElementById('modal-gateway-instructions').value = g.instructions;
        document.getElementById('modal-gateway-status').value = g.status;
        
        document.getElementById('edit-gateway-modal').classList.remove('hidden');
    }

    function closeGatewayModal() {
        document.getElementById('edit-gateway-modal').classList.add('hidden');
    }
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

<?php render_toasts($errors, $success); ?>
