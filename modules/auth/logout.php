<?php
// logout.php - Destroy user session and logout
require_once __DIR__ . '/../../includes/functions.php';

// Unset all session values
$_SESSION = [];

// Destroy cookie session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

$is_admin_logout = isset($_GET['admin']) && $_GET['admin'] === '1';

// Start a clean session to set a success flash message
session_start();
set_flash_message('success', 'You have been logged out successfully.');

// Redirect to login
if ($is_admin_logout) {
    header("Location: " . get_admin_url() . "/login");
} else {
    header("Location: /login");
}
exit;
