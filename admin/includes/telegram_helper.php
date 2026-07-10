<?php
// includes/telegram_helper.php - Telegram Bot notification sender helper
// Settings are stored in the `settings` DB table and managed from Admin Panel.

/**
 * Get a setting value from the settings table.
 * Falls back to get_env() if DB unavailable.
 */
function get_setting(string $key, string $default = ''): string {
    global $pdo;
    if (!isset($pdo)) return $default;
    try {
        static $cache = [];
        if (!isset($cache[$key])) {
            $st = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
            $st->execute([$key]);
            $row = $st->fetchColumn();
            $cache[$key] = ($row !== false) ? $row : $default;
        }
        return $cache[$key];
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Send HTML formatted message to Telegram Bot channel/chat.
 * Only sends if telegram_enabled = '1' in settings table.
 *
 * @param string $text          HTML-formatted text message
 * @param array|null $reply_markup Optional inline keyboard markup
 * @return bool True on success, false on failure
 */
function send_telegram_message(string $text, ?array $reply_markup = null): bool {
    // Check if Telegram is enabled from admin panel
    if (get_setting('telegram_enabled', '0') !== '1') {
        return false;  // Silently skip — disabled by admin
    }

    $token   = get_setting('telegram_bot_token');
    $chat_id = get_setting('telegram_chat_id');

    if (empty($token) || empty($chat_id)) {
        error_log("Telegram helper: bot token or chat ID not configured in Admin Settings.");
        return false;
    }

    $url     = "https://api.telegram.org/bot{$token}/sendMessage";
    $payload = [
        'chat_id'                  => $chat_id,
        'text'                     => $text,
        'parse_mode'               => 'HTML',
        'disable_web_page_preview' => true,
    ];
    if ($reply_markup !== null) {
        $payload['reply_markup'] = json_encode($reply_markup);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($payload),
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    $err      = curl_errno($ch);
    curl_close($ch);

    if ($err) {
        error_log("Telegram cURL error #{$err}");
        return false;
    }

    $res = json_decode($response, true);
    if (empty($res['ok'])) {
        error_log("Telegram API error: " . $response);
        return false;
    }

    return true;
}
