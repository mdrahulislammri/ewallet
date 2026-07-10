<?php
// modules/transactions/history.php - Transaction History with Real-Time Polling
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
$user = get_logged_in_user($pdo);

// ─── AJAX handler ────────────────────────────────────────────────────────────
// Same file handles JSON requests when ?ajax=1 is present
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, no-store, must-revalidate');

    $type   = trim($_GET['type']   ?? '');
    $status = trim($_GET['status'] ?? '');
    $search = trim($_GET['search'] ?? '');
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 20;
    $offset = ($page - 1) * $limit;

    // Build UNION across all three tables. Outer WHERE handles type/status/search filters.
    $uid = $user['id'];
    $union_sql = "
        SELECT txid, type, amount, charge, post_balance, description, created_at, 'success' AS status
        FROM transactions WHERE user_id = ?
        UNION ALL
        SELECT br.transaction_id AS txid, 'deposit' AS type, br.amount, br.charge, 0 AS post_balance,
               CONCAT(g.name, ' Deposit') AS description, br.created_at, LOWER(br.status) AS status
        FROM balance_requests br
        JOIN gateways g ON br.gateway_id = g.id
        WHERE br.user_id = ? AND br.status != 'Approved'
        UNION ALL
        SELECT CONCAT('WD', LPAD(wr.id, 8, '0')) AS txid, 'withdraw' AS type, wr.amount, wr.charge, 0 AS post_balance,
               CONCAT(g.name, ' Withdrawal') AS description, wr.created_at, LOWER(wr.status) AS status
        FROM withdrawal_requests wr
        JOIN gateways g ON wr.gateway_id = g.id
        WHERE wr.user_id = ? AND wr.status != 'Approved'
    ";
    $base_params = [$uid, $uid, $uid];

    $outer_where  = [];
    $outer_params = $base_params;
    if ($type   !== '') { $outer_where[] = 'type = ?';   $outer_params[] = $type; }
    if ($status !== '') { $outer_where[] = 'status = ?'; $outer_params[] = strtolower($status); }
    if ($search !== '') {
        $outer_where[] = '(txid LIKE ? OR description LIKE ?)';
        $outer_params[] = "%$search%";
        $outer_params[] = "%$search%";
    }
    $outer_where_sql = empty($outer_where) ? '1=1' : implode(' AND ', $outer_where);

    try {
        $stmt = $pdo->prepare("SELECT * FROM ($union_sql) AS combined WHERE $outer_where_sql ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($outer_params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $cnt_stmt = $pdo->prepare("SELECT COUNT(*) FROM ($union_sql) AS combined WHERE $outer_where_sql");
        $cnt_stmt->execute($outer_params);
        $total = (int)$cnt_stmt->fetchColumn();

        $new_stmt = $pdo->prepare("SELECT id FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
        $new_stmt->execute([$uid]);
        $newest = $new_stmt->fetchColumn();

        echo json_encode([
            'success'      => true,
            'transactions' => $rows,
            'total'        => $total,
            'has_more'     => ($offset + $limit) < $total,
            'newest_id'    => $newest ?: null,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ─── Normal page load ─────────────────────────────────────────────────────────
$active_type   = trim($_GET['type']   ?? '');
$active_status = trim($_GET['status'] ?? '');
$search_q      = trim($_GET['search'] ?? '');
$page          = max(1, (int)($_GET['page'] ?? 1));
$limit         = 20;
$offset        = ($page - 1) * $limit;

$uid = $user['id'];
$union_sql = "
    SELECT txid, type, amount, charge, post_balance, description, created_at, 'success' AS status
    FROM transactions WHERE user_id = ?
    UNION ALL
    SELECT br.transaction_id AS txid, 'deposit' AS type, br.amount, br.charge, 0 AS post_balance,
           CONCAT(g.name, ' Deposit') AS description, br.created_at, LOWER(br.status) AS status
    FROM balance_requests br
    JOIN gateways g ON br.gateway_id = g.id
    WHERE br.user_id = ? AND br.status != 'Approved'
    UNION ALL
    SELECT CONCAT('WD', LPAD(wr.id, 8, '0')) AS txid, 'withdraw' AS type, wr.amount, wr.charge, 0 AS post_balance,
           CONCAT(g.name, ' Withdrawal') AS description, wr.created_at, LOWER(wr.status) AS status
    FROM withdrawal_requests wr
    JOIN gateways g ON wr.gateway_id = g.id
    WHERE wr.user_id = ? AND wr.status != 'Approved'
";
$base_params = [$uid, $uid, $uid];

$outer_where  = [];
$outer_params = $base_params;
if ($active_type   !== '') { $outer_where[] = 'type = ?';   $outer_params[] = $active_type; }
if ($active_status !== '') { $outer_where[] = 'status = ?'; $outer_params[] = strtolower($active_status); }
if ($search_q      !== '') {
    $outer_where[] = '(txid LIKE ? OR description LIKE ?)';
    $outer_params[] = "%$search_q%";
    $outer_params[] = "%$search_q%";
}
$outer_where_sql = empty($outer_where) ? '1=1' : implode(' AND ', $outer_where);

try {
    $stmt = $pdo->prepare("SELECT * FROM ($union_sql) AS combined WHERE $outer_where_sql ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
    $stmt->execute($outer_params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $cnt_stmt = $pdo->prepare("SELECT COUNT(*) FROM ($union_sql) AS combined WHERE $outer_where_sql");
    $cnt_stmt->execute($outer_params);
    $total_count = (int)$cnt_stmt->fetchColumn();
    $has_more    = ($offset + $limit) < $total_count;
} catch (PDOException $e) {
    $transactions = [];
    $total_count  = 0;
    $has_more     = false;
}

// ─── i18n ─────────────────────────────────────────────────────────────────────
$lang = $_COOKIE['lang'] ?? 'en';
$translations = [
    'bn' => [
        'transactions'       => 'লেনদেন সমূহ',
        'transaction_history'=> 'লেনদেনের ইতিহাস',
        'no_transactions_yet'=> 'এখনো কোনো লেনদেন হয়নি',
        'no_transactions_desc'=> 'আপনার অ্যাকাউন্টের যেকোনো কার্যকলাপ এখানে প্রদর্শিত হবে।',
        'deposit_added'      => 'ডিপোজিট যুক্ত হয়েছে',
        'deposit'            => 'ডিপোজিট',
        'withdrawal_debited' => 'উইথড্র ডেবিট হয়েছে',
        'withdraw'           => 'উইথড্র',
        'commission_received'=> 'কমিশন অর্জিত হয়েছে',
        'commission'         => 'কমিশন',
        'transfer_sent'      => 'টাকা পাঠানো হয়েছে',
        'transfer'           => 'ট্রান্সফার',
        'transfer_received'  => 'টাকা পাওয়া গেছে',
        'system'             => 'সিস্টেম',
        'add_balance'        => 'ব্যালেন্স যুক্তকরণ',
        'withdrawal_payout'  => 'উইথড্র পেআউট',
        'description'        => 'বিবরণ',
        'hello'              => 'হ্যালো',
        'welcome_back'       => 'স্বাগতম!',
        'home'               => 'হোম',
        'history'            => 'ইতিহাস',
        'vip'                => 'ভিআইপি',
        'insight'            => 'ইনসাইট',
        'account'            => 'অ্যাকাউন্ট',
        'app'                => 'অ্যাপ',
        'success'            => 'সফল',
        'pending'            => 'অপেক্ষমান',
        'rejected'           => 'বাতিল',
        'failed'             => 'ব্যর্থ',
        'all'                => 'সব',
        'filter_type'        => 'ধরন',
        'filter_status'      => 'অবস্থা',
        'search_placeholder' => 'TXID বা বিবরণ খুঁজুন...',
        'load_more'          => 'আরো দেখুন',
        'new_tx_toast'       => 'নতুন লেনদেন হয়েছে! পেজ রিফ্রেশ হচ্ছে...',
        'dashboard'          => 'ড্যাশবোর্ড',
        'refund'             => 'রিফান্ড',
    ],
    'en' => [
        'transactions'       => 'Transactions',
        'transaction_history'=> 'Transaction History',
        'no_transactions_yet'=> 'No Transactions Yet',
        'no_transactions_desc'=> 'Any activity on your account will appear here.',
        'deposit_added'      => 'Deposit Added',
        'deposit'            => 'Deposit',
        'withdrawal_debited' => 'Withdrawal Debited',
        'withdraw'           => 'Withdraw',
        'commission_received'=> 'Commission Received',
        'commission'         => 'Commission',
        'transfer_sent'      => 'Transfer Sent',
        'transfer'           => 'Transfer',
        'transfer_received'  => 'Transfer Received',
        'system'             => 'System',
        'add_balance'        => 'Add Balance',
        'withdrawal_payout'  => 'Withdrawal Payout',
        'description'        => 'Description',
        'hello'              => 'Hello',
        'welcome_back'       => 'Welcome Back!',
        'home'               => 'Home',
        'history'            => 'History',
        'vip'                => 'VIP',
        'insight'            => 'Insight',
        'account'            => 'Account',
        'app'                => 'App',
        'success'            => 'Success',
        'pending'            => 'Pending',
        'rejected'           => 'Rejected',
        'failed'             => 'Failed',
        'all'                => 'All',
        'filter_type'        => 'Type',
        'filter_status'      => 'Status',
        'search_placeholder' => 'Search TXID or description...',
        'load_more'          => 'Load More',
        'new_tx_toast'       => 'New transaction detected! Refreshing...',
        'dashboard'          => 'Dashboard',
        'refund'             => 'Refund',
    ]
];
function __($key) {
    global $translations, $lang;
    return $translations[$lang][$key] ?? $translations['bn'][$key] ?? $key;
}

// Helper: build status badge HTML
function tx_status_badge($status) {
    switch (strtolower($status ?? 'success')) {
        case 'pending':
            return '<span class="tx-badge-pending"><span class="tx-dot bg-amber-400"></span>' . __('pending') . '</span>';
        case 'rejected':
        case 'failed':
            return '<span class="tx-badge-rejected"><span class="tx-dot bg-rose-500"></span>' . __('rejected') . '</span>';
        default:
            return '<span class="tx-badge-success"><span class="tx-dot bg-emerald-500"></span>' . __('success') . '</span>';
    }
}

// Helper: build single transaction card HTML (used both in PHP render and JS re-render)
function tx_card_html($t, $index = 0) {
    $type      = $t['type'] ?? 'system';
    $status    = strtolower($t['status'] ?? 'success');
    $is_credit = in_array($type, ['deposit', 'transfer_receive', 'commission', 'system']);
    $is_failed = in_array($status, ['rejected', 'failed']);

    $gradient  = $is_credit ? 'from-emerald-400 to-emerald-600' : 'from-rose-400 to-rose-600';
    $amt_class = $is_credit ? 'text-emerald-600' : 'text-rose-500';
    $amt_pfx   = $is_credit ? '+৳' : '-৳';
    $date_str  = date('d/m/Y', strtotime($t['created_at']));

    $description = $t['description'] ?? '';
    switch ($type) {
        case 'deposit':         $title = __('add_balance');        break;
        case 'withdraw':        $title = __('withdrawal_payout');  $is_credit = false; break;
        case 'transfer_send':   $title = __('transfer_sent');      $is_credit = false; break;
        case 'transfer_receive':$title = __('transfer_received');  break;
        case 'commission':      $title = __('commission_received'); break;
        case 'system':
            $title = __('refund');
            if (strpos($description, '-') !== false || stripos($description, 'Deduct') !== false || stripos($description, 'Fee') !== false) {
                $is_credit = false;
            }
            break;
        default:
            $title  = ucfirst(str_replace('_', ' ', $type));
    }
    $gateway = 'System';
    if (stripos($description, 'bkash') !== false) {
        $gateway = 'bKash';
    } else if (stripos($description, 'nagad') !== false) {
        $gateway = 'Nagad';
    } else if (stripos($description, 'rocket') !== false) {
        $gateway = 'Rocket';
    } else if (stripos($description, 'binance') !== false) {
        $gateway = 'Binance Pay';
    } else if ($type === 'transfer_send' || $type === 'transfer_receive') {
        $gateway = 'Wallet Transfer';
    } else if (!empty($description)) {
        // For pending deposits/withdrawals, description already contains gateway name
        $gateway = $description;
    }

    // Recalculate prefix/gradient since type reassignment above may change is_credit
    if ($is_failed) {
        $gradient  = 'from-slate-300 to-slate-400';
        $amt_class = 'text-slate-400';
        $amt_pfx   = $is_credit ? '+৳' : '-৳';
    } else {
        $gradient  = $is_credit ? 'from-emerald-400 to-emerald-600' : 'from-rose-400 to-rose-600';
        $amt_class = $is_credit ? 'text-emerald-600' : 'text-rose-500';
        $amt_pfx   = $is_credit ? '+৳' : '-৳';
    }

    $card_class = 'tx-row w-full rounded-2xl pl-5 pr-4 py-4 bg-card border shadow-soft text-left nav-transition animate-tx-slide cursor-pointer';
    if ($is_failed) $card_class .= ' is-failed';

    $delay = $index * 45;
    $badge = tx_status_badge($status);
    // Only show description footer for completed transactions (not for pending/rejected deposit/withdrawal)
    $show_desc = !empty($t['description']) && $status === 'success' && $gateway !== $description;
    $desc  = $show_desc ? '<div class="text-[10px] text-slate-500 mt-2 pt-2 border-t border-dashed border-slate-100 font-medium">' . __('description') . ': ' . esc($t['description']) . '</div>' : '';

    $credit_icon = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="m7 7 10 10"/><path d="M17 7v10H7"/></svg>';
    $debit_icon  = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="m7 17 10-10"/><path d="M7 7h10v10"/></svg>';
    $icon = $is_credit ? $credit_icon : $debit_icon;

    // Build data-tx JSON for detail modal
    $tx_data = json_encode([
        'txid'         => $t['txid'] ?? '',
        'type'         => $type,
        'amount'       => $t['amount'] ?? 0,
        'charge'       => $t['charge'] ?? 0,
        'post_balance' => $t['post_balance'] ?? 0,
        'description'  => $t['description'] ?? '',
        'created_at'   => $t['created_at'] ?? '',
        'status'       => $status,
        'gateway'      => $gateway,
        'title'        => $title,
    ], JSON_HEX_QUOT | JSON_HEX_APOS);

    return <<<HTML
<div class="{$card_class}" style="animation-delay:{$delay}ms" onclick="openTxDetail(this)" data-tx='{$tx_data}'>
  <div class="flex items-center justify-between gap-3">
    <div class="flex items-center gap-3 min-w-0">
      <div class="relative h-12 w-12 rounded-2xl bg-gradient-to-br {$gradient} text-white flex items-center justify-center shadow-glow shrink-0">
        {$icon}
      </div>
      <div class="min-w-0">
        <div class="text-sm font-bold truncate text-slate-800">{$title}</div>
        <div class="text-[11px] text-muted-foreground flex items-center gap-2 mt-0.5">
          <span>{$gateway}</span>
          <span class="opacity-50">·</span>
          <span>{$date_str}</span>
        </div>
        <div class="text-[10px] text-muted-foreground/80 font-mono mt-1 truncate">
          # {$t['txid']}
        </div>
      </div>
    </div>
    <div class="text-right shrink-0">
      <div class="text-base font-extrabold {$amt_class} animate-amount-pop">{$amt_pfx}
HTML . number_format($t['amount'], 2) . <<<HTML
      </div>
      {$badge}
    </div>
  </div>
  {$desc}
</div>
HTML;
}
?>
<?php
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark';
?>
<!DOCTYPE html><html class="<?php echo $theme === 'dark' ? 'dark' : ''; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/assets/css/dashboard.css">
<title><?php echo __('transactions'); ?> — E-Wallet</title>
<meta name="description" content="Transaction history.">
<style>
/* ── Real-time & animation additions ── */
@keyframes tx-slide {
  from { opacity:0; transform:translateY(14px); }
  to   { opacity:1; transform:translateY(0); }
}
.animate-tx-slide {
  animation: tx-slide 0.35s ease forwards;
  opacity:0;
}
@keyframes amount-pop {
  0%   { transform:scale(1); }
  50%  { transform:scale(1.1); }
  100% { transform:scale(1); }
}
.animate-amount-pop { animation: amount-pop 0.45s ease; }

/* Failed / rejected card border */
.tx-row.is-failed {
  border-color: hsl(0 84% 60% / 0.35) !important;
  background: hsl(0 84% 60% / 0.04) !important;
}

/* Status badges */
.tx-badge-success,
.tx-badge-pending,
.tx-badge-rejected {
  margin-top:4px;
  display:inline-flex;
  align-items:center;
  gap:4px;
  font-size:9px;
  font-weight:700;
  text-transform:capitalize;
  padding:2px 8px;
  border-radius:9999px;
}
.tx-badge-success  { background:rgb(16 185 129 / .12); color:#059669; }
.tx-badge-pending  { background:rgb(245 158 11 / .12); color:#d97706; }
.tx-badge-rejected { background:rgb(239 68 68  / .12); color:#dc2626; }
.tx-dot { display:inline-block; width:6px; height:6px; border-radius:50%; }

/* Filter chips */
.tx-filter-btn {
  flex-shrink:0;
  padding:5px 14px;
  border-radius:9999px;
  font-size:12px;
  font-weight:600;
  border:1.5px solid transparent;
  background:var(--card);
  color:var(--muted-foreground);
  cursor:pointer;
  transition:all .2s;
  white-space:nowrap;
}
.tx-filter-btn.active,
.tx-filter-btn:hover {
  background:var(--primary);
  color:#fff;
  border-color:var(--primary);
}

/* Status filter chips */
.tx-status-btn {
  flex-shrink:0;
  padding:4px 12px;
  border-radius:9999px;
  font-size:11px;
  font-weight:600;
  border:1.5px solid transparent;
  background:var(--card);
  color:var(--muted-foreground);
  cursor:pointer;
  transition:all .2s;
  white-space:nowrap;
}
.tx-status-btn.active { background:var(--foreground); color:var(--background); border-color:var(--foreground); }
.tx-status-btn.s-success.active  { background:#059669; color:#fff; border-color:#059669; }
.tx-status-btn.s-pending.active  { background:#d97706; color:#fff; border-color:#d97706; }
.tx-status-btn.s-rejected.active { background:#dc2626; color:#fff; border-color:#dc2626; }

/* Search box */
.tx-search-wrap { position:relative; }
.tx-search-wrap svg { position:absolute; left:12px; top:50%; transform:translateY(-50%); pointer-events:none; color:var(--muted-foreground); }
#tx-search {
  width:100%;
  padding:9px 12px 9px 36px;
  border-radius:14px;
  border:1.5px solid var(--border);
  background:var(--card);
  color:var(--foreground);
  font-size:13px;
  outline:none;
  transition:border-color .2s;
}
#tx-search:focus { border-color:var(--primary); }

/* Toast */
#tx-toast {
  position:fixed;
  bottom:100px;
  left:50%;
  transform:translateX(-50%) translateY(20px);
  background:var(--foreground);
  color:var(--background);
  padding:10px 20px;
  border-radius:12px;
  font-size:13px;
  font-weight:600;
  z-index:9999;
  opacity:0;
  pointer-events:none;
  transition:opacity .3s, transform .3s;
  white-space:nowrap;
  max-width:90vw;
}
#tx-toast.show {
  opacity:1;
  transform:translateX(-50%) translateY(0);
}

/* Live indicator */
.tx-live-dot {
  display:inline-flex;
  align-items:center;
  gap:5px;
  font-size:11px;
  color:var(--muted-foreground);
}
.tx-live-dot span.dot {
  width:7px; height:7px; border-radius:50%; background:#22c55e;
  animation: live-pulse 1.4s ease-in-out infinite;
}
@keyframes live-pulse {
  0%,100% { opacity:1; transform:scale(1); }
  50%      { opacity:.4; transform:scale(.75); }
}

/* Load more button */
#load-more-btn {
  width:100%;
  padding:11px;
  border-radius:14px;
  border:1.5px dashed var(--border);
  background:transparent;
  color:var(--muted-foreground);
  font-size:13px;
  font-weight:600;
  cursor:pointer;
  transition:all .2s;
  margin-top:8px;
}
#load-more-btn:hover { background:var(--accent); color:var(--foreground); border-style:solid; }
#load-more-btn:disabled { opacity:.5; cursor:not-allowed; }
</style>
</head>
<body>
<div class="min-h-screen bg-gradient-soft pb-24">

<?php // ── Header (same as original) ──────────────────────────────────────── ?>
<header class="sticky top-0 z-30 text-white shadow-soft bg-gradient-card">
  <div class="mx-auto max-w-2xl px-4 py-4 flex items-center justify-between">
    <button id="menu-toggle-btn" class="h-10 w-10 rounded-full glass-dark flex items-center justify-center">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-menu h-5 w-5" aria-hidden="true"><path d="M4 5h16"/><path d="M4 12h16"/><path d="M4 19h16"/></svg>
    </button>
    <div class="text-center">
      <div class="text-[11px] opacity-80"><?php echo __('hello'); ?>, <?php echo esc($user['full_name'] ?: $user['username']); ?></div>
      <div class="text-sm font-semibold flex items-center justify-center gap-1.5">
        <?php echo __('welcome_back'); ?>
        <span class="inline-flex items-center gap-1 text-[9px] font-bold px-1.5 py-0.5 rounded-full ring-1 ring-white/30 bg-white/20 uppercase tracking-wider">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-crown h-2.5 w-2.5" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
          <?php echo esc($user['vip_status']); ?>
        </span>
      </div>
    </div>
    <div class="flex items-center gap-2">
      <button id="notif-toggle-btn" class="relative h-11 w-11 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center transition-all duration-300 hover:bg-white/20 hover:scale-105 active:scale-95 shadow-glow group" aria-label="Notifications">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-bell h-[22px] w-[22px] text-white" aria-hidden="true"><path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/></svg>
      </button>
    </div>
  </div>
</header>

<main class="mx-auto max-w-2xl px-4 py-5 animate-fade-up">
  <div class="space-y-4">

    <?php // ── Page title + live indicator ──────────────────────────────── ?>
    <div class="flex items-center justify-between -mt-1 mb-1">
      <div class="flex items-center gap-3">
        <a href="/dashboard" aria-label="Back" class="h-10 w-10 rounded-full bg-card border shadow-soft flex items-center justify-center text-foreground hover:bg-accent transition">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left h-5 w-5" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
        </a>
        <h1 class="text-xl font-bold"><?php echo __('transaction_history'); ?></h1>
      </div>
      <div class="tx-live-dot" id="live-indicator" title="Auto-refresh every 10s">
        <span class="dot"></span>Live
      </div>
    </div>

    <?php // ── Transaction list ──────────────────────────────────────────── ?>
    <div id="tx-list" class="space-y-2.5">
      <?php if (empty($transactions)): ?>
        <div id="tx-empty" class="rounded-2xl border bg-card p-8 text-center text-sm text-muted-foreground">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-inbox h-8 w-8 mx-auto opacity-60 mb-2" aria-hidden="true"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
          <?php echo __('no_transactions_yet'); ?>
          <div class="text-xs mt-1 opacity-60"><?php echo __('no_transactions_desc'); ?></div>
        </div>
      <?php else: ?>
        <?php foreach ($transactions as $i => $t): ?>
          <?php echo tx_card_html($t, $i); ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <?php // ── Load More button ──────────────────────────────────────────── ?>
    <?php if ($has_more): ?>
    <button id="load-more-btn" data-page="<?php echo $page + 1; ?>">
      <?php echo __('load_more'); ?> (<?php echo $total_count - count($transactions); ?> বাকি)
    </button>
    <?php endif; ?>

  </div>
</main>

<?php // ── Bottom nav (same as original) ─────────────────────────────────── ?>
<nav class="fixed bottom-0 left-0 right-0 z-30 border-t bg-card/95 backdrop-blur-md">
  <div class="mx-auto max-w-2xl px-4 py-2 flex items-center justify-around relative">
    <a class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-muted-foreground hover:text-primary" href="/dashboard">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
      <span class="text-[10px] font-medium"><?php echo __('home'); ?></span>
    </a>
    <a href="." class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-primary scale-110 active" aria-current="page">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/></svg>
      <span class="text-[10px] font-medium"><?php echo __('history'); ?></span>
    </a>
    <a href="/dashboard/vip" class="relative -mt-8 h-16 w-16 rounded-full vip-holo flex items-center justify-center shadow-card text-white ring-4 ring-background ring-pulse">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-7 w-7 drop-shadow" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
      <span class="absolute -bottom-5 text-[10px] font-bold text-primary"><?php echo __('vip'); ?></span>
    </a>
    <a href="/dashboard/insight" class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-muted-foreground hover:text-primary">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
      <span class="text-[10px] font-medium"><?php echo __('insight'); ?></span>
    </a>
    <a href="/dashboard/account" class="flex flex-col items-center gap-0.5 px-2 py-1.5 transition text-muted-foreground hover:text-primary">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      <span class="text-[10px] font-medium"><?php echo __('account'); ?></span>
    </a>
  </div>
</nav>

<?php // ── Sidebar (same as original) ────────────────────────────────────── ?>
<div id="sidebar-drawer" class="fixed inset-0 z-50 flex hidden">
  <div id="sidebar-overlay" class="flex-1 bg-foreground/40 backdrop-blur-sm animate-fade-up"></div>
  <aside class="w-80 max-w-[85vw] bg-card shadow-card overflow-y-auto animate-scale-in relative">
    <div class="relative p-5 bg-gradient-card text-white overflow-hidden">
      <div class="relative flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="relative h-12 w-12 rounded-full bg-white/20 backdrop-blur-md ring-2 ring-white/30 flex items-center justify-center text-lg font-bold">
            <?php echo strtoupper(substr(esc($user['full_name'] ?: $user['username']), 0, 1)); ?>
          </div>
          <div>
            <div class="font-semibold"><?php echo esc($user['full_name'] ?: $user['username']); ?></div>
            <div class="text-xs opacity-80 font-mono">EW-<?php echo str_pad($user['id'], 6, '0', STR_PAD_LEFT); ?></div>
          </div>
        </div>
        <button id="sidebar-close-btn" class="h-9 w-9 rounded-full glass-dark flex items-center justify-center">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
      </div>
    </div>
    <div class="p-3 space-y-1">
      <a href="/dashboard" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-accent transition text-sm font-medium">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
        <?php echo __('home'); ?>
      </a>
      <a href="/dashboard/add-balance" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-accent transition text-sm font-medium">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 12h8"/><path d="M12 8v8"/></svg>
        <?php echo __('add_balance'); ?>
      </a>
      <a href="/dashboard/withdraw" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-accent transition text-sm font-medium">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 9-6-6-6 6"/><path d="M12 3v14"/><path d="M5 21h14"/></svg>
        <?php echo __('withdraw'); ?>
      </a>
      <a href="/dashboard/account" class="flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-accent transition text-sm font-medium">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <?php echo __('account'); ?>
      </a>
    </div>
  </aside>
</div>

<?php // ── Toast notification ─────────────────────────────────────────────── ?>
<div id="tx-toast"></div>

<script>
(function () {
'use strict';

// ── State ────────────────────────────────────────────────────────────────────
let activeType   = '<?php echo esc($active_type); ?>';
let activeStatus = '<?php echo esc($active_status); ?>';
let searchVal    = '<?php echo esc($search_q); ?>';
let currentPage  = <?php echo $page; ?>;
let hasMore      = <?php echo $has_more ? 'true' : 'false'; ?>;
let newestId     = null;  // populated after first poll
let pollTimer    = null;
let searchTimer  = null;
const POLL_MS    = 10000; // 10 seconds

// ── Helpers ──────────────────────────────────────────────────────────────────
function buildUrl(extra) {
    const p = new URLSearchParams();
    if (activeType)   p.set('type',   activeType);
    if (activeStatus) p.set('status', activeStatus);
    if (searchVal)    p.set('search', searchVal);
    Object.assign(extra || {}, {});
    for (const [k,v] of Object.entries(extra || {})) p.set(k, v);
    return window.location.pathname + (p.toString() ? '?' + p.toString() : '');
}

function showToast(msg) {
    const t = document.getElementById('tx-toast');
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3500);
}

// ── Fetch (AJAX) transactions ─────────────────────────────────────────────────
function fetchTx(page, append) {
    const p = new URLSearchParams({ ajax: 1, page });
    if (activeType)   p.set('type',   activeType);
    if (activeStatus) p.set('status', activeStatus);
    if (searchVal)    p.set('search', searchVal);

    return fetch(window.location.pathname + '?' + p.toString(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(r => r.json());
}

// ── Render a single card from JSON data ───────────────────────────────────────
function renderCard(t, index) {
    const type     = t.type || 'system';
    const status   = (t.status || 'success').toLowerCase();
    const isCredit = ['deposit','transfer_receive','commission','system'].includes(type);
    const isFailed = ['rejected','failed'].includes(status);

    const gradient  = isFailed ? 'from-slate-300 to-slate-400' : (isCredit ? 'from-emerald-400 to-emerald-600' : 'from-rose-400 to-rose-600');
    const amtClass  = isFailed ? 'text-slate-400' : (isCredit ? 'text-emerald-600' : 'text-rose-500');
    const amtPfx    = isCredit ? '+৳' : '-৳';
    const amt       = parseFloat(t.amount).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    const created = new Date(t.created_at.replace(' ', 'T'));
    const dateStr = [
        String(created.getDate()).padStart(2,'0'),
        String(created.getMonth()+1).padStart(2,'0'),
        created.getFullYear()
    ].join('/');

    const titles = {
        deposit:          '<?php echo addslashes(__('add_balance')); ?>',
        withdraw:         '<?php echo addslashes(__('withdrawal_payout')); ?>',
        transfer_send:    '<?php echo addslashes(__('transfer_sent')); ?>',
        transfer_receive: '<?php echo addslashes(__('transfer_received')); ?>',
        commission:       '<?php echo addslashes(__('commission_received')); ?>',
        system:           '<?php echo addslashes(__('refund')); ?>',
    };
    const title  = titles[type]  || type.replace(/_/g,' ');

    const description = t.description || '';
    let gateway = 'System';
    if (description.includes('via bKash') || description.toLowerCase().includes('bkash')) {
        gateway = 'bKash';
    } else if (description.includes('via Nagad') || description.toLowerCase().includes('nagad')) {
        gateway = 'Nagad';
    } else if (description.includes('via Rocket') || description.toLowerCase().includes('rocket')) {
        gateway = 'Rocket';
    } else if (description.includes('via Binance') || description.toLowerCase().includes('binance')) {
        gateway = 'Binance Pay';
    } else if (type === 'transfer_send' || type === 'transfer_receive') {
        gateway = 'Wallet Transfer';
    }

    const badges = {
        success:  `<span class="tx-badge-success"><span class="tx-dot bg-emerald-500"></span><?php echo __('success'); ?></span>`,
        pending:  `<span class="tx-badge-pending"><span class="tx-dot bg-amber-400"></span><?php echo __('pending'); ?></span>`,
        rejected: `<span class="tx-badge-rejected"><span class="tx-dot bg-rose-500"></span><?php echo __('rejected'); ?></span>`,
        failed:   `<span class="tx-badge-rejected"><span class="tx-dot bg-rose-500"></span><?php echo __('failed'); ?></span>`,
    };
    const badge = badges[status] || badges.success;

    const creditIcon = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="m7 7 10 10"/><path d="M17 7v10H7"/></svg>`;
    const debitIcon  = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="m7 17 10-10"/><path d="M7 7h10v10"/></svg>`;
    const icon = isCredit ? creditIcon : debitIcon;

    const desc = t.description
        ? `<div class="text-[10px] text-slate-500 mt-2 pt-2 border-t border-dashed border-slate-100 font-medium"><?php echo __('description'); ?>: ${t.description}</div>`
        : '';

    const div = document.createElement('div');
    div.className = 'tx-row w-full rounded-2xl pl-5 pr-4 py-4 bg-card border shadow-soft text-left nav-transition animate-tx-slide cursor-pointer' + (isFailed ? ' is-failed' : '');
    div.setAttribute('data-tx', JSON.stringify(t));
    div.style.animationDelay = (index * 45) + 'ms';
    div.innerHTML = `
      <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="relative h-12 w-12 rounded-2xl bg-gradient-to-br ${gradient} text-white flex items-center justify-center shadow-glow shrink-0">${icon}</div>
          <div class="min-w-0">
            <div class="text-sm font-bold truncate text-slate-800">${title}</div>
            <div class="text-[11px] text-muted-foreground flex items-center gap-2 mt-0.5">
              <span class="inline-flex items-center gap-1">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3 w-3"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"/><path d="M20 2v4"/><path d="M22 4h-4"/><circle cx="4" cy="20" r="2"/></svg>
                ${method}
              </span>
              <span class="opacity-50">·</span>
              <span class="inline-flex items-center gap-1">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3 w-3"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>
                ${dateStr}
              </span>
            </div>
            <div class="text-[10px] text-muted-foreground/80 font-mono mt-1 truncate inline-flex items-center gap-1">
              <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-2.5 w-2.5"><line x1="4" x2="20" y1="9" y2="9"/><line x1="4" x2="20" y1="15" y2="15"/><line x1="10" x2="8" y1="3" y2="21"/><line x1="16" x2="14" y1="3" y2="21"/></svg>
              ${t.txid}
            </div>
          </div>
        </div>
        <div class="text-right shrink-0">
          <div class="text-base font-extrabold ${amtClass} animate-amount-pop">${amtPfx}${amt}</div>
          ${badge}
        </div>
      </div>
      ${desc}`;
    return div;
}

// ── Reload the list (replace all) ─────────────────────────────────────────────
function reloadList() {
    currentPage = 1;
    fetchTx(1, false).then(data => {
        if (!data.success) return;
        const list = document.getElementById('tx-list');
        list.innerHTML = '';
        if (data.transactions.length === 0) {
            list.innerHTML = `<div class="rounded-2xl border bg-card p-8 text-center text-sm text-muted-foreground">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-8 w-8 mx-auto opacity-60 mb-2"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
              <?php echo __('no_transactions_yet'); ?>
            </div>`;
        } else {
            data.transactions.forEach((t, i) => list.appendChild(renderCard(t, i)));
        }
        hasMore = data.has_more;
        updateLoadMore(data);
        if (data.newest_id) newestId = data.newest_id;
    }).catch(() => {});
}

// ── Load more (append) ────────────────────────────────────────────────────────
function loadMore() {
    const btn = document.getElementById('load-more-btn');
    if (!btn || !hasMore) return;
    btn.disabled = true;
    btn.textContent = '...';
    const nextPage = currentPage + 1;
    fetchTx(nextPage, true).then(data => {
        if (!data.success) { btn.disabled = false; return; }
        const list = document.getElementById('tx-list');
        const startIdx = list.children.length;
        data.transactions.forEach((t, i) => list.appendChild(renderCard(t, startIdx + i)));
        currentPage = nextPage;
        hasMore     = data.has_more;
        updateLoadMore(data);
    }).catch(() => { btn.disabled = false; });
}

function updateLoadMore(data) {
    let btn = document.getElementById('load-more-btn');
    const list = document.getElementById('tx-list');
    if (hasMore) {
        if (!btn) {
            btn = document.createElement('button');
            btn.id = 'load-more-btn';
            btn.addEventListener('click', loadMore);
            list.parentNode.insertBefore(btn, list.nextSibling);
        }
        btn.disabled    = false;
        btn.textContent = '<?php echo __('load_more'); ?> (' + (data.total - (currentPage * 20)) + ' বাকি)';
    } else if (btn) {
        btn.remove();
    }
}

// ── Real-time polling ─────────────────────────────────────────────────────────
function poll() {
    fetchTx(1, false).then(data => {
        if (!data.success) return;
        if (newestId === null) {
            newestId = data.newest_id;
            return;
        }
        if (data.newest_id && data.newest_id != newestId) {
            newestId = data.newest_id;
            showToast('<?php echo __('new_tx_toast'); ?>');
            setTimeout(reloadList, 1200);
        }
    }).catch(() => {});
}

function startPolling() {
    stopPolling();
    pollTimer = setInterval(poll, POLL_MS);
    poll(); // immediate check
}
function stopPolling()  { if (pollTimer) { clearInterval(pollTimer); pollTimer = null; } }

document.addEventListener('visibilitychange', () => {
    document.hidden ? stopPolling() : startPolling();
});



// ── Load more button ──────────────────────────────────────────────────────────
const lmBtn = document.getElementById('load-more-btn');
if (lmBtn) lmBtn.addEventListener('click', loadMore);

// ── Sidebar toggle ────────────────────────────────────────────────────────────
const sidebar = document.getElementById('sidebar-drawer');
const overlay = document.getElementById('sidebar-overlay');
document.getElementById('menu-toggle-btn')?.addEventListener('click', () => sidebar.classList.toggle('hidden'));
document.getElementById('sidebar-close-btn')?.addEventListener('click', () => sidebar.classList.add('hidden'));
overlay?.addEventListener('click', () => sidebar.classList.add('hidden'));

// ── Init ──────────────────────────────────────────────────────────────────────
startPolling();

})();
</script>

<!-- Real-time live update polling system -->
<script>
function initLiveUpdates() {
    if (!document.getElementById('live-toast-styles')) {
        const style = document.createElement('style');
        style.id = 'live-toast-styles';
        style.textContent = `
            .live-toast-card {
                animation: toast-slide-in 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
            }
            @keyframes toast-slide-in {
                from { transform: translateY(-20px); opacity: 0; }
                to { transform: translateY(0); opacity: 1; }
            }
        `;
        document.head.appendChild(style);
    }

    function showLiveToast(message, status = 'Approved') {
        const toast = document.createElement('div');
        toast.className = 'live-toast-card fixed top-5 right-5 z-50 flex items-center gap-3 rounded-2xl p-4 shadow-lg border text-white transition-all duration-300';
        
        if (status === 'Approved') {
            toast.style.background = 'linear-gradient(135deg, rgb(16, 185, 129) 0%, rgb(4, 120, 87) 100%)';
            toast.style.borderColor = 'rgba(16, 185, 129, 0.3)';
        } else {
            toast.style.background = 'linear-gradient(135deg, rgb(239, 68, 68) 0%, rgb(185, 28, 28) 100%)';
            toast.style.borderColor = 'rgba(239, 68, 68, 0.3)';
        }
        
        toast.innerHTML = `
            <div class="h-6 w-6 rounded-full bg-white/20 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-circle"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            </div>
            <div class="text-sm font-semibold">${message}</div>
        `;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.transform = 'translateY(-20px)';
            toast.style.opacity = '0';
            setTimeout(() => { toast.remove(); }, 300);
        }, 5000);
    }

    function pollUpdates() {
        fetch('/modules/dashboard/live_update.php')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const balanceEl = document.getElementById('wallet-balance-amount');
                    if (balanceEl) {
                        const isHidden = balanceEl.innerText === '••••••';
                        balanceEl.setAttribute('data-amount', data.formatted_balance);
                        if (!isHidden) {
                            balanceEl.innerText = data.formatted_balance;
                        }
                    }
                    
                    if (data.alerts && data.alerts.length > 0) {
                        data.alerts.forEach(alert => {
                            showLiveToast(alert.message, alert.status);
                            try {
                                const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-84.wav');
                                audio.volume = 0.5;
                                audio.play();
                            } catch(e) {}
                        });
                    }
                }
            })
            .catch(err => console.error('Live update polling failed', err));
    }
    
    setInterval(pollUpdates, 5000);
    pollUpdates();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLiveUpdates);
} else {
    initLiveUpdates();
}
</script>

<!-- ── Transaction Detail Modal ── -->
<div id="tx-detail-overlay" onclick="closeTxDetail()" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden items-center justify-center p-4" style="display:none">
  <div id="tx-detail-sheet" class="bg-card border border-white/10 shadow-glow shadow-primary/5 rounded-3xl w-full max-w-md p-6 relative overflow-hidden hidden animate-scale-in" onclick="event.stopPropagation()">
    <!-- Header -->
    <div class="flex items-center justify-between pb-3.5 border-b border-white/10">
      <div>
        <div class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground"><?php echo __('transaction_details'); ?></div>
        <div id="tx-detail-txid" class="text-xs font-mono mt-0.5 text-foreground truncate max-w-[240px] font-bold"></div>
      </div>
      <button onclick="closeTxDetail()" class="h-8 w-8 rounded-full bg-white/5 hover:bg-white/10 border border-white/5 flex items-center justify-center hover:scale-105 active:scale-95 transition">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x h-4.5 w-4.5 text-foreground"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>
    <!-- Body rows -->
    <div class="mt-4 space-y-2.5 overflow-y-auto max-h-[60vh] pr-1">
      <div id="tx-detail-rows" class="space-y-2.5"></div>
    </div>
  </div>
</div>

<style>
#tx-detail-overlay.is-open { display:flex !important; }
#tx-detail-sheet.is-open { display:block !important; }
@keyframes detail-row-in {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.animate-detail-row {
    animation: detail-row-in 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
</style>

<script>
function openTxDetail(el) {
    const raw = el.getAttribute('data-tx');
    if (!raw) return;
    let t;
    try { t = JSON.parse(raw); } catch(e) { return; }

    // Header gradient based on status
    const hdr = document.getElementById('tx-detail-header');
    if (hdr) {
        const statusGrad = {
            'success'  : 'linear-gradient(135deg,#6366f1,#4f46e5)',
            'pending'  : 'linear-gradient(135deg,#f59e0b,#d97706)',
            'rejected' : 'linear-gradient(135deg,#ef4444,#dc2626)',
            'failed'   : 'linear-gradient(135deg,#ef4444,#dc2626)',
        };
        hdr.style.background = statusGrad[t.status] || statusGrad['success'];
    }

    // TXID
    document.getElementById('tx-detail-txid').textContent = t.txid || '—';

    // Status badge styling matching custom tailwind
    let stBadge = '';
    if (t.status === 'success') {
        stBadge = `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full border text-[10px] font-bold capitalize bg-emerald-500/15 text-emerald-600 border-emerald-500/30"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Approved</span>`;
    } else if (t.status === 'pending') {
        stBadge = `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full border text-[10px] font-bold capitalize bg-amber-500/15 text-amber-600 border-amber-500/30"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Pending</span>`;
    } else {
        stBadge = `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full border text-[10px] font-bold capitalize bg-rose-500/15 text-rose-600 border-rose-500/30"><span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>Rejected</span>`;
    }

    // Colors and borders dynamically matching the original
    let isCredit = ['deposit', 'transfer_receive', 'commission', 'system', 'balance_add'].includes(t.type ? t.type.toLowerCase() : '');
    if (t.type === 'system' && t.description && (t.description.includes('-') || t.description.includes('Deduct') || t.description.includes('Fee'))) {
        isCredit = false;
    }
    const amtColor = isCredit ? 'text-success' : 'text-destructive';
    const amtPfx   = isCredit ? '+৳' : '-৳';

    const rows = [
        {
            icon: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>`,
            label: 'Gateway',
            value: t.gateway || '—',
            borderClass: 'border-primary/25 bg-gradient-to-br from-primary/10 via-primary/5 to-transparent',
            iconGrad: 'from-primary to-primary/70 text-primary-foreground'
        },
        {
            icon: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg>`,
            label: 'Type',
            value: t.title || t.type || '—',
            borderClass: 'border-primary/25 bg-gradient-to-br from-primary/10 via-primary/5 to-transparent',
            iconGrad: 'from-primary to-primary/70 text-primary-foreground'
        },
        {
            icon: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>`,
            label: 'Amount',
            value: `<span class="text-base font-extrabold ${amtColor} animate-amount-pop">${amtPfx}${Number(t.amount||0).toLocaleString('en-BD',{minimumFractionDigits:2})}</span>`,
            borderClass: isCredit ? 'border-success/25 bg-gradient-to-br from-success/10 via-success/5 to-transparent' : 'border-destructive/25 bg-gradient-to-br from-destructive/10 via-destructive/5 to-transparent',
            iconGrad: isCredit ? 'from-success to-emerald-600' : 'from-destructive to-red-600'
        },
        {
            icon: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2"/></svg>`,
            label: 'Status',
            value: stBadge,
            borderClass: t.status === 'success' ? 'border-success/25 bg-gradient-to-br from-success/10 via-success/5 to-transparent' : t.status === 'pending' ? 'border-warning/25 bg-gradient-to-br from-warning/10 via-warning/5 to-transparent' : 'border-destructive/25 bg-gradient-to-br from-destructive/10 via-destructive/5 to-transparent',
            iconGrad: t.status === 'success' ? 'from-success to-emerald-600' : t.status === 'pending' ? 'from-warning to-amber-600' : 'from-destructive to-red-600'
        },
        {
            icon: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="M8 2v4"/><path d="M16 2v4"/></svg>`,
            label: 'Date',
            value: t.created_at ? t.created_at.replace('T',' ').substring(0,16) : '—',
            borderClass: 'border-border bg-gradient-to-br from-accent/40 to-transparent',
            iconGrad: 'from-muted-foreground/60 to-muted-foreground/40 text-background'
        },
        {
            icon: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M13.744 17.736a6 6 0 1 1-7.48-7.48"/><path d="M15 6h1v4"/><path d="m6.134 14.768.866-.5 2 3.464"/><circle cx="16" cy="8" r="6"/></svg>`,
            label: 'Commission',
            value: t.charge > 0 ? '৳'+Number(t.charge).toLocaleString('en-BD',{minimumFractionDigits:2}) : '—',
            borderClass: 'border-success/25 bg-gradient-to-br from-success/10 via-success/5 to-transparent',
            iconGrad: 'from-success to-emerald-600'
        },
        {
            icon: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>`,
            label: 'Balance After',
            value: t.post_balance > 0 ? '৳'+Number(t.post_balance).toLocaleString('en-BD',{minimumFractionDigits:2}) : '—',
            borderClass: 'border-success/25 bg-gradient-to-br from-success/10 via-success/5 to-transparent',
            iconGrad: 'from-success to-emerald-600'
        },
        {
            icon: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>`,
            label: 'Note',
            value: t.description || '—',
            borderClass: 'border-border bg-gradient-to-br from-accent/40 to-transparent',
            iconGrad: 'from-muted-foreground/60 to-muted-foreground/40 text-background'
        }
    ];

    document.getElementById('tx-detail-rows').innerHTML = rows.map((r, idx) => `
        <div class="group relative overflow-hidden flex items-center gap-2.5 rounded-xl border px-2.5 py-2 shadow-soft hover:-translate-y-0.5 hover:shadow-glow transition-all duration-300 ${r.borderClass}" style="animation: detail-row-in 0.3s ease forwards; animation-delay: ${idx * 45}ms; opacity: 0; transform: translateY(10px);">
            <span class="absolute inset-0 opacity-0 group-hover:opacity-100 glossy-sweep pointer-events-none"></span>
            <div class="relative h-8 w-8 rounded-lg bg-gradient-to-br text-white flex items-center justify-center shadow-glow shrink-0 ${r.iconGrad}">
                ${r.icon}
            </div>
            <div class="text-[11px] uppercase tracking-wider font-bold text-muted-foreground shrink-0">${r.label}</div>
            <div class="flex-1 min-w-0 text-right">
                <div class="text-[13px] font-bold text-foreground break-all">${r.value}</div>
            </div>
        </div>
    `).join('');

    // Open
    document.getElementById('tx-detail-overlay').classList.remove('hidden');
    document.getElementById('tx-detail-overlay').classList.add('is-open');
    document.getElementById('tx-detail-overlay').style.display = 'flex';
    setTimeout(() => {
        document.getElementById('tx-detail-sheet').classList.remove('hidden');
        document.getElementById('tx-detail-sheet').classList.add('is-open');
    }, 10);
}

function closeTxDetail() {
    document.getElementById('tx-detail-sheet').classList.add('hidden');
    document.getElementById('tx-detail-sheet').classList.remove('is-open');
    setTimeout(() => {
        document.getElementById('tx-detail-overlay').classList.add('hidden');
        document.getElementById('tx-detail-overlay').classList.remove('is-open');
        document.getElementById('tx-detail-overlay').style.display = 'none';
    }, 100);
}

// Also wire up AJAX-rendered cards
document.addEventListener('click', function(e) {
    const row = e.target.closest('.tx-row[data-tx]');
    if (row && !document.getElementById('tx-detail-sheet').contains(e.target)) {
        openTxDetail(row);
    }
});
</script>
</body>
</html>