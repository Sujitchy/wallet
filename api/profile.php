<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';
require_login();
require_once __DIR__ . '/../inc/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success'=>false,'message'=>'Invalid method'], 405);
}
if (!csrf_verify($_POST['_token'] ?? null)) {
    json_response(['success'=>false,'message'=>'Invalid CSRF token'], 400);
}

$user = current_user();
$action = $_POST['action'] ?? '';

if ($action === 'name') {
    $name = trim($_POST['name'] ?? '');
    if (!$name) json_response(['success'=>false,'message'=>'Name is required'], 400);
    $stmt = $pdo->prepare('UPDATE users SET name = ? WHERE id = ?');
    $stmt->execute([$name, $user['id']]);
    json_response(['success'=>true,'message'=>'Name updated']);
}

if ($action === 'password') {
    $current = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    if (!$current || !$new || !$confirm) json_response(['success'=>false,'message'=>'All fields are required'], 400);
    if ($new !== $confirm) json_response(['success'=>false,'message'=>'New passwords do not match'], 400);
    // Fetch password hash
    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $hash = $stmt->fetchColumn();
    if (!$hash || !password_verify($current, $hash)) {
        json_response(['success'=>false,'message'=>'Current password is incorrect'], 400);
    }
    $newHash = password_hash($new, PASSWORD_DEFAULT);
    $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
    $upd->execute([$newHash, $user['id']]);
    json_response(['success'=>true,'message'=>'Password changed successfully']);
}

if ($action === 'avatar') {
    // Pre-flight checks for required PHP extensions
    if (!extension_loaded('gd')) {
        json_response(['success'=>false,'message'=>'Server image library (GD) is not enabled. Enable the gd extension in php.ini and restart Apache.'], 500);
    }
    if (!function_exists('finfo_open')) {
        json_response(['success'=>false,'message'=>'Fileinfo extension is not available. Enable the fileinfo extension in php.ini and restart Apache.'], 500);
    }
    if (empty($_FILES['avatar'])) {
        json_response(['success'=>false,'message'=>'No file uploaded'], 400);
    }
    if ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        $err = (int)$_FILES['avatar']['error'];
        $map = [
            UPLOAD_ERR_INI_SIZE   => 'The uploaded file exceeds the upload_max_filesize directive in php.ini. Increase upload_max_filesize and post_max_size, then restart Apache.',
            UPLOAD_ERR_FORM_SIZE  => 'The uploaded file exceeds the MAX_FILE_SIZE directive specified in the HTML form.',
            UPLOAD_ERR_PARTIAL    => 'The uploaded file was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on server.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk. Check permissions.',
            UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the file upload.',
        ];
        $msg = $map[$err] ?? ('Upload error code: ' . $err);
        json_response(['success'=>false,'message'=>$msg], 400);
    }
    $file = $_FILES['avatar'];
    if ($file['size'] > 2 * 1024 * 1024) { // 2MB
        json_response(['success'=>false,'message'=>'File too large (max 2MB)'], 400);
    }
    $finfo = @finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        json_response(['success'=>false,'message'=>'Failed to initialize file type detection'], 500);
    }
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $allowed = [ 'image/jpeg', 'image/png', 'image/webp' ];
    if (!in_array($mime, $allowed, true)) {
        json_response(['success'=>false,'message'=>'Unsupported file type'], 400);
    }
    $name = 'avatar_' . $user['id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg';
    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadDir)) {
        if (!@mkdir($uploadDir, 0777, true)) {
            json_response(['success'=>false,'message'=>'Failed to create uploads directory: ' . $uploadDir], 500);
        }
    }
    if (!is_writable($uploadDir)) {
        json_response(['success'=>false,'message'=>'Uploads directory is not writable: ' . $uploadDir], 500);
    }
    $thumbDir = $uploadDir . DIRECTORY_SEPARATOR . 'thumbs';
    if (!is_dir($thumbDir)) {
        if (!@mkdir($thumbDir, 0777, true)) {
            json_response(['success'=>false,'message'=>'Failed to create thumbnails directory: ' . $thumbDir], 500);
        }
    }
    if (!is_writable($thumbDir)) {
        json_response(['success'=>false,'message'=>'Thumbnails directory is not writable: ' . $thumbDir], 500);
    }

    // Load image into GD
    switch ($mime) {
        case 'image/jpeg':
            $src = @imagecreatefromjpeg($file['tmp_name']);
            break;
        case 'image/png':
            $src = @imagecreatefrompng($file['tmp_name']);
            break;
        case 'image/webp':
            $src = @imagecreatefromwebp($file['tmp_name']);
            break;
        default:
            $src = false;
    }
    if (!$src) {
        json_response(['success'=>false,'message'=>'Failed to process image. Ensure the uploaded file is a valid image and that the GD extension supports this format.'], 500);
    }
    $w = imagesx($src); $h = imagesy($src);
    // Make square crop centered
    $side = min($w, $h);
    $sx = (int)max(0, ($w - $side) / 2);
    $sy = (int)max(0, ($h - $side) / 2);
    $crop = imagecreatetruecolor($side, $side);
    imagecopy($crop, $src, 0, 0, $sx, $sy, $side, $side);
    imagedestroy($src);
    // Resize to 512
    $dst = imagecreatetruecolor(512, 512);
    imagecopyresampled($dst, $crop, 0, 0, 0, 0, 512, 512, $side, $side);
    // Save main jpg
    $dest = $uploadDir . DIRECTORY_SEPARATOR . $name;
    if (!@imagejpeg($dst, $dest, 90)) {
        json_response(['success'=>false,'message'=>'Failed to save processed image to disk'], 500);
    }
    // Create thumb 96x96
    $thumb = imagecreatetruecolor(96, 96);
    imagecopyresampled($thumb, $crop, 0, 0, 0, 0, 96, 96, $side, $side);
    $thumbPath = $thumbDir . DIRECTORY_SEPARATOR . $name;
    if (!@imagejpeg($thumb, $thumbPath, 90)) {
        json_response(['success'=>false,'message'=>'Failed to save thumbnail image to disk'], 500);
    }
    // Cleanup
    imagedestroy($crop);
    imagedestroy($dst);
    imagedestroy($thumb);

    $relPath = 'uploads/' . $name;
    $upd = $pdo->prepare('UPDATE users SET profile_image = ? WHERE id = ?');
    $upd->execute([$relPath, $user['id']]);
    json_response(['success'=>true,'message'=>'Profile image updated','path'=>$relPath]);
}

json_response(['success'=>false,'message'=>'Unknown action'], 400);
