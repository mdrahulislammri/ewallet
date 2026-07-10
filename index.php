<?php
// index.php - Front Controller / Central Router

require_once __DIR__ . '/includes/functions.php';

$module = $_GET['module'] ?? 'home';

// Map modules to their respective files
$modules = [
    'home'            => __DIR__ . '/modules/home/index.php',
    'services'        => __DIR__ . '/modules/services/index.php',
    'how-it-works'    => __DIR__ . '/modules/how-it-works/index.php',
    'trust'           => __DIR__ . '/modules/trust/index.php',
    'terms'           => __DIR__ . '/modules/legal/terms.php',
    'privacy'         => __DIR__ . '/modules/legal/privacy.php',
    'login'           => __DIR__ . '/modules/auth/login.php',
    'register'        => __DIR__ . '/modules/auth/register.php',
    'forgot-password' => __DIR__ . '/modules/auth/forgot-password.php',
    'logout'          => __DIR__ . '/modules/auth/logout.php',
    
    // User dashboard modules
    'dashboard'       => __DIR__ . '/modules/dashboard/index.php',
    'profile'         => __DIR__ . '/modules/profile/index.php',
    'deposit'         => __DIR__ . '/modules/deposit/add-balance.php',
    'gateway'         => __DIR__ . '/modules/deposit/gateway.php',
    'user-requests'   => __DIR__ . '/modules/deposit/user-requests.php',
    'withdraw'        => __DIR__ . '/modules/withdraw/index.php',
    'transactions'    => __DIR__ . '/modules/transactions/history.php',
    'history'         => __DIR__ . '/modules/transactions/history.php',
    'insight'         => __DIR__ . '/modules/transactions/insight.php',
    'vip'             => __DIR__ . '/modules/vip/index.php',
    
    // Admin panel modules (pointing to isolated subdomain-ready folder)
    'admin'             => __DIR__ . '/admin/index.php',
    'admin-users'       => __DIR__ . '/admin/users.php',
    'admin-kyc'         => __DIR__ . '/admin/kyc.php',
    'admin-deposits'    => __DIR__ . '/admin/deposits.php',
    'admin-withdrawals' => __DIR__ . '/admin/withdrawals.php',
    'admin-transactions'=> __DIR__ . '/admin/transactions.php',
    'admin-gateways'    => __DIR__ . '/admin/gateways.php',
    'admin-support'     => __DIR__ . '/admin/support.php',
    'admin-settings'    => __DIR__ . '/admin/settings.php',
];

if (array_key_exists($module, $modules)) {
    $file = $modules[$module];
    if (file_exists($file)) {
        require_once $file;
    } else {
        http_response_code(404);
        echo "Module file not found: " . htmlspecialchars($module);
    }
} else {
    http_response_code(404);
    echo "Module not found: " . htmlspecialchars($module);
}
?>