<?php
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/settings.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ' . base_url('contact.php'));
  exit;
}

if (!csrf_verify($_POST['_token'] ?? null)) {
  http_response_code(400);
  echo 'Invalid CSRF token';
  exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');
// Honeypot fields
$hpWebsite = trim($_POST['hp_website'] ?? '');
$hpTime = (int)($_POST['hp_time'] ?? 0);
if ($hpWebsite !== '') {
  // Bot likely filled the hidden field
  http_response_code(204); // no content
  exit;
}
if ($hpTime > 0 && (time() - $hpTime) < 3) { // submitted in under 3s
  http_response_code(204);
  exit;
}

if ($name === '' || $email === '' || $message === '') {
  http_response_code(422);
  echo 'All fields are required';
  exit;
}

// ensure table exists
$pdo->exec('CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  handled TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB');
// backfill handled column if table existed
try { $pdo->exec("ALTER TABLE contact_messages ADD COLUMN handled TINYINT(1) NOT NULL DEFAULT 0"); } catch (Throwable $e) {}

$stmt = $pdo->prepare('INSERT INTO contact_messages(name, email, message) VALUES(?,?,?)');
$stmt->execute([$name, $email, $message]);

// Email notification (best-effort)
$to = get_setting('support_email', '');
if ($to === '') {
  // fallback to admin-like email if configured in php.ini or server
  $to = ini_get('sendmail_from') ?: '';
}
if ($to !== '') {
  $subject = 'New contact message from ' . $name;
  $body = "You have received a new contact message:\n\n" .
          "Name: $name\n" .
          "Email: $email\n\n" .
          "Message:\n$message\n\n" .
          'Time: ' . date('Y-m-d H:i:s');
  $headers = 'From: no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
  @mail($to, $subject, $body, $headers);
}

header('Location: ' . base_url('contact.php?success=1'));
exit;
