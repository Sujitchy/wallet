<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/db.php';
require_login();
$user = current_user();
if (empty($user['is_admin'])) { http_response_code(403); echo 'Forbidden'; exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . base_url('admin_contacts.php')); exit; }
if (!csrf_verify($_POST['_token'] ?? null)) { http_response_code(400); echo 'Invalid CSRF token'; exit; }

$id = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
if ($id <= 0 || !in_array($action, ['close','reopen'], true)) { header('Location: ' . base_url('admin_contacts.php')); exit; }

$handled = $action === 'close' ? 1 : 0;
$stmt = $pdo->prepare('UPDATE contact_messages SET handled = ? WHERE id = ?');
$stmt->execute([$handled, $id]);

header('Location: ' . base_url('admin_contacts.php'));
exit;
