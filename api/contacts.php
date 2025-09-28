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
    // List contacts
    $stmt = $pdo->prepare('SELECT id, name, address, created_at FROM contacts WHERE user_id = ? ORDER BY id DESC');
    $stmt->execute([$user['id']]);
    $items = $stmt->fetchAll();
    echo json_encode(['success'=>true,'items'=>$items]);
    exit;
}

if ($method === 'POST') {
    if (!csrf_verify($_POST['_token'] ?? null)) {
        json_response(['success'=>false,'message'=>'Invalid CSRF token'], 400);
    }
    $action = $_POST['action'] ?? 'add';
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $address = trim($_POST['address'] ?? '');
        if (!$name || !$address) {
            json_response(['success'=>false,'message'=>'Name and address required'], 400);
        }
        // Ensure address exists and not own address
        $chk = $pdo->prepare('SELECT id FROM wallets WHERE address = ?');
        $chk->execute([$address]);
        $exists = $chk->fetchColumn();
        if (!$exists) json_response(['success'=>false,'message'=>'Wallet not found'], 404);
        if ($address === $wallet['address']) json_response(['success'=>false,'message'=>'Cannot add your own wallet'], 400);
        try {
            $ins = $pdo->prepare('INSERT INTO contacts (user_id, name, address) VALUES (?, ?, ?)');
            $ins->execute([$user['id'], $name, $address]);
            json_response(['success'=>true,'message'=>'Contact added']);
        } catch (Exception $e) {
            json_response(['success'=>false,'message'=>'Contact already exists or error'], 400);
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) json_response(['success'=>false,'message'=>'Invalid contact id'], 400);
        $del = $pdo->prepare('DELETE FROM contacts WHERE id = ? AND user_id = ?');
        $del->execute([$id, $user['id']]);
        json_response(['success'=>true,'message'=>'Deleted']);
    } else {
        json_response(['success'=>false,'message'=>'Unknown action'], 400);
    }
}

json_response(['success'=>false,'message'=>'Method not allowed'], 405);
