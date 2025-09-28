<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/csrf.php';

header('Content-Type: application/json');

require_login();
$user = current_user();
if (!$user) { echo json_encode(['success'=>false, 'message'=>'Not logged in']); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false, 'message'=>'Invalid method']); exit; }
if (!csrf_verify($_POST['_token'] ?? null)) { echo json_encode(['success'=>false, 'message'=>'Invalid CSRF token']); exit; }

$ids = $_POST['reply_ids'] ?? [];
if (is_string($ids)) { $ids = explode(',', $ids); }
$ids = array_values(array_unique(array_filter(array_map('intval', (array)$ids), fn($v)=>$v>0)));

try {
  if (!$ids) { echo json_encode(['success'=>true, 'message'=>'Nothing to mark']); exit; }
  $pdo->exec('CREATE TABLE IF NOT EXISTS contact_reply_reads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reply_id INT NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_reply (user_id, reply_id),
    CONSTRAINT fk_crr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_crr_reply FOREIGN KEY (reply_id) REFERENCES contact_replies(id) ON DELETE CASCADE
  ) ENGINE=InnoDB');

  $stmt = $pdo->prepare('INSERT IGNORE INTO contact_reply_reads(user_id, reply_id) VALUES(?, ?)');
  foreach ($ids as $rid) {
    $stmt->execute([(int)$user['id'], (int)$rid]);
  }
  echo json_encode(['success'=>true]);
} catch (Throwable $e) {
  echo json_encode(['success'=>false, 'message'=>'Failed to mark read']);
}
