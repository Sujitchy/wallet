<?php
require_once __DIR__ . '/inc/session.php';
require_once __DIR__ . '/inc/utils.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/settings.php';

$siteTitle = get_setting('site_title', $config['app']['name'] ?? 'SwiftPay');
$logo = get_setting('site_logo', '');
$user = current_user();
$isAdmin = !empty($user['is_admin']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($siteTitle) ?> - Maintenance</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style> body { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif; } </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex items-center justify-center p-6">
  <div class="bg-white rounded-xl shadow p-8 max-w-lg text-center">
    <div class="flex justify-center mb-4">
      <?php if ($logo): ?>
        <img src="<?= e(base_url('uploads/' . basename($logo))) ?>" alt="logo" class="h-12 object-contain">
      <?php else: ?>
        <div class="w-12 h-12 rounded bg-primary"></div>
      <?php endif; ?>
    </div>
    <h1 class="text-2xl font-bold mb-2">We'll be right back</h1>
    <p class="text-slate-600"><?= e($siteTitle) ?> is currently undergoing maintenance. Please check back shortly.</p>
    <?php if ($isAdmin): ?>
      <div class="mt-6">
        <a href="<?= e(base_url('admin_settings.php')) ?>" class="px-4 py-2 bg-primary text-white rounded">Go to Admin Settings</a>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
