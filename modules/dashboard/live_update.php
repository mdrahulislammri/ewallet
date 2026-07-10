require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../config/db.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user = get_logged_in_user($pdo);
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Initialise alerted array if not exists in session
if (!isset($_SESSION['alerted_requests'])) {
    $_SESSION['alerted_requests'] = [];
}

$alerts = [];

try {
    // 1. Check approved/rejected balance requests
    $stmt = $pdo->prepare("SELECT br.id, br.amount, br.status, g.name AS gateway_name FROM balance_requests br JOIN gateways g ON br.gateway_id = g.id WHERE br.user_id = ? AND br.status IN ('Approved', 'Rejected')");
    $stmt->execute([$user['id']]);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($requests as $r) {
        $alert_key = 'deposit_' . $r['id'] . '_' . $r['status'];
        if (!in_array($alert_key, $_SESSION['alerted_requests'])) {
            if ($r['status'] === 'Approved') {
                $msg = "আপনার ৳" . number_format($r['amount'], 2) . " ডিপোজিট (" . $r['gateway_name'] . ") অনুমোদিত হয়েছে!";
            } else {
                $msg = "আপনার ৳" . number_format($r['amount'], 2) . " ডিপোজিট (" . $r['gateway_name'] . ") বাতিল করা হয়েছে।";
            }
            $alerts[] = [
                'type' => 'deposit',
                'status' => $r['status'],
                'message' => $msg
            ];
            $_SESSION['alerted_requests'][] = $alert_key;
        }
    }
    
    // 2. Check approved/rejected withdrawal requests
    $stmt = $pdo->prepare("SELECT wr.id, wr.amount, wr.status, g.name AS gateway_name FROM withdrawal_requests wr JOIN gateways g ON wr.gateway_id = g.id WHERE wr.user_id = ? AND wr.status IN ('Approved', 'Rejected')");
    $stmt->execute([$user['id']]);
    $withdraws = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($withdraws as $w) {
        $alert_key = 'withdraw_' . $w['id'] . '_' . $w['status'];
        if (!in_array($alert_key, $_SESSION['alerted_requests'])) {
            if ($w['status'] === 'Approved') {
                $msg = "আপনার ৳" . number_format($w['amount'], 2) . " উইথড্র (" . $w['gateway_name'] . ") অনুমোদিত হয়েছে!";
            } else {
                $msg = "আপনার ৳" . number_format($w['amount'], 2) . " উইথড্র (" . $w['gateway_name'] . ") বাতিল করা হয়েছে।";
            }
            $alerts[] = [
                'type' => 'withdraw',
                'status' => $w['status'],
                'message' => $msg
            ];
            $_SESSION['alerted_requests'][] = $alert_key;
        }
    }
    
    echo json_encode([
        'success' => true,
        'balance' => (float)$user['balance'],
        'formatted_balance' => 'BDT ' . number_format($user['balance'], 2),
        'commission' => (float)$user['commission'],
        'formatted_commission' => 'BDT ' . number_format($user['commission'], 2),
        'alerts' => $alerts
    ]);
    exit;
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}
