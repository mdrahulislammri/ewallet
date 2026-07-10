<?php
// admin/login.php - Isolated Admin Login Page
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Stateless HMAC-based CSRF — no session needed for token validation
function admin_csrf_token() {
    $secret = 'ewadmin_' . DB_NAME . '_' . DB_HOST;
    $window = floor(time() / 1800); // 30-min window
    return hash_hmac('sha256', (string)$window, $secret);
}
function admin_csrf_verify($token) {
    if (empty($token)) return false;
    $secret = 'ewadmin_' . DB_NAME . '_' . DB_HOST;
    for ($i = 0; $i <= 2; $i++) { // valid for up to 1.5 hours
        $window = floor(time() / 1800) - $i;
        if (hash_equals(hash_hmac('sha256', (string)$window, $secret), $token)) return true;
    }
    return false;
}

// If already logged in as admin, redirect to admin home
if (is_logged_in()) {
    $user = get_logged_in_user($pdo);
    if ($user && (int)$user['is_admin'] === 1) {
        header("Location: " . get_admin_url() . "/");
        exit;
    }
}

$errors = [];
$login_input = '';

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF using stateless HMAC (no session dependency)
    if (!admin_csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = "CSRF ভেরিফিকেশন ব্যর্থ হয়েছে। আবার চেষ্টা করুন।";
    } else {
        $login_input = trim($_POST['login_input'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($login_input)) {
            $errors[] = "ইমেইল বা ইউজারনেম আবশ্যক।";
        }
        if (empty($password)) {
            $errors[] = "পাসওয়ার্ড আবশ্যক।";
        }

        if (empty($errors)) {
            try {
                // Fetch user by username or email
                $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$login_input, $login_input]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    // Restrict to Admin accounts only
                    if ((int)$user['is_admin'] !== 1) {
                        $errors[] = "প্রবেশাধিকার সংরক্ষিত! শুধুমাত্র অ্যাডমিন লগইন করতে পারবেন।";
                    } else if ($user['status'] === 'Suspended') {
                        $errors[] = "আপনার অ্যাকাউন্টটি স্থগিত করা হয়েছে।";
                    } else {
                        // Set session and redirect
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        
                        set_flash_message('success', 'সফলভাবে অ্যাডমিন লগইন হয়েছে!');
                        $success_redirect = get_admin_url() . '/';
                        $success_title = 'লগইন সফল হয়েছে!';
                        $success_msg = 'অ্যাডমিন প্যানেলে নিয়ে যাওয়া হচ্ছে, অনুগ্রহ করে অপেক্ষা করুন...';
                    }
                } else {
                    $errors[] = "ভুল ইউজারনেম/ইমেইল অথবা পাসওয়ার্ড।";
                }
            } catch (PDOException $e) {
                $errors[] = "ডাটাবেজ ত্রুটি: " . $e->getMessage();
            }
        }
    }
}

$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { primary: '#8d54ff', success: '#10b981', warning: '#f59e0b', destructive: '#ef4444', muted: '#64748b', card: '#ffffff', background: '#f1f5f9' } } }
        }
    </script>
    <style>
        :root { --background: #f1f5f9; --foreground: #0f172a; --card: #ffffff; --primary: #8d54ff; --radius: 0.75rem; }
        body { background: linear-gradient(135deg, #f8faff 0%, #f1f5f9 50%, #ede9fe 100%) !important; color: #0f172a !important; }
        .bg-gradient-soft { background: linear-gradient(135deg, #f8faff 0%, #f1f5f9 50%, #ede9fe 100%) !important; }
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com/">
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin="anonymous">
    <title>Admin Login — E-Wallet</title>
    <style>
        .checkmark-circle {
            stroke-dasharray: 166;
            stroke-dashoffset: 166;
            stroke-width: 2;
            stroke-miterlimit: 10;
            stroke: #10b981;
            fill: none;
            animation: stroke 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
        }
        .checkmark-check {
            transform-origin: 50% 50%;
            stroke-dasharray: 48;
            stroke-dashoffset: 48;
            stroke: #10b981;
            stroke-width: 3;
            animation: stroke 0.3s cubic-bezier(0.65, 0, 0.45, 1) 0.8s forwards;
        }
        @keyframes stroke {
            100% {
                stroke-dashoffset: 0;
            }
        }
    </style>
</head>
<body class="antialiased">

<?php if (isset($success_redirect)): ?>
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-md">
    <div class="bg-card border border-white/10 p-8 rounded-3xl shadow-2xl flex flex-col items-center justify-center max-w-sm w-full mx-4 text-center animate-scale-in">
        <div class="w-20 h-20 mb-6 animate-scale-in">
            <svg class="w-full h-full text-success" viewBox="0 0 52 52" xmlns="http://www.w3.org/2000/svg">
                <circle class="checkmark-circle" cx="26" cy="26" r="25"/>
                <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8" stroke-linecap="round"/>
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-foreground mb-2"><?php echo esc($success_title); ?></h2>
        <p class="text-muted-foreground text-sm"><?php echo esc($success_msg); ?></p>
    </div>
</div>
<script>
setTimeout(function() {
    window.location.href = "<?php echo $success_redirect; ?>";
}, 2000);
</script>
<?php endif; ?>

<div class="min-h-screen bg-gradient-soft flex flex-col relative overflow-hidden">
    <div class="pointer-events-none absolute -top-32 -right-32 h-96 w-96 rounded-full bg-primary/20 blur-3xl animate-pulse-soft"></div>
    <div class="pointer-events-none absolute -bottom-32 -left-32 h-96 w-96 rounded-full bg-violet-600/20 blur-3xl animate-pulse-soft" style="animation-delay: -6s;"></div>
    
    <header class="px-6 py-5 relative flex items-center justify-between">
        <a href="" class="inline-flex items-center gap-2">
            <div class="h-10 w-10 rounded-xl bg-gradient-to-br from-violet-600 to-indigo-700 flex items-center justify-center shadow-soft">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-settings-2 h-5 w-5 text-white" aria-hidden="true">
                    <path d="M20 7h-9"></path>
                    <path d="M14 17H5"></path>
                    <circle cx="17" cy="17" r="3"></circle>
                    <circle cx="7" cy="7" r="3"></circle>
                </svg>
            </div>
            <span class="font-extrabold text-xl tracking-wide bg-clip-text text-transparent bg-gradient-to-r from-violet-400 to-indigo-400">E-Wallet Admin</span>
        </a>
    </header>
    
    <main class="flex-1 flex items-center justify-center px-4 py-8 relative">
        <div class="w-full max-w-md">
            <div class="glossy relative overflow-hidden rounded-3xl p-7 md:p-8 animate-scale-in card-3d">
                <div class="absolute inset-x-0 -top-px h-px bg-gradient-to-r from-transparent via-white to-transparent opacity-80"></div>
                <div class="pointer-events-none absolute inset-0 glossy-sweep opacity-40"></div>
                <div class="relative">
                    
                    <div class="text-center">
                        <h1 class="text-2xl font-bold text-gradient animate-gradient-shift inline-block">অ্যাডমিন লগইন 👋</h1>
                        <p class="mt-1.5 text-sm text-muted-foreground">নিয়ন্ত্রণ প্যানেলে প্রবেশের জন্য সেশন যাচাই করুন</p>
                    </div>
                    
                    <div class="mt-6">
                        <form action="" method="POST" class="space-y-4">
                            <input type="hidden" name="csrf_token" value="<?php echo admin_csrf_token(); ?>">
                            <label class="block">
                                <span class="text-sm font-medium">ইমেইল বা ইউজারনেম</span>
                                <div class="mt-1.5">
                                    <input id="login_input" name="login_input" required class="premium-input w-full rounded-xl border border-white/60 bg-white/90 px-4 py-3 text-sm outline-none focus:bg-white focus:border-primary/60 transition-colors duration-200 shadow-[0_1px_0_oklch(1_0_0/0.8)_inset,0_4px_12px_-6px_oklch(0.55_0.22_268/0.18)] focus:shadow-[0_0_0_4px_oklch(0.55_0.22_268/0.18),0_6px_22px_-8px_oklch(0.55_0.22_268/0.35)]" placeholder="Email or Username" value="<?php echo esc($login_input); ?>">
                                </div>
                            </label>
                            
                            <label class="block">
                                <span class="text-sm font-medium">পাসওয়ার্ড</span>
                                <div class="mt-1.5">
                                    <div class="relative">
                                        <input id="password" name="password" required class="premium-input w-full rounded-xl border border-white/60 bg-white/90 px-4 py-3 text-sm outline-none focus:bg-white focus:border-primary/60 transition-colors duration-200 shadow-[0_1px_0_oklch(1_0_0/0.8)_inset,0_4px_12px_-6px_oklch(0.55_0.22_268/0.18)] focus:shadow-[0_0_0_4px_oklch(0.55_0.22_268/0.18),0_6px_22px_-8px_oklch(0.55_0.22_268/0.35)] pr-10" placeholder="••••••••" type="password" value="">
                                        <button type="button" id="toggle-password" aria-label="Show password" class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-eye h-4 w-4" id="eye-icon" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-eye-off h-4 w-4 hidden" id="eye-off-icon" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path><path d="M6.61 6.61A13.52 13.52 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path><line x1="2" x2="22" y1="2" y2="22"></line></svg>
                                        </button>
                                    </div>
                                </div>
                            </label>
                            
                            <button class="premium-btn relative overflow-hidden w-full rounded-full bg-gradient-brand px-5 py-3.5 text-sm font-bold text-white shadow-card hover:opacity-95 hover:scale-[1.02] active:scale-[0.98] transition disabled:opacity-50 animate-glow-pulse">লগইন করুন</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="mt-5 flex items-center justify-center gap-2 text-xs text-muted-foreground">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield-check h-3.5 w-3.5 text-success" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg>
                SSL Encrypted · System Secured
            </div>
        </div>
    </main>
</div>

<script>
    const togglePassword = document.getElementById('toggle-password');
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eye-icon');
    const eyeOffIcon = document.getElementById('eye-off-icon');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', () => {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            if (type === 'text') {
                eyeIcon.classList.add('hidden');
                eyeOffIcon.classList.remove('hidden');
            } else {
                eyeIcon.classList.remove('hidden');
                eyeOffIcon.classList.add('hidden');
            }
        });
    }
</script>

<?php render_toasts($errors, ''); ?>
</body>
</html>
