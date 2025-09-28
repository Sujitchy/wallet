<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/settings.php';
require_login();
$user = current_user();
if (!is_super_admin_user($user)) { set_flash('error', 'Forbidden'); redirect('admin_settings.php'); }

if (!csrf_verify($_POST['_token'] ?? null)) {
    set_flash('error', 'Invalid CSRF token');
    redirect('admin_settings.php');
}

$uploadDir = dirname(__DIR__) . '/uploads';
$archiveDir = $uploadDir . '/archive';
$deleted = 0;
if (is_dir($archiveDir)) {
    $threshold = time() - (60 * 24 * 60 * 60); // 60 days
    foreach (@scandir($archiveDir) ?: [] as $f) {
        if ($f === '.' || $f === '..') continue;
        $path = $archiveDir . '/' . $f;
        if (is_file($path)) {
            $mtime = @filemtime($path) ?: 0;
            if ($mtime > 0 && $mtime < $threshold) {
                if (@unlink($path)) { $deleted++; }
            }
        }
    }
}

if ($deleted > 0) {
    set_flash('success', "Deleted $deleted archived logo(s) older than 60 days.");
} else {
    set_flash('info', 'No archived logos older than 60 days were found.');
}
redirect('admin_settings.php');
