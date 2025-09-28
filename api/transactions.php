<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/utils.php';
require_login();
require_once __DIR__ . '/../inc/db.php';
header('Content-Type: application/json');

$user = current_user();
$wallet = user_wallet($user);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(50, max(5, (int)($_GET['per_page'] ?? 10)));
$offset = ($page - 1) * $perPage;
$type = strtolower(trim($_GET['type'] ?? 'all'));
$methodFilter = isset($_GET['method']) ? strtolower(trim($_GET['method'])) : '';
$allowedMethods = ['card','netbanking','crypto'];

// Build where clause based on filter type
if ($type === 'topup') {
    $where = 't.from_wallet_id IS NULL AND t.to_wallet_id = ?';
    $paramsBase = [$wallet['id']];
    if ($methodFilter && in_array($methodFilter, $allowedMethods, true)) {
        $where .= ' AND t.method = ?';
        $paramsBase[] = $methodFilter;
    }
} elseif ($type === 'payment') {
    $where = '(t.from_wallet_id IS NOT NULL AND t.to_wallet_id IS NOT NULL) AND (t.from_wallet_id = ? OR t.to_wallet_id = ?)';
    $paramsBase = [$wallet['id'], $wallet['id']];
} else { // all
    $where = 't.from_wallet_id = ? OR t.to_wallet_id = ?';
    $paramsBase = [$wallet['id'], $wallet['id']];
}

// total count
$cnt = $pdo->prepare('SELECT COUNT(*) FROM transactions t WHERE ' . $where);
$cnt->execute($paramsBase);
$total = (int)$cnt->fetchColumn();

// fetch page with joins for counterparty
$sql = 'SELECT t.id, t.amount, t.method, t.note, t.created_at, t.from_wallet_id, t.to_wallet_id,
               wf.address AS from_address, wt.address AS to_address,
               uf.name AS from_user, ut.name AS to_user
        FROM transactions t
        LEFT JOIN wallets wf ON wf.id = t.from_wallet_id
        LEFT JOIN wallets wt ON wt.id = t.to_wallet_id
        LEFT JOIN users uf ON uf.id = wf.user_id
        LEFT JOIN users ut ON ut.id = wt.user_id
        WHERE ' . $where . '
        ORDER BY t.id DESC
        LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
// Bind base params
$i = 1;
foreach ($paramsBase as $p) { $stmt->bindValue($i++, $p, PDO::PARAM_INT); }
// Bind limit/offset
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i++, $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();
$items = array_map(function($r) use ($wallet){
    $dir = $r['to_wallet_id'] == $wallet['id'] ? 'in' : 'out';
    $cpName = $dir === 'in' ? ($r['from_user'] ?? 'Unknown') : ($r['to_user'] ?? 'Unknown');
    $cpAddress = $dir === 'in' ? ($r['from_address'] ?? '') : ($r['to_address'] ?? '');
    return [
        'id' => (int)$r['id'],
        'amount' => (float)$r['amount'],
        'method' => $r['method'] ?? null,
        'note' => $r['note'],
        'direction' => $dir,
        'time' => date('d M Y, h:i A', strtotime($r['created_at'])),
        'type' => $dir === 'in' ? 'Received' : 'Sent',
        'counterparty' => $cpName,
        'counterparty_address' => $cpAddress,
    ];
}, $rows);

echo json_encode(['success'=>true, 'items'=>$items, 'total'=>$total, 'page'=>$page, 'per_page'=>$perPage]);
