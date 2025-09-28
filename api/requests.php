<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';
require_login();
require_once __DIR__ . '/../inc/db.php';
header('Content-Type: application/json');

$user = current_user();
$wallet = user_wallet($user);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // List own requests (incoming and outgoing)
    $stmt = $pdo->prepare('SELECT pr.id, pr.amount, pr.note, pr.status, pr.created_at, pr.resolved_at,
        pr.from_wallet_id, pr.to_wallet_id,
        wf.address AS from_address, wt.address AS to_address,
        uf.name AS from_user, ut.name AS to_user
        FROM payment_requests pr
        JOIN wallets wf ON wf.id = pr.from_wallet_id
        JOIN wallets wt ON wt.id = pr.to_wallet_id
        JOIN users uf ON uf.id = wf.user_id
        JOIN users ut ON ut.id = wt.user_id
        WHERE pr.from_wallet_id = ? OR pr.to_wallet_id = ?
        ORDER BY pr.id DESC LIMIT 100');
    $stmt->execute([$wallet['id'], $wallet['id']]);
    $rows = $stmt->fetchAll();
    $items = array_map(function($r) use ($wallet){
        $r['my_wallet_id'] = $wallet['id'];
        $r['is_incoming'] = ($r['to_wallet_id'] == $wallet['id']) ? 1 : 0; // I am the payer
        return $r;
    }, $rows);
    echo json_encode(['success'=>true,'items'=>$items,'my_wallet_id'=>$wallet['id']]);
    exit;
}

if ($method === 'POST') {
    if (!csrf_verify($_POST['_token'] ?? null)) {
        json_response(['success'=>false,'message'=>'Invalid CSRF token'], 400);
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $toAddress = trim($_POST['to_address'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $note = trim($_POST['note'] ?? '');
        if (!$toAddress || !validate_amount($amount)) json_response(['success'=>false,'message'=>'Invalid input'], 400);
        // find target wallet (payer)
        $toStmt = $pdo->prepare('SELECT id FROM wallets WHERE address = ?');
        $toStmt->execute([$toAddress]);
        $toWallet = $toStmt->fetch();
        if (!$toWallet) json_response(['success'=>false,'message'=>'Wallet not found'], 404);
        if ($toWallet['id'] == $wallet['id']) json_response(['success'=>false,'message'=>'Cannot request from yourself'], 400);
        $ins = $pdo->prepare('INSERT INTO payment_requests (from_wallet_id, to_wallet_id, amount, note) VALUES (?, ?, ?, ?)');
        $ins->execute([$wallet['id'], $toWallet['id'], $amount, $note]);
        json_response(['success'=>true,'message'=>'Request sent']);
    }

    if ($action === 'accept' || $action === 'reject') {
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) json_response(['success'=>false,'message'=>'Invalid request id'], 400);
        // Only the payer (to_wallet_id) can accept/reject
        $stmt = $pdo->prepare('SELECT * FROM payment_requests WHERE id = ? AND to_wallet_id = ? AND status = "pending"');
        $stmt->execute([$id, $wallet['id']]);
        $req = $stmt->fetch();
        if (!$req) json_response(['success'=>false,'message'=>'Request not found'], 404);
        if ($action === 'reject') {
            $upd = $pdo->prepare('UPDATE payment_requests SET status = "rejected", resolved_at = NOW() WHERE id = ?');
            $upd->execute([$id]);
            json_response(['success'=>true,'message'=>'Request rejected']);
        }
        // accept => perform payment from payer (to_wallet_id = my wallet) to requester (from_wallet_id)
        try {
            $pdo->beginTransaction();
            $balStmt = $pdo->prepare('SELECT balance FROM wallets WHERE id = ? FOR UPDATE');
            $balStmt->execute([$wallet['id']]);
            $bal = (float)$balStmt->fetchColumn();
            if ($bal < (float)$req['amount']) { $pdo->rollBack(); json_response(['success'=>false,'message'=>'Insufficient balance'], 400); }
            // debit payer
            $pdo->prepare('UPDATE wallets SET balance = balance - ? WHERE id = ?')->execute([$req['amount'], $wallet['id']]);
            // credit requester
            $pdo->prepare('UPDATE wallets SET balance = balance + ? WHERE id = ?')->execute([$req['amount'], $req['from_wallet_id']]);
            // transaction record
            $pdo->prepare('INSERT INTO transactions (from_wallet_id, to_wallet_id, amount, note, created_at) VALUES (?, ?, ?, ?, NOW())')
                ->execute([$wallet['id'], $req['from_wallet_id'], $req['amount'], 'Request: ' . $req['note']]);
            // update request
            $pdo->prepare('UPDATE payment_requests SET status = "accepted", resolved_at = NOW() WHERE id = ?')->execute([$id]);
            $pdo->commit();
            json_response(['success'=>true,'message'=>'Request accepted and paid']);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            json_response(['success'=>false,'message'=>'Failed to process request'], 500);
        }
    }

    json_response(['success'=>false,'message'=>'Unknown action'], 400);
}

json_response(['success'=>false,'message'=>'Method not allowed'], 405);
