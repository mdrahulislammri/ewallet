<?php
// admin/settings.php — Admin: System Settings (Telegram Bot, etc.)
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
$_telegram_helper = __DIR__ . '/includes/telegram_helper.php';
if (!file_exists($_telegram_helper)) $_telegram_helper = dirname(__DIR__) . '/includes/telegram_helper.php';
if (file_exists($_telegram_helper)) require_once $_telegram_helper;
require_admin($pdo);

// Auto-create settings table if it doesn't exist yet
$pdo->exec("CREATE TABLE IF NOT EXISTS settings (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    setting_key   VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
    ('telegram_bot_token', ''),
    ('telegram_chat_id',   ''),
    ('telegram_enabled',   '0')");

$success_msg = '';
$error_msg   = '';

// ─── Save settings ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $token   = trim($_POST['telegram_bot_token'] ?? '');
    $chat_id = trim($_POST['telegram_chat_id']   ?? '');
    $enabled = isset($_POST['telegram_enabled']) ? '1' : '0';

    try {
        $st = $pdo->prepare("INSERT INTO settings (setting_key, setting_value)
                              VALUES (?, ?)
                              ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $st->execute(['telegram_bot_token', $token]);
        $st->execute(['telegram_chat_id',   $chat_id]);
        $st->execute(['telegram_enabled',   $enabled]);
        
        // Dynamically set Telegram Webhook
        if ($enabled === '1' && !empty($token)) {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
            $dir = str_replace('\\', '/', dirname($_SERVER['PHP_SELF']));
            if ($dir === '/') $dir = '';
            $webhook_url = $protocol . $_SERVER['HTTP_HOST'] . $dir . '/bot_webhook.php';
            
            $set_webhook_api = "https://api.telegram.org/bot{$token}/setWebhook?url=" . urlencode($webhook_url);
            $ch = curl_init($set_webhook_api);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $wh_res_json = curl_exec($ch);
            curl_close($ch);
            
            $wh_res = json_decode($wh_res_json, true);
            if (isset($wh_res['ok']) && $wh_res['ok']) {
                $success_msg = 'Settings saved and Telegram Webhook registered successfully!';
            } else {
                $success_msg = 'Settings saved, but Webhook registration failed: ' . ($wh_res['description'] ?? 'Unknown error');
            }
        } else {
            $success_msg = 'Settings saved successfully.';
        }
    } catch (PDOException $e) {
        $error_msg = 'Database error: ' . $e->getMessage();
    }
}

// ─── Test Telegram ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_telegram'])) {
    // Temporarily save first
    $token   = trim($_POST['telegram_bot_token'] ?? '');
    $chat_id = trim($_POST['telegram_chat_id']   ?? '');
    try {
        $st = $pdo->prepare("INSERT INTO settings (setting_key, setting_value)
                              VALUES (?, ?)
                              ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $st->execute(['telegram_bot_token', $token]);
        $st->execute(['telegram_chat_id',   $chat_id]);
        $st->execute(['telegram_enabled',   '1']);
    } catch (PDOException $e) {}

    $sent = send_telegram_message("✅ <b>E-Wallet Admin</b>\n\nTelegram bot is connected and working correctly!");
    $success_msg = $sent ? '✅ Test message sent to Telegram!' : '❌ Failed to send. Check token and chat ID.';
}

// ─── Change Password ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_pw = $_POST['current_password'] ?? '';
    $new_pw     = $_POST['new_password'] ?? '';
    $confirm_pw = $_POST['confirm_password'] ?? '';

    if (empty($current_pw) || empty($new_pw) || empty($confirm_pw)) {
        $error_msg = 'সবগুলো ক্ষেত্র পূরণ করা আবশ্যক।';
    } else if ($new_pw !== $confirm_pw) {
        $error_msg = 'নতুন পাসওয়ার্ড এবং নিশ্চিত পাসওয়ার্ড মেলেনি।';
    } else if (strlen($new_pw) < 6) {
        $error_msg = 'নতুন পাসওয়ার্ড অবশ্যই কমপক্ষে ৬ অক্ষরের হতে হবে।';
    } else {
        try {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$admin_user['id']]);
            $hashed_pw = $stmt->fetchColumn();

            if ($hashed_pw && password_verify($current_pw, $hashed_pw)) {
                // Update password
                $new_hashed = password_hash($new_pw, PASSWORD_DEFAULT);
                $up = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $up->execute([$new_hashed, $admin_user['id']]);
                $success_msg = 'পাসওয়ার্ড সফলভাবে পরিবর্তন করা হয়েছে।';
            } else {
                $error_msg = 'বর্তমান পাসওয়ার্ডটি সঠিক নয়।';
            }
        } catch (PDOException $e) {
            $error_msg = 'ডাটাবেজ ত্রুটি: ' . $e->getMessage();
        }
    }
}

// ─── Load current settings ────────────────────────────────────────────────────
function load_setting(PDO $pdo, string $key, string $default = ''): string {
    try {
        $st = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        $st->execute([$key]);
        $val = $st->fetchColumn();
        return ($val !== false) ? $val : $default;
    } catch (PDOException $e) { return $default; }
}

$tg_token   = load_setting($pdo, 'telegram_bot_token');
$tg_chat_id = load_setting($pdo, 'telegram_chat_id');
$tg_enabled = load_setting($pdo, 'telegram_enabled', '0');

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-6 max-w-2xl mx-auto space-y-6">

  <!-- Page title -->
  <div class="flex items-center gap-3 mb-2">
    <div class="h-9 w-9 rounded-xl flex items-center justify-center text-white shadow-soft" style="background: var(--brand);">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
      </svg>
    </div>
    <div>
      <h1 class="text-xl font-bold text-foreground">System Settings</h1>
      <p class="text-xs text-muted-foreground">Configure Telegram bot and other system options</p>
    </div>
  </div>

  <?php if ($success_msg): ?>
  <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 px-4 py-3 text-sm font-medium">
    <?= htmlspecialchars($success_msg) ?>
  </div>
  <?php endif; ?>

  <?php if ($error_msg): ?>
  <div class="rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 px-4 py-3 text-sm font-medium">
    <?= htmlspecialchars($error_msg) ?>
  </div>
  <?php endif; ?>

  <!-- Telegram Bot Settings Card -->
  <form method="POST" class="rounded-2xl border bg-card p-6 shadow-soft space-y-5">
    <div class="flex items-center gap-3 pb-4 border-b border-white/10">
      <div class="h-9 w-9 rounded-xl flex items-center justify-center shadow-soft" style="background:linear-gradient(135deg,#229ED9,#1a7aab)">
        <!-- Telegram plane icon -->
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="currentColor">
          <path d="M11.944 0A12 12 0 1 0 12 24 12 12 0 0 0 11.944 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>
        </svg>
      </div>
      <div>
        <h2 class="font-bold text-base text-foreground">Telegram Bot</h2>
        <p class="text-xs text-muted-foreground">Send notifications to Telegram when deposits, withdrawals, or KYC events happen</p>
      </div>

      <!-- Enable toggle -->
      <div class="ml-auto flex items-center gap-2">
        <span class="text-xs text-muted-foreground font-medium">Enable</span>
        <label class="relative inline-flex items-center cursor-pointer">
          <input type="checkbox" name="telegram_enabled" id="telegram_enabled"
                 <?= $tg_enabled === '1' ? 'checked' : '' ?>
                 class="sr-only peer">
          <div class="w-11 h-6 bg-white/5 border border-white/10 peer-focus:outline-none rounded-full peer
                      peer-checked:after:translate-x-full peer-checked:after:border-white
                      after:content-[''] after:absolute after:top-[2px] after:left-[2px]
                      after:bg-white after:border-gray-300 after:border after:rounded-full
                      after:h-5 after:w-5 after:transition-all
                      peer-checked:bg-success"></div>
        </label>
      </div>
    </div>

    <!-- Bot Token -->
    <div class="space-y-1.5">
      <label for="telegram_bot_token" class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">
        Bot Token
        <a href="https://t.me/BotFather" target="_blank" class="ml-2 text-xs text-primary hover:underline">Get from @BotFather</a>
      </label>
      <input type="text"
             id="telegram_bot_token"
             name="telegram_bot_token"
             value="<?= htmlspecialchars($tg_token) ?>"
             placeholder="123456789:ABCDEfghIJKLmnop..."
             autocomplete="off"
             class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-foreground text-sm
                    placeholder-muted-foreground focus:outline-none focus:border-primary/60 transition">
      <p class="text-[10px] text-muted-foreground">Format: <code class="text-foreground">123456789:AABBCCddEEFFggHHIIjjKKLLmmNNoo</code></p>
    </div>

    <!-- Chat ID -->
    <div class="space-y-1.5">
      <label for="telegram_chat_id" class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">
        Chat ID / Channel ID
        <a href="https://t.me/userinfobot" target="_blank" class="ml-2 text-xs text-primary hover:underline">Find with @userinfobot</a>
      </label>
      <input type="text"
             id="telegram_chat_id"
             name="telegram_chat_id"
             value="<?= htmlspecialchars($tg_chat_id) ?>"
             placeholder="-1001234567890 or @yourchannel"
             class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-foreground text-sm
                    placeholder-muted-foreground focus:outline-none focus:border-primary/60 transition">
      <p class="text-[10px] text-muted-foreground">For channels, add the bot as admin first.</p>
    </div>

    <!-- Buttons -->
    <div class="flex items-center gap-3 pt-2">
      <button type="submit" name="save_settings"
              class="flex-1 py-2.5 rounded-xl bg-gradient-to-br from-violet-600 to-indigo-700 hover:opacity-95 hover:scale-[1.02] active:scale-[0.98] text-white font-semibold text-sm transition shadow-soft">
        Save Settings
      </button>
      <button type="submit" name="test_telegram"
              class="flex-1 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/5 hover:scale-[1.02] active:scale-[0.98] text-foreground font-semibold text-sm transition">
        Send Test Message
      </button>
    </div>
  </form>

  <!-- Admin Change Password Card -->
  <form method="POST" class="rounded-2xl border bg-card p-6 shadow-soft space-y-5">
    <div class="flex items-center gap-3 pb-4 border-b border-white/10">
      <div class="h-9 w-9 rounded-xl flex items-center justify-center shadow-soft bg-gradient-to-br from-rose-500 to-red-600 text-white">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-key-round h-5 w-5"><path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 .707-.293l2.414-2.414a2 2 0 0 0 .586-1.414V17.5a1 1 0 0 0-.293-.707L7.414 14.828a2 2 0 0 0-1.414-.586h-.086A2 2 0 0 0 4.5 15.5Z"/><path d="m22 2-7.5 7.5"/><path d="m11 7 3 3"/><path d="m14 4 3 3"/><circle cx="16.5" cy="7.5" r="2.5"/></svg>
      </div>
      <div>
        <h2 class="font-bold text-base text-foreground">Change Password</h2>
        <p class="text-xs text-muted-foreground">Change your administrator password securely</p>
      </div>
    </div>

    <!-- Current Password -->
    <div class="space-y-1.5">
      <label for="current_password" class="text-xs font-bold text-muted-foreground uppercase tracking-wider">
        Current Password
      </label>
      <div class="relative group">
        <input type="password"
               id="current_password"
               name="current_password"
               required
               placeholder="Enter current password"
               class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-foreground text-sm
                      placeholder-muted-foreground focus:outline-none focus:border-primary/60 transition">
      </div>
    </div>

    <!-- New Password and Confirm Password Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="space-y-1.5">
        <label for="new_password" class="text-xs font-bold text-muted-foreground uppercase tracking-wider">
          New Password
        </label>
        <input type="password"
               id="new_password"
               name="new_password"
               required
               placeholder="At least 6 characters"
               class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-foreground text-sm
                      placeholder-muted-foreground focus:outline-none focus:border-primary/60 transition">
      </div>

      <div class="space-y-1.5">
        <label for="confirm_password" class="text-xs font-bold text-muted-foreground uppercase tracking-wider">
          Confirm New Password
        </label>
        <input type="password"
               id="confirm_password"
               name="confirm_password"
               required
               placeholder="Re-type new password"
               class="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-foreground text-sm
                      placeholder-muted-foreground focus:outline-none focus:border-primary/60 transition">
      </div>
    </div>

    <!-- Submit Button -->
    <div class="pt-2">
      <button type="submit" name="change_password"
              class="w-full py-2.5 rounded-xl bg-gradient-to-br from-violet-600 to-indigo-700 hover:opacity-95 hover:scale-[1.02] active:scale-[0.98] text-white font-semibold text-sm transition shadow-soft">
        Change Password
      </button>
    </div>
  </form>

  <!-- Help card -->
  <div class="rounded-xl border bg-white/5 border-white/10 p-4 space-y-2 shadow-soft">
    <p class="text-xs font-semibold text-muted-foreground uppercase tracking-wider">How to set up</p>
    <ol class="text-sm text-muted-foreground space-y-1.5 list-decimal list-inside">
      <li>Message <a href="https://t.me/BotFather" target="_blank" class="text-primary hover:underline">@BotFather</a> on Telegram and create a new bot → copy the <b class="text-foreground">token</b></li>
      <li>Add your bot to your group or channel as an admin</li>
      <li>Use <a href="https://t.me/userinfobot" target="_blank" class="text-primary hover:underline">@userinfobot</a> or the Telegram API to get your <b class="text-foreground">chat ID</b></li>
      <li>Paste both values above, enable the toggle, and click <b class="text-foreground">Save Settings</b></li>
      <li>Click <b class="text-foreground">Send Test Message</b> to verify everything works</li>
    </ol>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
