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
$user = current_user();
$fromWallet = user_wallet($user);
$toAddress = trim($_POST['to_address'] ?? '');
$amount = (float)($_POST['amount'] ?? 0);
$note = trim($_POST['note'] ?? '');

if (!$toAddress || !validate_amount($amount)) {
    json_response(['success'=>false,'message'=>'Invalid input'], 400);
}

require_once __DIR__ . '/../inc/db.php';

// Fetch recipient wallet
$toStmt = $pdo->prepare('SELECT id FROM wallets WHERE address = ?');
$toStmt->execute([$toAddress]);
$toWallet = $toStmt->fetch();
if (!$toWallet) {
    json_response(['success'=>false,'message'=>'Recipient not found'], 404);
}
if ($toWallet['id'] == $fromWallet['id']) {
    json_response(['success'=>false,'message'=>'Cannot send to your own wallet'], 400);
}

try {
    $pdo->beginTransaction();
    // Check balance
    $balStmt = $pdo->prepare('SELECT balance FROM wallets WHERE id = ? FOR UPDATE');
    $balStmt->execute([$fromWallet['id']]);
    $bal = (float)$balStmt->fetchColumn();
    if ($bal < $amount) {
        $pdo->rollBack();
        json_response(['success'=>false,'message'=>'Insufficient balance'], 400);
    }
    // Deduct sender
    $upd1 = $pdo->prepare('UPDATE wallets SET balance = balance - ? WHERE id = ?');
    $upd1->execute([$amount, $fromWallet['id']]);
    // Credit receiver
    $upd2 = $pdo->prepare('UPDATE wallets SET balance = balance + ? WHERE id = ?');
    $upd2->execute([$amount, $toWallet['id']]);
    // Insert transactions
    $ins = $pdo->prepare('INSERT INTO transactions (from_wallet_id, to_wallet_id, amount, note, created_at) VALUES (?, ?, ?, ?, NOW())');
    $ins->execute([$fromWallet['id'], $toWallet['id'], $amount, $note]);
    $pdo->commit();
    json_response(['success'=>true,'message'=>'Payment sent successfully']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_response(['success'=>false,'message'=>'Payment failed'], 500);
}
