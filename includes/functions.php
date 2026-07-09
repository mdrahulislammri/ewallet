<?php
// includes/functions.php - Utility and Security helper functions

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Escape HTML output for XSS protection
 */
function esc($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF Token and store in session if not exists
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token from POST request
 */
function verify_csrf_token() {
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

/**
 * Output hidden CSRF input field
 */
function csrf_input() {
    $token = generate_csrf_token();
    echo '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Redirect user if not logged in
 */
function require_login() {
    if (!is_logged_in()) {
        header("Location: /login");
        exit;
    }
}

/**
 * Redirect user if already logged in (for login/register pages)
 */
function require_guest() {
    if (is_logged_in()) {
        header("Location: /dashboard");
        exit;
    }
}

/**
 * Get details of logged in user from database
 */
function get_logged_in_user($pdo) {
    if (!is_logged_in()) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Generate a random unique Transaction ID
 */
function generate_txid($prefix = 'TX') {
    return $prefix . strtoupper(bin2hex(random_bytes(5)));
}

/**
 * Set a flash message
 */
function set_flash_message($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type, // 'success' or 'error'
        'text' => $message
    ];
}

/**
 * Get and clear flash message
 */
function get_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Format currency amount
 */
function format_amount($amount, $currency = 'BDT') {
    $formatted = number_format((float)$amount, 2);
    if ($currency === 'BDT') {
        return '৳' . $formatted;
    } elseif ($currency === 'USDT') {
        return '$' . $formatted . ' USDT';
    }
    return $currency . ' ' . $formatted;
}

/**
 * Redirect user if they are not an administrator
 */
function require_admin($pdo) {
    require_login();
    $user = get_logged_in_user($pdo);
    if (!$user || (int)$user['is_admin'] !== 1) {
        header("HTTP/1.1 403 Forbidden");
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>403 Forbidden</title><style>body{background-color:#0f172a;color:#fff;font-family:sans-serif;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;}div{text-align:center;}h1{font-size:3rem;margin-bottom:0.5rem;color:#f43f5e;}p{color:#94a3b8;}</style></head><body><div><h1>403 Forbidden</h1><p>অ্যাডমিন প্যানেলে প্রবেশের অনুমতি আপনার নেই।</p><a href="/dashboard" style="color:#38bdf8;text-decoration:none;margin-top:1rem;display:inline-block;">ড্যাশবোর্ডে ফিরে যান</a></div></body></html>';
        exit;
    }
}

/**
 * Render dynamic premium glassmorphism toast notifications for success/error/warning/info.
 */
function render_toasts($local_errors = [], $local_success = '') {
    ?>
    <!-- Glassmorphic Toast System -->
    <style>
        .custom-toast {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 18px;
            border-radius: 16px;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: #f8fafc;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.3), 0 4px 6px -4px rgba(0,0,0,0.3);
            font-size: 13px;
            font-weight: 500;
            pointer-events: auto;
            transform: translateY(-20px);
            opacity: 0;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            max-width: 350px;
            width: max-content;
            word-break: break-word;
        }
        .custom-toast.show {
            transform: translateY(0);
            opacity: 1;
        }
        .custom-toast-success {
            border-color: rgba(16, 185, 129, 0.25);
            background: rgba(16, 185, 129, 0.12);
            color: #10b981;
        }
        .custom-toast-error {
            border-color: rgba(244, 63, 94, 0.25);
            background: rgba(244, 63, 94, 0.12);
            color: #f43f5e;
        }
        .custom-toast-warning {
            border-color: rgba(245, 158, 11, 0.25);
            background: rgba(245, 158, 11, 0.12);
            color: #f59e0b;
        }
        .custom-toast-info {
            border-color: rgba(59, 130, 246, 0.25);
            background: rgba(59, 130, 246, 0.12);
            color: #3b82f6;
        }
    </style>
    <div id="toast-container" style="position: fixed; top: 20px; right: 20px; z-index: 999999; display: flex; flex-direction: column; gap: 8px; pointer-events: none;"></div>
    <script>
        function showToast(message, type = 'info') {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = `custom-toast custom-toast-${type}`;
            
            let icon = '';
            if (type === 'success') {
                icon = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>`;
            } else if (type === 'error') {
                icon = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>`;
            } else if (type === 'warning') {
                icon = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>`;
            } else {
                icon = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>`;
            }

            toast.innerHTML = `<span style="flex-shrink:0;">${icon}</span><span>${message}</span>`;
            container.appendChild(toast);

            setTimeout(() => {
                toast.classList.add('show');
            }, 10);

            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => {
                    toast.remove();
                }, 400);
            }, 4000);
        }

        <?php
        if (!empty($local_errors)) {
            $err_arr = is_array($local_errors) ? $local_errors : [$local_errors];
            foreach ($err_arr as $err) {
                echo "showToast(" . json_encode($err) . ", 'error');\n";
            }
        }
        if (!empty($local_success)) {
            echo "showToast(" . json_encode($local_success) . ", 'success');\n";
        }
        $flash = get_flash_message();
        if ($flash) {
            echo "showToast(" . json_encode($flash['text']) . ", " . json_encode($flash['type']) . ");\n";
        }
        ?>
    </script>
    <?php
}

