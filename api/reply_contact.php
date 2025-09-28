<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/settings.php';

require_login();
$user = current_user();
if (!is_admin_user($user)) { http_response_code(403); echo 'Forbidden'; exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ' . base_url('admin_contacts.php'));
  exit;
}

if (!csrf_verify($_POST['_token'] ?? null)) {
  http_response_code(400);
  echo 'Invalid CSRF token';
  exit;
}

$id = (int)($_POST['id'] ?? 0);
$reply = trim($_POST['reply'] ?? '');
if ($id <= 0 || $reply === '') {
  header('Location: ' . base_url('admin_contacts.php'));
  exit;
}

// Ensure replies table exists
$pdo->exec('CREATE TABLE IF NOT EXISTS contact_replies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contact_message_id INT NOT NULL,
  admin_id INT NOT NULL,
  reply_text TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cr_message FOREIGN KEY (contact_message_id) REFERENCES contact_messages(id) ON DELETE CASCADE,
  CONSTRAINT fk_cr_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB');

// Insert reply
$stmt = $pdo->prepare('INSERT INTO contact_replies(contact_message_id, admin_id, reply_text) VALUES(?,?,?)');
$stmt->execute([$id, (int)$user['id'], $reply]);

// Mark as handled
try {
  $pdo->prepare('UPDATE contact_messages SET handled = 1 WHERE id = ?')->execute([$id]);
} catch (Throwable $e) {}

// Email the user back (best-effort)
try {
  $stmt = $pdo->prepare('SELECT name, email, message FROM contact_messages WHERE id = ? LIMIT 1');
  $stmt->execute([$id]);
  $cm = $stmt->fetch();
  if ($cm && !empty($cm['email'])) {
    $to = $cm['email'];
    $subject = 'Re: Your message to ' . ($config['app']['name'] ?? 'SwiftPay');
    $body = "Hello " . ($cm['name'] ?: 'there') . ",\n\n"
          . "Thanks for contacting us. Here's our reply:\n\n"
          . $reply . "\n\n"
          . "---\nYour original message:\n" . ($cm['message'] ?? '') . "\n\n"
          . 'Regards,\nSupport Team';
    $headers = 'From: no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    @mail($to, $subject, $body, $headers);
  }
} catch (Throwable $e) {
  // ignore mail errors
}

header('Location: ' . base_url('admin_contacts.php?f=open'));
exit;
