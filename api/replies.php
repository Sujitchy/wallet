<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/db.php';

header('Content-Type: application/json');

$user = current_user();
if (!$user || empty($user['email'])) {
  echo json_encode(['success' => false, 'message' => 'Not logged in']);
  exit;
}
$email = trim((string)$user['email']);

try {
  // Ensure required tables exist (best-effort)
  $pdo->exec('CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    handled TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB');
  $pdo->exec('CREATE TABLE IF NOT EXISTS contact_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contact_message_id INT NOT NULL,
    admin_id INT NOT NULL,
    reply_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cr_message FOREIGN KEY (contact_message_id) REFERENCES contact_messages(id) ON DELETE CASCADE,
    CONSTRAINT fk_cr_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
  ) ENGINE=InnoDB');
  $pdo->exec('CREATE TABLE IF NOT EXISTS contact_reply_reads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reply_id INT NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_reply (user_id, reply_id),
    CONSTRAINT fk_crr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_crr_reply FOREIGN KEY (reply_id) REFERENCES contact_replies(id) ON DELETE CASCADE
  ) ENGINE=InnoDB');

  // Fetch latest replies associated with this user's email
  $limit = 10;
  $stmt = $pdo->prepare('SELECT r.id AS reply_id, r.reply_text, r.created_at, cm.id AS message_id, cm.message AS original_message
    FROM contact_replies r
    JOIN contact_messages cm ON cm.id = r.contact_message_id
    WHERE cm.email = ?
    ORDER BY r.id DESC
    LIMIT ' . (int)$limit);
  $stmt->execute([$email]);
  $items = $stmt->fetchAll() ?: [];

  // Build read map and count unread
  $ids = array_map(fn($row) => (int)$row['reply_id'], $items);
  $unread = 0; $readMap = [];
  if ($ids) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_merge([(int)$user['id']], $ids);
    $q = $pdo->prepare('SELECT reply_id FROM contact_reply_reads WHERE user_id = ? AND reply_id IN (' . $placeholders . ')');
    $q->execute($params);
    $readMap = array_fill_keys(array_map(fn($r) => (int)$r['reply_id'], ($q->fetchAll() ?: [])), true);
    foreach ($ids as $rid) { if (!isset($readMap[$rid])) { $unread++; } }
  }

  echo json_encode([
    'success' => true,
    'unread_count' => $unread,
    'items' => array_map(function($row) use ($readMap){
      return [
        'reply_id' => (int)$row['reply_id'],
        'message_id' => (int)$row['message_id'],
        'reply_text' => $row['reply_text'],
        'original_message' => $row['original_message'],
        'created_at' => $row['created_at'],
        'read' => isset($readMap[(int)$row['reply_id']])
      ];
    }, $items)
  ]);
} catch (Throwable $e) {
  echo json_encode(['success' => false, 'message' => 'Failed to load replies']);
}
