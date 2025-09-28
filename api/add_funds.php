<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/utils.php';
require_login();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success'=>false,'message'=>'Invalid method'], 405);
}
if (!csrf_verify($_POST['_token'] ?? null)) {
    json_response(['success'=>false,'message'=>'Invalid CSRF token'], 400);
}
$amount = (float)($_POST['amount'] ?? 0);
if (!validate_amount($amount)) {
    json_response(['success'=>false,'message'=>'Invalid amount'], 400);
}
// Validate payment method (demo flow)
$method = strtolower(trim((string)($_POST['method'] ?? 'card')));
$allowedMethods = ['card','netbanking','crypto'];
if (!in_array($method, $allowedMethods, true)) {
    json_response(['success'=>false,'message'=>'Invalid payment method'], 400);
}
// Human-friendly method label for note
$methodLabelMap = [
    'card' => 'Card',
    'netbanking' => 'Net Banking',
    'crypto' => 'Crypto',
];
$methodLabel = $methodLabelMap[$method] ?? ucfirst($method);

require_once __DIR__ . '/../inc/db.php';
$user = current_user();
$wallet = user_wallet($user);

try {
    $pdo->beginTransaction();
    $upd = $pdo->prepare('UPDATE wallets SET balance = balance + ? WHERE id = ?');
    $upd->execute([$amount, $wallet['id']]);
    $note = 'Top-up via ' . $methodLabel;
    $ins = $pdo->prepare('INSERT INTO transactions (from_wallet_id, to_wallet_id, amount, method, note, created_at) VALUES (NULL, ?, ?, ?, ?, NOW())');
    $ins->execute([$wallet['id'], $amount, $method, $note]);
    $pdo->commit();
    json_response(['success'=>true,'message'=>'Funds added via ' . $methodLabel]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_response(['success'=>false,'message'=>'Failed to add funds'], 500);
}
