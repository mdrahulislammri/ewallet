<?php
// admin/bot_webhook.php - Telegram Webhook receiver endpoint

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/bot_handler.php';

header('Content-Type: application/json');

// Only process POST requests containing JSON body
$input = file_get_contents('php://input');
$update = json_decode($input, true);

if (empty($update)) {
    echo json_encode(['success' => false, 'message' => 'No payload']);
    exit;
}

handle_telegram_update($update, $pdo);

echo json_encode(['success' => true]);
exit;
