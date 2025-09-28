<?php
require_once __DIR__ . '/inc/auth.php';
require_login();
$user = current_user();
if (!is_admin_user($user)) { http_response_code(403); echo 'Forbidden'; exit; }
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/utils.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/partials/header.php';

$filter = $_GET['f'] ?? 'open';
$where = $filter === 'all' ? '1=1' : ($filter === 'closed' ? 'handled = 1' : 'handled = 0');
$stmt = $pdo->query("SELECT id, name, email, message, handled, created_at FROM contact_messages WHERE $where ORDER BY id DESC LIMIT 200");
$rows = $stmt ? $stmt->fetchAll() : [];
?>
<section class="max-w-5xl mx-auto px-4 py-8">
  <div class="flex items-center justify-between mb-4">
    <h1 class="text-2xl font-bold">Contact Messages</h1>
    <div class="text-sm flex items-center gap-2">
      <a class="px-3 py-1 border rounded <?= $filter==='open'?'border-primary text-primary':'border-slate-300' ?>" href="<?= e(base_url('admin_contacts.php?f=open')) ?>">Open</a>
      <a class="px-3 py-1 border rounded <?= $filter==='closed'?'border-primary text-primary':'border-slate-300' ?>" href="<?= e(base_url('admin_contacts.php?f=closed')) ?>">Closed</a>
      <a class="px-3 py-1 border rounded <?= $filter==='all'?'border-primary text-primary':'border-slate-300' ?>" href="<?= e(base_url('admin_contacts.php?f=all')) ?>">All</a>
    </div>
  </div>
  <div class="bg-white dark:bg-slate-800 rounded-2xl shadow ring-1 ring-slate-200/60 dark:ring-slate-700 divide-y divide-slate-100 dark:divide-slate-700">
    <?php if (!$rows): ?>
      <div class="p-6 text-slate-500">No messages found.</div>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <div class="p-4 flex items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2">
            <div class="font-medium truncate"><?= e($r['name']) ?> <span class="text-xs text-slate-500">&lt;<?= e($r['email']) ?>&gt;</span></div>
            <?php if ((int)$r['handled'] === 1): ?>
              <span class="text-xs px-2 py-0.5 rounded bg-emerald-100 text-emerald-700">Handled</span>
            <?php else: ?>
              <span class="text-xs px-2 py-0.5 rounded bg-amber-100 text-amber-700">Open</span>
            <?php endif; ?>
          </div>
          <div class="text-xs text-slate-500 mt-0.5"><?= e($r['created_at']) ?></div>
          <div class="mt-2 whitespace-pre-wrap break-words text-sm"><?= nl2br(e($r['message'])) ?></div>

          <?php
            // Ensure replies table exists then fetch replies for this message
            try {
              $pdo->exec('CREATE TABLE IF NOT EXISTS contact_replies (
                id INT AUTO_INCREMENT PRIMARY KEY,
                contact_message_id INT NOT NULL,
                admin_id INT NOT NULL,
                reply_text TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_cr_message FOREIGN KEY (contact_message_id) REFERENCES contact_messages(id) ON DELETE CASCADE,
                CONSTRAINT fk_cr_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
              ) ENGINE=InnoDB');
            } catch (Throwable $e) {}
            $repliesStmt = $pdo->prepare('SELECT r.id, r.reply_text, r.created_at, u.name AS admin_name, u.email AS admin_email
              FROM contact_replies r
              JOIN users u ON u.id = r.admin_id
              WHERE r.contact_message_id = ?
              ORDER BY r.id ASC');
            try { $repliesStmt->execute([(int)$r['id']]); $replies = $repliesStmt->fetchAll(); } catch (Throwable $e) { $replies = []; }
          ?>
          <?php if (!empty($replies)): ?>
            <div class="mt-3 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
              <div class="px-3 py-2 text-xs font-medium text-slate-600 dark:text-slate-300">Previous Replies</div>
              <div class="divide-y divide-slate-200 dark:divide-slate-700">
                <?php foreach ($replies as $rep): ?>
                <div class="px-3 py-2 text-sm">
                  <div class="text-xs text-slate-500 mb-1">By <?= e($rep['admin_name'] ?? 'Admin') ?> • <?= e($rep['created_at']) ?></div>
                  <div class="whitespace-pre-wrap break-words"><?= nl2br(e($rep['reply_text'])) ?></div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <details class="mt-3 group">
            <summary class="cursor-pointer select-none inline-flex items-center gap-2 text-sm text-primary hover:underline">
              <i class="fa-regular fa-paper-plane"></i>
              Reply to user
            </summary>
            <form method="post" action="api/reply_contact.php" class="mt-2 space-y-2">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <textarea name="reply" rows="3" class="w-full border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary/40" placeholder="Type your reply to the user..." required></textarea>
              <div class="flex items-center gap-2">
                <button class="px-3 py-2 bg-primary text-white rounded-lg">Send Reply</button>
                <span class="text-xs text-slate-500">User will receive this via email if available.</span>
              </div>
            </form>
          </details>
        </div>
        <div class="shrink-0">
          <form method="post" action="api/admin_contacts_handle.php" class="inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <?php if ((int)$r['handled'] === 1): ?>
              <input type="hidden" name="action" value="reopen">
              <button class="px-3 py-1 border rounded">Reopen</button>
            <?php else: ?>
              <input type="hidden" name="action" value="close">
              <button class="px-3 py-1 bg-primary text-white rounded">Mark as Handled</button>
            <?php endif; ?>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
