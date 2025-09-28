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

$fname = basename($_POST['file'] ?? '');
if ($fname === '') {
    set_flash('error', 'Missing file parameter');
    redirect('admin_settings.php');
}

$archiveDir = dirname(__DIR__) . '/uploads/archive';
$src = $archiveDir . '/' . $fname;
if (!is_file($src)) {
    set_flash('error', 'Archived file not found');
    redirect('admin_settings.php');
}

$uploadDir = dirname(__DIR__) . '/uploads';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
$ext = pathinfo($src, PATHINFO_EXTENSION);
$destName = 'logo_restored_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . ($ext ? ('.' . $ext) : '');
$dest = $uploadDir . '/' . $destName;

if (!@copy($src, $dest)) {
    set_flash('error', 'Failed to restore logo');
    redirect('admin_settings.php');
}

set_setting('site_logo', 'uploads/' . $destName);
set_flash('success', 'Logo restored and set as current');
redirect('admin_settings.php');
