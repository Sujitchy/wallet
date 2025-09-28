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

$siteTitle = trim($_POST['site_title'] ?? '');
$maint = isset($_POST['maintenance_mode']) && $_POST['maintenance_mode'] === '1' ? '1' : '0';
$supportEmail = trim($_POST['support_email'] ?? '');

if ($siteTitle === '') {
    set_flash('error', 'Site title is required');
    redirect('admin_settings.php');
}

// Save text settings
set_setting('site_title', $siteTitle);
set_setting('maintenance_mode', $maint);
if ($supportEmail !== '') {
    if (!filter_var($supportEmail, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Invalid support email format');
        redirect('admin_settings.php');
    }
    set_setting('support_email', $supportEmail);
}

// Handle logo upload if present
$uploadedLogoPath = null;
if (!empty($_FILES['logo']) && is_uploaded_file($_FILES['logo']['tmp_name'])) {
    $err = $_FILES['logo']['error'];
    if ($err !== UPLOAD_ERR_OK) {
        set_flash('error', 'Upload failed (code '.$err.')');
        redirect('admin_settings.php');
    }
    $size = (int)$_FILES['logo']['size'];
    if ($size > 1024*1024) { // 1MB
        set_flash('error', 'Logo must be <= 1MB');
        redirect('admin_settings.php');
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $_FILES['logo']['tmp_name']);
    finfo_close($finfo);
    $allowed = ['image/png'=>'png','image/jpeg'=>'jpg','image/svg+xml'=>'svg'];
    if (!isset($allowed[$mime])) {
        set_flash('error', 'Unsupported image type. Allowed: PNG, JPG, SVG');
        redirect('admin_settings.php');
    }
    $ext = $allowed[$mime];
    $safeName = 'logo_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $uploadDir = dirname(__DIR__) . '/uploads';
    if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
    $dest = $uploadDir . '/' . $safeName;
    if (!move_uploaded_file($_FILES['logo']['tmp_name'], $dest)) {
        set_flash('error', 'Failed to save uploaded file');
        redirect('admin_settings.php');
    }
    // Archive existing logo if any
    $oldLogoRel = get_setting('site_logo', '');
    if ($oldLogoRel) {
        $oldAbs = dirname(__DIR__) . '/' . ltrim($oldLogoRel, '/');
        if (is_file($oldAbs)) {
            $archiveDir = $uploadDir . '/archive';
            if (!is_dir($archiveDir)) { @mkdir($archiveDir, 0777, true); }
            $archivedName = 'archived_' . date('Ymd_His') . '_' . basename($oldAbs);
            @rename($oldAbs, $archiveDir . '/' . $archivedName);
        }
    }
    // Persist relative path from web root
    set_setting('site_logo', 'uploads/' . $safeName);
    $uploadedLogoPath = 'uploads/' . $safeName;
}

// Auto-clean archives older than 60 days
$uploadDir = dirname(__DIR__) . '/uploads';
$archiveDir = $uploadDir . '/archive';
if (is_dir($archiveDir)) {
    $threshold = time() - (60 * 24 * 60 * 60); // 60 days
    foreach (@scandir($archiveDir) ?: [] as $f) {
        if ($f === '.' || $f === '..') continue;
        $path = $archiveDir . '/' . $f;
        if (is_file($path)) {
            $mtime = @filemtime($path) ?: 0;
            if ($mtime > 0 && $mtime < $threshold) {
                @unlink($path);
            }
        }
    }
}

set_flash('success', 'Settings saved successfully');
redirect('admin_settings.php');
