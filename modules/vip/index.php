<?php
// dashboard/vip.php - VIP Levels & Agent Commissions Upgrade Page
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Protect page
require_login();
$user = get_logged_in_user($pdo);

// Automatically check and update VIP tier levels dynamically
$new_vip = 'Regular';
if ($user['balance'] >= 300000) {
    $new_vip = 'Master-Agent';
} else if ($user['balance'] >= 200000) {
    $new_vip = 'Agent';
} else if ($user['balance'] >= 100000) {
    $new_vip = 'Sub-Agent';
}

if ($user['vip_status'] !== $new_vip) {
    try {
        $stmt = $pdo->prepare("UPDATE users SET vip_status = ? WHERE id = ?");
        $stmt->execute([$new_vip, $user['id']]);
        $user['vip_status'] = $new_vip; // sync local variable
    } catch (PDOException $e) {
        // fail silently or handle error log
    }
}

// Multilingual translations dictionary
$lang = $_COOKIE['lang'] ?? 'en'; // Default to English

$translations = [
    'bn' => [
        'vip_levels' => 'ভিআইপি লেভেল',
        'vip_status' => 'ভিআইপি স্ট্যাটাস',
        'current_balance' => 'বর্তমান ব্যালেন্স',
        'daily_limit' => 'দৈনিক লিমিট',
        'monthly_limit' => 'মাসিক লিমিট',
        'commission_rate' => 'কমিশন রেট',
        'support' => 'সাপোর্ট',
        'level_1' => 'লেভেল ১',
        'level_2' => 'লেভেল ২',
        'level_3' => 'লেভেল ৩',
        'bronze' => 'ব্রোঞ্জ',
        'platinum' => 'প্লাটিনাম',
        'diamond' => 'ডায়মন্ড',
        'sub_agent' => 'সাব-এজেন্ট',
        'agent' => 'এজেন্ট',
        'master_agent' => 'মাস্টার-এজেন্ট',
        'progress' => 'অগ্রগতি',
        'unlocked' => 'আনলকড',
        'locked' => 'লকড',
        'required_balance' => 'প্রয়োজনীয় ব্যালেন্স',
        // Additional sub-strings
        'reach_to_unlock' => 'আনলক করতে BDT %s প্রয়োজন',
        'percent_there' => '%s%% সম্পন্ন',
        'sub_agent_desc' => 'আপনার এজেন্ট যাত্রা এখান থেকে শুরু।',
        'agent_desc' => 'পাওয়ার এজেন্টদের জন্য প্রিমিয়াম কমিশন লেভেল।',
        'master_agent_desc' => 'মাস্টার নেটওয়ার্ক নোডের জন্য সর্বোচ্চ কমিশন রেট।',
        'deposit_commission' => 'ডিপোজিট কমিশন',
        'withdraw_commission' => 'উইথড্র কমিশন',
        'per_1000_bdt' => 'প্রতি ১,০০০ BDT',
        'levels_unlock_desc' => 'আপনার মূল ওয়ালেট ব্যালেন্স নির্ধারিত সীমায় পৌঁছালে লেভেল স্বয়ংক্রিয়ভাবে আনলক হয়ে যাবে।',
        'app' => 'অ্যাপ',
        'home' => 'হোম',
        'history' => 'ইতিহাস',
        'vip' => 'ভিআইপি',
        'insight' => 'ইনসাইট',
        'account' => 'অ্যাকাউন্ট',
        'hello' => 'হ্যালো',
        'welcome_back' => 'স্বাগতম!'
    ],
    'en' => [
        'vip_levels' => 'VIP Levels',
        'vip_status' => 'VIP Status',
        'current_balance' => 'Current Balance',
        'daily_limit' => 'Daily Limit',
        'monthly_limit' => 'Monthly Limit',
        'commission_rate' => 'Commission Rate',
        'support' => 'Support',
        'level_1' => 'Level 1',
        'level_2' => 'Level 2',
        'level_3' => 'Level 3',
        'bronze' => 'Bronze',
        'platinum' => 'Platinum',
        'diamond' => 'Diamond',
        'sub_agent' => 'Sub-Agent',
        'agent' => 'Agent',
        'master_agent' => 'Master-Agent',
        'progress' => 'Progress',
        'unlocked' => 'Unlocked',
        'locked' => 'Locked',
        'required_balance' => 'Required Balance',
        // Additional sub-strings
        'reach_to_unlock' => 'Reach BDT %s to unlock',
        'percent_there' => '%s%% there',
        'sub_agent_desc' => 'Your futuristic agent journey begins.',
        'agent_desc' => 'Premium commission levels for power agents.',
        'master_agent_desc' => 'Ultimate commission rates for master network nodes.',
        'deposit_commission' => 'Deposit Commission',
        'withdraw_commission' => 'Withdraw Commission',
        'per_1000_bdt' => 'per 1,000 BDT',
        'levels_unlock_desc' => 'Levels unlock automatically when your main wallet balance reaches the threshold.',
        'app' => 'App',
        'home' => 'Home',
        'history' => 'History',
        'vip' => 'VIP',
        'insight' => 'Insight',
        'account' => 'Account',
        'hello' => 'Hello',
        'welcome_back' => 'Welcome Back!'
    ]
];

function __($key) {
    global $translations, $lang;
    return $translations[$lang][$key] ?? $translations['bn'][$key] ?? $key;
}
?>

<?php
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark';
?>
<!DOCTYPE html><html class="<?php echo $theme === 'dark' ? 'dark' : ''; ?>"><head><meta charset="utf-8"><meta name="download_date" content="2026-07-08T13:28:45.691Z"/><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="/assets/css/dashboard.css"><meta property="og:title" content="E-Wallet Payment Gateway — বিশ্বস্ত পেমেন্ট এজেন্ট প্ল্যাটফর্ম"><meta property="og:description" content="এজেন্টদের মাধ্যমে দ্রুত Deposit ও Withdraw ম্যানেজ করার নিরাপদ পেমেন্ট গেটওয়ে প্ল্যাটফর্ম। bKash, Nagad, Rocket, Binance সাপোর্ট।"><meta property="og:type" content="website"><meta property="og:site_name" content="E-Wallet Payment Gateway"><meta property="og:url" content="/"><meta name="twitter:title" content="E-Wallet Payment Gateway — বিশ্বস্ত পেমেন্ট এজেন্ট প্ল্যাটফর্ম"><meta name="twitter:description" content="এজেন্টদের মাধ্যমে দ্রুত Deposit ও Withdraw ম্যানেজ করার নিরাপদ পেমেন্ট গেটওয়ে প্ল্যাটফর্ম। bKash, Nagad, Rocket, Binance সাপোর্ট।"><meta property="og:image" content="https://pub-bb2e103a32db4e198524a2e9ed8f35b4.r2.dev/5816bca2-77f6-4ab9-828c-f40ad8a7de9b/id-preview-d090a95b--68734c81-61ce-42f4-9ffd-f6fd0d77ef51.lovable.app-1778113120341.png"><meta name="twitter:image" content="https://pub-bb2e103a32db4e198524a2e9ed8f35b4.r2.dev/5816bca2-77f6-4ab9-828c-f40ad8a7de9b/id-preview-d090a95b--68734c81-61ce-42f4-9ffd-f6fd0d77ef51.lovable.app-1778113120341.png"><meta name="twitter:card" content="summary_large_image"><meta name="robots" content="noindex, nofollow"><link rel="preconnect" href="https://fonts.googleapis.com/"><link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin="anonymous"><title>VIP — E-Wallet</title><meta name="description" content="Unlock VIP agent levels with higher commission."></head><body><div class="min-h-screen bg-gradient-soft pb-24"><header class="sticky top-0 z-30 text-white shadow-soft bg-gradient-card"><div class="mx-auto max-w-2xl px-4 py-4 flex items-center justify-between"><button id="menu-toggle-btn" class="h-10 w-10 rounded-full glass-dark flex items-center justify-center"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-menu h-5 w-5" aria-hidden="true"><path d="M4 5h16"></path><path d="M4 12h16"></path><path d="M4 19h16"></path></svg></button><div class="text-center"><div class="text-[11px] opacity-80"><?php echo __('hello'); ?>, <?php echo esc($user['full_name'] ?: $user['username']); ?></div><div class="text-sm font-semibold flex items-center justify-center gap-1.5"><?php echo __('welcome_back'); ?><span class="inline-flex items-center gap-1 text-[9px] font-bold px-1.5 py-0.5 rounded-full ring-1 ring-white/30 bg-white/20  uppercase tracking-wider"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-crown h-2.5 w-2.5" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"></path><path d="M5 21h14"></path></svg> <?php echo esc($user['vip_status']); ?></span></div></div><div class="flex items-center gap-2"><a href="/__l5e/assets-v1/5643e04e-1a41-49a0-a398-d7228ecf6fbd/app-release-4.apk" download="app-release-4.apk" type="application/vnd.android.package-archive" aria-label="App Download" class="relative h-10 px-3 rounded-full glass-dark flex items-center gap-1.5 text-xs font-semibold hover:scale-105 transition-transform"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-download h-4 w-4" aria-hidden="true"><path d="M12 15V3"></path><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><path d="m7 10 5 5 5-5"></path></svg><span class="hidden sm:inline"><?php echo __('app'); ?></span></a><button id="notif-toggle-btn" class="relative h-11 w-11 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center transition-all duration-300 hover:bg-white/20 hover:scale-105 active:scale-95 shadow-glow group" aria-label="Notifications"><div class="relative"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-bell h-[22px] w-[22px] text-white transition-transform duration-500  group-hover:rotate-[-12deg]" aria-hidden="true"><path d="M10.268 21a2 2 0 0 0 3.464 0"></path><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"></path></svg></div><span class="absolute inset-2 rounded-xl bg-primary/10 blur-lg opacity-0 group-hover:opacity-100 transition-opacity duration-500"></span></button></div></div></header><main class="mx-auto max-w-2xl px-4 py-5 animate-fade-up"><div class="space-y-6"><div class="relative overflow-hidden rounded-3xl glossy-dark text-white p-6 card-3d"><div class="absolute -top-20 -right-20 h-56 w-56 rounded-full bg-amber-400/30 blur-3xl animate-blob"></div><div class="absolute -bottom-20 -left-20 h-56 w-56 rounded-full bg-fuchsia-500/30 blur-3xl animate-blob" style="animation-delay: -6s;"></div><div class="relative flex items-center gap-4"><div class="relative h-16 w-16 rounded-2xl vip-holo flex items-center justify-center shadow-glow"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-crown h-8 w-8 text-white drop-shadow" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"></path><path d="M5 21h14"></path></svg><span class="absolute -inset-1 rounded-2xl border border-white/40 vip-ring-rotate"></span></div><div class="flex-1"><div class="text-xs uppercase tracking-widest text-white/70"><?php echo __('vip_status'); ?></div><div class="text-2xl font-extrabold"><?php echo esc($user['vip_status']); ?></div><div class="text-xs text-white/70 mt-1"><?php echo __('current_balance'); ?>: <span class="font-bold text-white">BDT <?php echo number_format($user['balance'], 2); ?></span></div></div></div></div><div class="space-y-5">
        <?php 
        $bronze_unlocked = ($user['balance'] >= 100000); 
        $bronze_percent = min(100, round(($user['balance'] / 100000) * 100));
        ?>
        <div class="relative overflow-hidden rounded-3xl border p-6 shadow-card card-3d animate-fade-up bg-gradient-to-br from-amber-50 via-orange-50 to-rose-50 border-amber-200">
            <?php if (!$bronze_unlocked): ?>
                <!-- Lock Overlay -->
                <div class="absolute inset-0 bg-foreground/55 backdrop-blur-[2px] flex flex-col items-center justify-center text-white z-10">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-lock h-10 w-10 mb-2 animate-pulse" aria-hidden="true">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <div class="font-bold"><?php echo __('locked'); ?></div>
                    <div class="text-xs opacity-80 mt-1"><?php echo sprintf(__('reach_to_unlock'), '100,000'); ?></div>
                    <div class="mt-3 w-48 h-1.5 rounded-full bg-white/20 overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-amber-400 to-fuchsia-500" style="width: <?php echo $bronze_percent; ?>%;"></div>
                    </div>
                    <div class="text-[10px] mt-1 opacity-70"><?php echo sprintf(__('percent_there'), $bronze_percent); ?></div>
                </div>
            <?php endif; ?>

            <div class="relative">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <div class="h-14 w-14 rounded-2xl bg-gradient-to-r from-amber-500 to-orange-500 flex items-center justify-center shadow-lg text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-star h-7 w-7" aria-hidden="true"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"></path></svg>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase tracking-widest opacity-70 text-amber-700"><?php echo __('level_1'); ?> · <?php echo __('bronze'); ?></div>
                            <div class="text-xl font-extrabold text-slate-800"><?php echo __('sub_agent'); ?></div>
                        </div>
                    </div>
                    <?php if ($bronze_unlocked): ?>
                        <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-600">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <?php echo __('unlocked'); ?>
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-full bg-slate-200 text-slate-500">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-lock h-3.5 w-3.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg> <?php echo __('locked'); ?>
                        </span>
                    <?php endif; ?>
                </div>
                
                <p class="mt-3 text-sm text-muted-foreground"><?php echo __('sub_agent_desc'); ?></p>
                
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-2xl p-3 bg-white/70 text-amber-700 backdrop-blur-sm border border-white/20">
                        <div class="flex items-center gap-2 text-[10px] uppercase tracking-widest opacity-80">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-rocket h-3.5 w-3.5"><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"></path><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09"></path><path d="M9 12a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.4 22.4 0 0 1-4 2z"></path><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 .05 5 .05"></path></svg> <?php echo __('deposit_commission'); ?>
                        </div>
                        <div class="mt-1 text-2xl font-extrabold">10%</div>
                        <div class="text-[10px] opacity-70"><?php echo __('per_1000_bdt'); ?></div>
                    </div>
                    <div class="rounded-2xl p-3 bg-white/70 text-amber-700 backdrop-blur-sm border border-white/20">
                        <div class="flex items-center gap-2 text-[10px] uppercase tracking-widest opacity-80">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trending-up h-3.5 w-3.5"><path d="M16 7h6v6"></path><path d="m22 7-8.5 8.5-5-5L2 17"></path></svg> <?php echo __('withdraw_commission'); ?>
                        </div>
                        <div class="mt-1 text-2xl font-extrabold">7%</div>
                        <div class="text-[10px] opacity-70"><?php echo __('per_1000_bdt'); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php 
        $platinum_unlocked = ($user['balance'] >= 200000); 
        $platinum_percent = min(100, round(($user['balance'] / 200000) * 100));
        ?>
        <div class="relative overflow-hidden rounded-3xl border p-6 shadow-card card-3d animate-fade-up bg-gradient-to-br from-slate-900 via-indigo-950 to-violet-950 text-white border-violet-700">
            <?php if (!$platinum_unlocked): ?>
                <!-- Lock Overlay -->
                <div class="absolute inset-0 bg-foreground/55 backdrop-blur-[2px] flex flex-col items-center justify-center text-white z-10">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-lock h-10 w-10 mb-2 animate-pulse" aria-hidden="true">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <div class="font-bold"><?php echo __('locked'); ?></div>
                    <div class="text-xs opacity-80 mt-1"><?php echo sprintf(__('reach_to_unlock'), '200,000'); ?></div>
                    <div class="mt-3 w-48 h-1.5 rounded-full bg-white/20 overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-amber-400 to-fuchsia-500" style="width: <?php echo $platinum_percent; ?>%;"></div>
                    </div>
                    <div class="text-[10px] mt-1 opacity-70"><?php echo sprintf(__('percent_there'), $platinum_percent); ?></div>
                </div>
            <?php endif; ?>

            <div class="relative">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <div class="h-14 w-14 rounded-2xl bg-gradient-to-r from-cyan-400 to-violet-500 flex items-center justify-center shadow-lg text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-zap h-7 w-7" aria-hidden="true"><path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"></path></svg>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase tracking-widest opacity-70 text-violet-300"><?php echo __('level_2'); ?> · <?php echo __('platinum'); ?></div>
                            <div class="text-xl font-extrabold text-white"><?php echo __('agent'); ?></div>
                        </div>
                    </div>
                    <?php if ($platinum_unlocked): ?>
                        <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <?php echo __('unlocked'); ?>
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-full bg-slate-800 text-slate-400 border border-white/5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-lock h-3.5 w-3.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg> <?php echo __('locked'); ?>
                        </span>
                    <?php endif; ?>
                </div>
                
                <p class="mt-3 text-sm text-white/80"><?php echo __('agent_desc'); ?></p>
                
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-2xl p-3 bg-white/10 text-white backdrop-blur-sm border border-white/5">
                        <div class="flex items-center gap-2 text-[10px] uppercase tracking-widest opacity-80">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-rocket h-3.5 w-3.5"><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"></path><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09"></path><path d="M9 12a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.4 22.4 0 0 1-4 2z"></path><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 .05 5 .05"></path></svg> <?php echo __('deposit_commission'); ?>
                        </div>
                        <div class="mt-1 text-2xl font-extrabold">20%</div>
                        <div class="text-[10px] opacity-70"><?php echo __('per_1000_bdt'); ?></div>
                    </div>
                    <div class="rounded-2xl p-3 bg-white/10 text-white backdrop-blur-sm border border-white/5">
                        <div class="flex items-center gap-2 text-[10px] uppercase tracking-widest opacity-80">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trending-up h-3.5 w-3.5"><path d="M16 7h6v6"></path><path d="m22 7-8.5 8.5-5-5L2 17"></path></svg> <?php echo __('withdraw_commission'); ?>
                        </div>
                        <div class="mt-1 text-2xl font-extrabold">15%</div>
                        <div class="text-[10px] opacity-70"><?php echo __('per_1000_bdt'); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php 
        $diamond_unlocked = ($user['balance'] >= 300000); 
        $diamond_percent = min(100, round(($user['balance'] / 300000) * 100));
        ?>
        <div class="relative overflow-hidden rounded-3xl border p-6 shadow-card card-3d animate-fade-up bg-gradient-to-br from-fuchsia-950 via-purple-950 to-black text-white border-fuchsia-700">
            <?php if (!$diamond_unlocked): ?>
                <!-- Lock Overlay -->
                <div class="absolute inset-0 bg-foreground/55 backdrop-blur-[2px] flex flex-col items-center justify-center text-white z-10">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-lock h-10 w-10 mb-2 animate-pulse" aria-hidden="true">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <div class="font-bold"><?php echo __('locked'); ?></div>
                    <div class="text-xs opacity-80 mt-1"><?php echo sprintf(__('reach_to_unlock'), '300,000'); ?></div>
                    <div class="mt-3 w-48 h-1.5 rounded-full bg-white/20 overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-amber-400 to-fuchsia-500" style="width: <?php echo $diamond_percent; ?>%;"></div>
                    </div>
                    <div class="text-[10px] mt-1 opacity-70"><?php echo sprintf(__('percent_there'), $diamond_percent); ?></div>
                </div>
            <?php endif; ?>

            <div class="relative">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <div class="h-14 w-14 rounded-2xl bg-gradient-to-r from-fuchsia-500 to-pink-500 flex items-center justify-center shadow-lg text-white">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-gem h-7 w-7" aria-hidden="true"><path d="M10.5 3 8 9l4 13 4-13-2.5-6"></path><path d="M17 3a2 2 0 0 1 1.6.8l3 4a2 2 0 0 1 .013 2.382l-7.99 10.986a2 2 0 0 1-3.247 0l-7.99-10.986A2 2 0 0 1 2.4 7.8l2.998-3.997A2 2 0 0 1 7 3z"></path><path d="M2 9h20"></path></svg>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase tracking-widest opacity-70 text-fuchsia-300"><?php echo __('level_3'); ?> · <?php echo __('diamond'); ?></div>
                            <div class="text-xl font-extrabold text-white"><?php echo __('master_agent'); ?></div>
                        </div>
                    </div>
                    <?php if ($diamond_unlocked): ?>
                        <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-500/10 text-emerald-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span> <?php echo __('unlocked'); ?>
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-full bg-slate-800 text-slate-400 border border-white/5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-lock h-3.5 w-3.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg> <?php echo __('locked'); ?>
                        </span>
                    <?php endif; ?>
                </div>
                
                <p class="mt-3 text-sm text-slate-300"><?php echo __('master_agent_desc'); ?></p>
                
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-2xl p-3 bg-white/10 text-white backdrop-blur-sm border border-white/5">
                        <div class="flex items-center gap-2 text-[10px] uppercase tracking-widest opacity-80">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-rocket h-3.5 w-3.5"><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"></path><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09"></path><path d="M9 12a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.4 22.4 0 0 1-4 2z"></path><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 .05 5 .05"></path></svg> <?php echo __('deposit_commission'); ?>
                        </div>
                        <div class="mt-1 text-2xl font-extrabold">30%</div>
                        <div class="text-[10px] opacity-70"><?php echo __('per_1000_bdt'); ?></div>
                    </div>
                    <div class="rounded-2xl p-3 bg-white/10 text-white backdrop-blur-sm border border-white/5">
                        <div class="flex items-center gap-2 text-[10px] uppercase tracking-widest opacity-80">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trending-up h-3.5 w-3.5"><path d="M16 7h6v6"></path><path d="m22 7-8.5 8.5-5-5L2 17"></path></svg> <?php echo __('withdraw_commission'); ?>
                        </div>
                        <div class="mt-1 text-2xl font-extrabold">25%</div>
                        <div class="text-[10px] opacity-70"><?php echo __('per_1000_bdt'); ?></div>
                    </div>
                </div>
            </div>
        </div>
        </div><p class="text-center text-xs text-muted-foreground pb-2"><?php echo __('levels_unlock_desc'); ?></p></div></main><a href="https://t.me/ewalletbd247" target="_blank" rel="noopener noreferrer" aria-label="Telegram Support" class="fixed bottom-24 right-4 z-40 h-14 w-14 rounded-full bg-white shadow-card ring-2 ring-primary/30 flex items-center justify-center hover:scale-110 transition-transform animate-pulse-soft"><img alt="Support" class="h-10 w-10 object-contain" src="data:image/png;base64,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"><span class="absolute -top-1 -right-1 h-3 w-3 rounded-full bg-success ring-2 ring-white animate-ping-soft"></span></a><nav class="fixed bottom-0 left-0 right-0 z-30 border-t bg-card/95 backdrop-blur-md"><div class="mx-auto max-w-2xl px-4 py-2 flex items-center justify-around relative"><a class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-muted-foreground hover:text-primary active" href="/dashboard" data-status="active" aria-current="page"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-house h-5 w-5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg><span class="text-[10px] font-medium"><?php echo __('home'); ?></span></a><a href="/dashboard/transactions" class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-muted-foreground hover:text-primary"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-receipt h-5 w-5" aria-hidden="true"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path><path d="M12 17.5v-11"></path></svg><span class="text-[10px] font-medium"><?php echo __('history'); ?></span></a><a href="." class="relative -mt-8 h-16 w-16 rounded-full vip-holo flex items-center justify-center shadow-card text-white ring-4 ring-background ring-pulse active" data-status="active" aria-current="page"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-crown h-7 w-7 drop-shadow" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"></path><path d="M5 21h14"></path></svg><span class="absolute -bottom-5 text-[10px] font-bold text-primary"><?php echo __('vip'); ?></span></a><a href="/dashboard/insight" class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-muted-foreground hover:text-primary"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chart-column h-5 w-5" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16"></path><path d="M18 17V9"></path><path d="M13 17V5"></path><path d="M8 17v-3"></path></svg><span class="text-[10px] font-medium"><?php echo __('insight'); ?></span></a><a href="/dashboard/account" class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-muted-foreground hover:text-primary"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user h-5 w-5" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg><span class="text-[10px] font-medium"><?php echo __('account'); ?></span></a></div></nav></div>

<div id="sidebar-drawer" class="fixed inset-0 z-50 flex hidden"><div id="sidebar-overlay" class="flex-1 bg-foreground/40 backdrop-blur-sm animate-fade-up"></div><aside class="w-80 max-w-[85vw] bg-card shadow-card overflow-y-auto animate-scale-in relative"><div class="relative p-5 bg-gradient-card text-white overflow-hidden"><div class="absolute -top-16 -right-16 h-48 w-48 rounded-full bg-white/10 blur-3xl animate-pulse-soft"></div><div class="absolute -bottom-20 -left-10 h-40 w-40 rounded-full bg-primary/30 blur-3xl animate-pulse-soft" style="animation-delay: 1s;"></div><div class="absolute inset-0 opacity-[0.12]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0px); background-size: 16px 16px;"></div><div class="relative flex items-center justify-between"><div class="flex items-center gap-3"><div class="relative"><div class="absolute inset-0 rounded-full bg-gradient-to-br from-white/40 to-white/0 blur-md animate-pulse-soft"></div><div class="relative h-12 w-12 rounded-full bg-white/20 backdrop-blur-md ring-2 ring-white/30 flex items-center justify-center text-lg font-bold"><?php echo strtoupper(substr(esc($user['full_name'] ?: $user['username']), 0, 1)); ?><span class="absolute -bottom-0.5 -right-0.5 h-3.5 w-3.5 rounded-full bg-success ring-2 ring-white animate-ping-soft"></span></div></div><div><div class="font-semibold flex items-center gap-1.5"><?php echo esc($user['full_name'] ?: $user['username']); ?><span class="text-[9px] px-1.5 py-0.5 rounded-full bg-white/20 backdrop-blur uppercase tracking-wider"><?php echo esc($user['vip_status']); ?></span></div><div class="text-xs opacity-80 font-mono">EW-<?php echo str_pad($user['id'], 6, '0', STR_PAD_LEFT); ?></div></div></div><button id="sidebar-close-btn" class="h-9 w-9 rounded-full glass-dark flex items-center justify-center hover:rotate-90 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x h-4 w-4" aria-hidden="true"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg></button></div></div><div class="p-3 space-y-1.5"><a class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 bg-gradient-to-r from-primary/15 via-primary/8 to-transparent text-primary font-semibold shadow-soft active" href="." data-status="active" aria-current="page" style="animation-delay: 0ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-violet-500 to-indigo-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-house h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"></path><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg><span class="absolute inset-0 rounded-xl ring-2 ring-white/60 animate-ping-soft"></span></span><span class="truncate"><?php echo __('dashboard'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-100 text-primary translate-x-0" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/add-balance" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 45ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-rocket h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"></path><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09"></path><path d="M9 12a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.4 22.4 0 0 1-4 2z"></path><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 .05 5 .05"></path></svg></span><span class="truncate"><?php echo __('add_balance'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/withdraw" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 90ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-pink-500 to-rose-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-send h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"></path><path d="m21.854 2.147-10.94 10.939"></path></svg></span><span class="truncate"><?php echo __('withdraw'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/gateway" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 135ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-network h-4.5 w-4.5 drop-shadow" aria-hidden="true"><rect x="16" y="16" width="6" height="6" rx="1"></rect><rect x="2" y="16" width="6" height="6" rx="1"></rect><rect x="9" y="2" width="6" height="6" rx="1"></rect><path d="M5 16v-3a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3"></path><path d="M12 12V8"></path></svg></span><span class="truncate"><?php echo __('gateway'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/vip" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 180ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-amber-400 to-orange-500 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-crown h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"></path><path d="M5 21h14"></path></svg></span><span class="truncate"><?php echo __('vip'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/user-requests" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 225ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-fuchsia-500 to-purple-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left-right h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M8 3 4 7l4 4"></path><path d="M4 7h16"></path><path d="m16 21 4-4-4-4"></path><path d="M20 17H4"></path></svg></span><span class="truncate"><?php echo __('user_deposit_withdraw'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/transactions" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 270ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-cyan-500 to-sky-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-receipt h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"></path><path d="M12 17.5v-11"></path></svg></span><span class="truncate"><?php echo __('transactions'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/insight" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 315ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-lime-500 to-emerald-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chart-column h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16"></path><path d="M18 17V9"></path><path d="M13 17V5"></path><path d="M8 17v-3"></path></svg></span><span class="truncate"><?php echo __('insight'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/account" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 360ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-slate-500 to-slate-700 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user h-4.5 w-4.5 drop-shadow" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg></span><span class="truncate"><?php echo __('account'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a><a href="/dashboard/support" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden animate-fade-up transition-all duration-300 hover:translate-x-1 hover:bg-accent/60" style="animation-delay: 405ms; animation-fill-mode: both;"><span class="pointer-events-none absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 bg-gradient-to-r from-transparent via-white/30 to-transparent"></span><span class="relative flex items-center gap-3"><span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-red-500 to-rose-600 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-life-buoy h-4.5 w-4.5 drop-shadow" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m4.93 4.93 4.24 4.24"></path><path d="m14.83 9.17 4.24-4.24"></path><path d="m14.83 14.83 4.24 4.24"></path><path d="m9.17 14.83-4.24 4.24"></path><circle cx="12" cy="12" r="4"></circle></svg></span><span class="truncate"><?php echo __('support'); ?></span></span><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg></a>
<?php if (!empty($user['is_admin']) && $user['is_admin'] == 1): ?>
<a href="<?php echo esc(get_admin_url()); ?>/" class="group relative flex items-center justify-between rounded-2xl px-2.5 py-2 text-sm overflow-hidden transition-all duration-300 hover:translate-x-1 hover:bg-accent/60">
    <span class="relative flex items-center gap-3">
        <span class="relative h-9 w-9 rounded-xl bg-gradient-to-br from-violet-600 to-indigo-700 flex items-center justify-center text-white shadow-soft group-hover:scale-110 group-hover:rotate-3 transition-transform duration-300">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-settings-2 h-4.5 w-4.5" aria-hidden="true">
                <path d="M20 7h-9"></path>
                <path d="M14 17H5"></path>
                <circle cx="17" cy="17" r="3"></circle>
                <circle cx="7" cy="7" r="3"></circle>
            </svg>
        </span>
        <span class="truncate"><?php echo ($lang ?? 'bn') === 'bn' ? 'অ্যাডমিন প্যানেল' : 'Admin Panel'; ?></span>
    </span>
    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right relative h-4 w-4 transition-all duration-300 opacity-40 -translate-x-1 group-hover:translate-x-0 group-hover:opacity-100" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
</a>
<?php endif; ?>
<div class="my-2 h-px bg-gradient-to-r from-transparent via-border to-transparent"></div><a href="/dashboard/account" class="group flex items-center gap-3 rounded-2xl px-2.5 py-2 text-sm hover:bg-accent/60 hover:translate-x-1 transition-all"><span class="h-9 w-9 rounded-xl bg-gradient-to-br from-zinc-400 to-zinc-600 flex items-center justify-center text-white shadow-soft group-hover:rotate-90 transition-transform duration-500"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-settings h-4.5 w-4.5" aria-hidden="true"><path d="M9.671 4.136a2.34 2.34 0 0 1 4.659 0 2.34 2.34 0 0 0 3.319 1.915 2.34 2.34 0 0 1 2.33 4.033 2.34 2.34 0 0 0 0 3.831 2.34 2.34 0 0 1-2.33 4.033 2.34 2.34 0 0 0-3.319 1.915 2.34 2.34 0 0 1-4.659 0 2.34 2.34 0 0 0-3.32-1.915 2.34 2.34 0 0 1-2.33-4.033 2.34 2.34 0 0 0 0-3.831A2.34 2.34 0 0 1 6.35 6.051a2.34 2.34 0 0 0 3.319-1.915"></path><circle cx="12" cy="12" r="3"></circle></svg></span><?php echo __('settings'); ?></a><a href="/logout" class="group w-full flex items-center gap-3 rounded-2xl px-2.5 py-2 text-sm text-destructive hover:bg-destructive/10 hover:translate-x-1 transition-all"><span class="h-9 w-9 rounded-xl bg-gradient-to-br from-red-500 to-rose-700 flex items-center justify-center text-white shadow-soft group-hover:scale-110 transition-transform"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-log-out h-4.5 w-4.5" aria-hidden="true"><path d="m16 17 5-5-5-5"></path><path d="M21 12H9"></path><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path></svg></span><?php echo __('sidebar_logout'); ?></a><div class="mt-3 px-2 text-center text-[10px] text-muted-foreground"><span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-success animate-ping-soft"></span><?php echo __('all_systems_live'); ?></span></div></div></aside></div>

<div id="notif-drawer" class="fixed inset-0 z-50 flex items-start justify-end hidden">
    <div id="notif-overlay" class="absolute inset-1 bg-black/25 backdrop-blur-sm animate-notif-backdrop"></div>
    <div class="relative w-full max-w-sm sm:w-96 sm:max-w-sm mt-4 mr-4 sm:mr-6 rounded-3xl shadow-2xl overflow-hidden animate-notif-panel bg-gradient-to-b from-[#0b1d36] via-[#0e2444] to-[#0a1830] ring-1 ring-white/10 border border-white/10" style="max-height: calc(-80px + 100dvh);">
        <div class="relative overflow-hidden">
            <div class="relative bg-gradient-to-br from-[#132a52] via-[#1c3e73] to-[#0f2140] px-5 pt-5 pb-4">
                <div class="absolute inset-0 opacity-[0.15] bg-[radial-gradient(circle_at_20%_0%,#ffd27a_0%,transparent_45%),radial-gradient(circle_at_100%_100%,#7ab5ff_0%,transparent_50%)]"></div>
                <div class="absolute -top-8 -right-8 w-32 h-32 rounded-full bg-amber-300/10 blur-2xl"></div>
                <div class="relative flex items-center justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="h-7 w-7 rounded-full bg-gradient-to-br from-amber-300 to-amber-500 flex items-center justify-center shadow-[0_0_18px_rgba(251,191,36,0.55)] ring-1 ring-amber-200/60">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles h-3.5 w-3.5 text-[#3a2600]" aria-hidden="true">
                                    <path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"></path>
                                    <path d="M20 2v4"></path>
                                    <path d="M22 4h-4"></path>
                                    <circle cx="4" cy="20" r="2"></circle>
                                </svg>
                            </span>
                            <h2 class="text-white font-semibold text-lg tracking-tight bg-gradient-to-r from-white via-amber-100 to-white bg-clip-text text-transparent"><?php echo __('notifications'); ?></h2>
                        </div>
                        <p class="text-white/55 text-[11px] mt-1 tracking-wide uppercase"><?php echo sprintf(__('messages_count'), 0); ?></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="notif-close-btn" class="h-9 w-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition-colors border border-white/10">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x h-4 w-4 text-white" aria-hidden="true">
                                <path d="M18 6 6 18"></path>
                                <path d="m6 6 12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="overflow-y-auto custom-scrollbar" style="max-height: calc(-200px + 100dvh);">
            <div class="flex flex-col items-center justify-center py-16 px-6">
                <div class="relative">
                    <div class="h-20 w-20 rounded-full bg-gradient-to-br from-white/10 to-white/5 border border-white/10 flex items-center justify-center mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-bell h-10 w-10 text-white/40" aria-hidden="true">
                            <path d="M10.268 21a2 2 0 0 0 3.464 0"></path>
                            <path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"></path>
                        </svg>
                    </div>
                    <span class="absolute top-2 right-2 h-4 w-4 rounded-full bg-amber-300/40 animate-ping"></span>
                </div>
                <p class="text-sm font-semibold text-white/85"><?php echo __('all_caught_up'); ?></p>
                <p class="text-xs text-white/50 mt-1 text-center"><?php echo __('no_notifications'); ?></p>
            </div>
        </div>
    </div>
</div>

<script>
    function initDrawers() {
        const menuBtn = document.getElementById('menu-toggle-btn');
        const closeBtn = document.getElementById('sidebar-close-btn');
        const overlay = document.getElementById('sidebar-overlay');
        const drawer = document.getElementById('sidebar-drawer');

        if (menuBtn && drawer) {
            menuBtn.addEventListener('click', function() {
                drawer.classList.remove('hidden');
            });
        }

        function closeSidebar() {
            if (drawer) {
                drawer.classList.add('hidden');
            }
        }

        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        if (overlay) overlay.addEventListener('click', closeSidebar);

        // Notifications toggling logic
        const notifBtn = document.getElementById('notif-toggle-btn');
        const notifCloseBtn = document.getElementById('notif-close-btn');
        const notifOverlay = document.getElementById('notif-overlay');
        const notifDrawer = document.getElementById('notif-drawer');

        if (notifBtn && notifDrawer) {
            notifBtn.addEventListener('click', function() {
                notifDrawer.classList.remove('hidden');
            });
        }

        function closeNotif() {
            if (notifDrawer) {
                notifDrawer.classList.add('hidden');
            }
        }

        if (notifCloseBtn) notifCloseBtn.addEventListener('click', closeNotif);
        if (notifOverlay) notifOverlay.addEventListener('click', closeNotif);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDrawers);
    } else {
        initDrawers();
    }
    </script>


<!-- Real-time live update polling system -->
<script>
function initLiveUpdates() {
    if (!document.getElementById('live-toast-styles')) {
        const style = document.createElement('style');
        style.id = 'live-toast-styles';
        style.textContent = `
            .live-toast-card {
                animation: toast-slide-in 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
            }
            @keyframes toast-slide-in {
                from { transform: translateY(-20px); opacity: 0; }
                to { transform: translateY(0); opacity: 1; }
            }
        `;
        document.head.appendChild(style);
    }

    function showLiveToast(message, status = 'Approved') {
        const toast = document.createElement('div');
        toast.className = 'live-toast-card fixed top-5 right-5 z-50 flex items-center gap-3 rounded-2xl p-4 shadow-lg border text-white transition-all duration-300';
        
        if (status === 'Approved') {
            toast.style.background = 'linear-gradient(135deg, rgb(16, 185, 129) 0%, rgb(4, 120, 87) 100%)';
            toast.style.borderColor = 'rgba(16, 185, 129, 0.3)';
        } else {
            toast.style.background = 'linear-gradient(135deg, rgb(239, 68, 68) 0%, rgb(185, 28, 28) 100%)';
            toast.style.borderColor = 'rgba(239, 68, 68, 0.3)';
        }
        
        toast.innerHTML = `
            <div class="h-6 w-6 rounded-full bg-white/20 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-circle"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            </div>
            <div class="text-sm font-semibold">${message}</div>
        `;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.transform = 'translateY(-20px)';
            toast.style.opacity = '0';
            setTimeout(() => { toast.remove(); }, 300);
        }, 5000);
    }

    function pollUpdates() {
        fetch('/modules/dashboard/live_update.php')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const balanceEl = document.getElementById('wallet-balance-amount');
                    if (balanceEl) {
                        const isHidden = balanceEl.innerText === '••••••';
                        balanceEl.setAttribute('data-amount', data.formatted_balance);
                        if (!isHidden) {
                            balanceEl.innerText = data.formatted_balance;
                        }
                    }
                    
                    if (data.alerts && data.alerts.length > 0) {
                        data.alerts.forEach(alert => {
                            showLiveToast(alert.message, alert.status);
                            try {
                                const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-84.wav');
                                audio.volume = 0.5;
                                audio.play();
                            } catch(e) {}
                        });
                    }
                }
            })
            .catch(err => console.error('Live update polling failed', err));
    }
    
    setInterval(pollUpdates, 5000);
    pollUpdates();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLiveUpdates);
} else {
    initLiveUpdates();
}
</script>
<script src="/assets/js/spa-navigation.js"></script>
</body>