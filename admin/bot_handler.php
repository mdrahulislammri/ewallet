<?php
// admin/bot_handler.php - Handle Telegram callback queries (approve/reject)

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/telegram_helper.php';


/**
 * Process a Telegram Update array
 *
 * @param array $update The parsed JSON update from Telegram
 * @param PDO $pdo The database connection instance
 * @return void
 */
function handle_telegram_update($update, $pdo) {
    if (!isset($update['callback_query'])) {
        return;
    }

    $callback_query = $update['callback_query'];
    $callback_id = $callback_query['id'];
    $data = $callback_query['data'];
    $message = $callback_query['message'];
    $chat_id = $message['chat']['id'];
    $message_id = $message['message_id'];

    $token = get_setting('telegram_bot_token');
    if (empty($token)) return;

    // Helper: Answer callback query
    $answer_url = "https://api.telegram.org/bot" . $token . "/answerCallbackQuery";
    $send_msg_url = "https://api.telegram.org/bot" . $token . "/sendMessage";
    $edit_markup_url = "https://api.telegram.org/bot" . $token . "/editMessageReplyMarkup";

    $action = '';
    $type = '';
    $target_id = 0;

    // Parse callback_data: e.g. "approve_kyc_12", "reject_dep_5", "approve_wdr_8"
    if (preg_match('/^(approve|reject)_(kyc|dep|wdr)_(\d+)$/', $data, $matches)) {
        $action = $matches[1];
        $type = $matches[2];
        $target_id = (int)$matches[3];
    }

    if (empty($action) || empty($type) || $target_id <= 0) {
        // Send alert
        file_get_contents($answer_url . "?" . http_build_query([
            'callback_query_id' => $callback_id,
            'text' => 'Invalid command received.'
        ]));
        return;
    }

    if ($type === 'kyc') {
        // 1. Process KYC Approval / Rejection
        try {
            // Check current status first
            $stmt = $pdo->prepare("SELECT status FROM kyc_submissions WHERE id = ?");
            $stmt->execute([$target_id]);
            $sub = $stmt->fetch();

            if (!$sub) {
                $response_text = "KYC submission not found.";
            } elseif ($sub['status'] !== 'Pending') {
                $response_text = "This KYC submission has already been processed (Status: " . $sub['status'] . ")";
            } else {
                if ($action === 'approve') {
                    $stmt = $pdo->prepare("UPDATE kyc_submissions SET status = 'Approved', admin_feedback = NULL WHERE id = ?");
                    $stmt->execute([$target_id]);
                    $response_text = "✅ KYC submission approved successfully!";
                } else {
                    $stmt = $pdo->prepare("UPDATE kyc_submissions SET status = 'Rejected', admin_feedback = 'Rejected via Telegram Bot' WHERE id = ?");
                    $stmt->execute([$target_id]);
                    $response_text = "❌ KYC submission rejected.";
                }
                
                // Clear inline buttons from the original message
                $ch = curl_init($edit_markup_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                    'chat_id' => $chat_id,
                    'message_id' => $message_id,
                    'reply_markup' => json_encode(['inline_keyboard' => []])
                ]));
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_exec($ch);
                curl_close($ch);
            }

            // Answer Callback Alert
            file_get_contents($answer_url . "?" . http_build_query([
                'callback_query_id' => $callback_id,
                'text' => $response_text
            ]));

            // Send feedback text message
            file_get_contents($send_msg_url . "?" . http_build_query([
                'chat_id' => $chat_id,
                'text' => "<b>Notification:</b> " . $response_text . " (ID: #{$target_id})",
                'parse_mode' => 'HTML',
                'reply_to_message_id' => $message_id
            ]));

        } catch (Exception $e) {
            file_get_contents($answer_url . "?" . http_build_query([
                'callback_query_id' => $callback_id,
                'text' => 'Database Error: ' . $e->getMessage()
            ]));
        }

    } elseif ($type === 'dep') {
        // 2. Process Deposit Approval / Rejection
        try {
            // Check deposit request and user balance first
            $stmt = $pdo->prepare("
                SELECT br.*, u.balance AS user_balance, u.id AS user_id, g.name AS gateway_name
                FROM balance_requests br
                JOIN users u ON br.user_id = u.id
                JOIN gateways g ON br.gateway_id = g.id
                WHERE br.id = ?
            ");
            $stmt->execute([$target_id]);
            $request = $stmt->fetch();

            if (!$request) {
                $response_text = "Deposit request not found.";
            } elseif ($request['status'] !== 'Pending') {
                $response_text = "This deposit request has already been processed (Status: " . $request['status'] . ")";
            } else {
                if ($action === 'approve') {
                    $pdo->beginTransaction();

                    // Update request status
                    $stmt = $pdo->prepare("UPDATE balance_requests SET status = 'Approved', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$target_id]);

                    // Add balance to user
                    $new_balance = (float)$request['user_balance'] + (float)$request['amount'];
                    $stmt = $pdo->prepare("UPDATE users SET balance = ? WHERE id = ?");
                    $stmt->execute([$new_balance, $request['user_id']]);

                    // Create transaction record
                    $txid = $request['transaction_id'];
                    $desc = "Approved Deposit of ৳" . number_format($request['amount'], 2) . " via " . $request['gateway_name'] . " (Telegram)";
                    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, charge, post_balance, txid, description) VALUES (?, 'deposit', ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $request['user_id'],
                        $request['amount'],
                        $request['charge'],
                        $new_balance,
                        $txid,
                        $desc
                    ]);

                    $pdo->commit();
                    $response_text = "✅ Deposit request approved successfully!";
                } else {
                    // Reject
                    $stmt = $pdo->prepare("UPDATE balance_requests SET status = 'Rejected', admin_feedback = 'Rejected via Telegram Bot', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$target_id]);
                    $response_text = "❌ Deposit request rejected.";
                }

                // Clear inline buttons from the original message
                $ch = curl_init($edit_markup_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                    'chat_id' => $chat_id,
                    'message_id' => $message_id,
                    'reply_markup' => json_encode(['inline_keyboard' => []])
                ]));
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_exec($ch);
                curl_close($ch);
            }

            // Answer Callback Alert
            file_get_contents($answer_url . "?" . http_build_query([
                'callback_query_id' => $callback_id,
                'text' => $response_text
            ]));

            // Send feedback text message
            file_get_contents($send_msg_url . "?" . http_build_query([
                'chat_id' => $chat_id,
                'text' => "<b>Notification:</b> " . $response_text . " (ID: #{$target_id})",
                'parse_mode' => 'HTML',
                'reply_to_message_id' => $message_id
            ]));

        } catch (Exception $e) {
            if ($action === 'approve' && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            file_get_contents($answer_url . "?" . http_build_query([
                'callback_query_id' => $callback_id,
                'text' => 'Database Error: ' . $e->getMessage()
            ]));
        }
    } elseif ($type === 'wdr') {
        // 3. Process Withdrawal Approval / Rejection
        try {
            $stmt = $pdo->prepare("
                SELECT wr.*, u.username, u.balance AS user_balance, g.name AS gateway_name
                FROM withdrawal_requests wr
                JOIN users u ON wr.user_id = u.id
                JOIN gateways g ON wr.gateway_id = g.id
                WHERE wr.id = ?
            ");
            $stmt->execute([$target_id]);
            $request = $stmt->fetch();

            if (!$request) {
                $response_text = "Withdrawal request not found.";
            } elseif ($request['status'] !== 'Pending') {
                $response_text = "This withdrawal request has already been processed (Status: " . $request['status'] . ")";
            } else {
                if ($action === 'approve') {
                    $stmt = $pdo->prepare("UPDATE withdrawal_requests SET status = 'Approved', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$target_id]);
                    $response_text = "✅ Withdrawal request approved successfully!";
                } else {
                    // Reject: refund balance
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare("UPDATE withdrawal_requests SET status = 'Rejected', admin_feedback = 'Rejected via Telegram Bot', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$target_id]);
                    // Refund the deducted amount back to user
                    $refund = (float)$request['amount'] + (float)$request['charge'];
                    $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                    $stmt->execute([$refund, $request['user_id']]);
                    $pdo->commit();
                    $response_text = "❌ Withdrawal request rejected. Balance refunded.";
                }

                // Clear inline buttons
                $ch = curl_init($edit_markup_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                    'chat_id'      => $chat_id,
                    'message_id'   => $message_id,
                    'reply_markup' => json_encode(['inline_keyboard' => []])
                ]));
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_exec($ch);
                curl_close($ch);
            }

            file_get_contents($answer_url . "?" . http_build_query([
                'callback_query_id' => $callback_id,
                'text'              => $response_text
            ]));
            file_get_contents($send_msg_url . "?" . http_build_query([
                'chat_id'              => $chat_id,
                'text'                 => "<b>Notification:</b> " . $response_text . " (ID: #{$target_id})",
                'parse_mode'           => 'HTML',
                'reply_to_message_id'  => $message_id
            ]));

        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            file_get_contents($answer_url . "?" . http_build_query([
                'callback_query_id' => $callback_id,
                'text'              => 'Database Error: ' . $e->getMessage()
            ]));
        }
    }
}
