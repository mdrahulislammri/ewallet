<?php
// config/db.php - Secure database connection using PDO

// DB Configuration
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'ewallet');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default
define('DB_CHARSET', 'utf8mb4');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // In production, log error and show friendly message. In local dev, show error.
    error_log($e->getMessage());
    die("Database connection error: " . $e->getMessage());
}
