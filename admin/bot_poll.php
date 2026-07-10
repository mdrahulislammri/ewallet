<?php
// admin/bot_poll.php - Telegram Bot Polling script for local development

set_time_limit(0); // Run indefinitely

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/bot_handler.php';

$token = get_env('TELEGRAM_BOT_TOKEN');
$chat_id = get_env('TELEGRAM_CHAT_ID');

if (empty($token) || empty($chat_id)) {
    die("Error: TELEGRAM_BOT_TOKEN and TELEGRAM_CHAT_ID must be set in your .env file.\n");
}

echo "Telegram Bot Polling started... (Press Ctrl+C to stop)\n";

$offset_file = __DIR__ . '/bot_offset.txt';
$offset = 0;
if (file_exists($offset_file)) {
    $offset = (int)file_get_contents($offset_file);
}

while (true) {
    $url = "https://api.telegram.org/bot" . $token . "/getUpdates?timeout=30&offset=" . $offset;
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 35);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $err = curl_errno($ch);
    curl_close($ch);
    
    if ($err) {
        echo "Error polling Telegram API: " . $err . "\n";
        sleep(2);
        continue;
    }
    
    $data = json_decode($response, true);
    if (isset($data['ok']) && $data['ok'] && !empty($data['result'])) {
        foreach ($data['result'] as $update) {
            $update_id = $update['update_id'];
            echo "Processing update #" . $update_id . "\n";
            
            // Execute the bot handler action
            handle_telegram_update($update, $pdo);
            
            // Advance offset
            $offset = $update_id + 1;
            file_put_contents($offset_file, $offset);
        }
    }
    
    // Throttle briefly to avoid excessive CPU usage
    usleep(100000); // 100ms
}
