<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

// Ensure role columns exist (MySQL 8+ supports IF NOT EXISTS)
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_super_admin TINYINT(1) NOT NULL DEFAULT 0");
} catch (Throwable $_) {
    // ignore if not supported
}

function current_user(): ?array {
    if (!empty($_SESSION['user_id'])) {
        global $pdo;
        $stmt = $pdo->prepare('SELECT id, name, email, is_admin, 
              IFNULL(is_super_admin, 0) AS is_super_admin, profile_image FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        return $user ?: null;
    }
    return null;
}

function require_login(): void {
    if (!current_user()) {
        redirect('login.php');
    }
}

function login(string $email, string $password): bool {
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, password, is_blocked FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    if ($row && (int)$row['is_blocked'] === 1) {
        // Blocked users cannot log in
        return false;
    }
    if ($row && password_verify($password, $row['password'])) {
        $_SESSION['user_id'] = $row['id'];
        return true;
    }
    return false;
}

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function register(string $name, string $email, string $password): array {
    global $pdo;
    // Check existing
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $check->execute([$email]);
    if ($check->fetch()) {
        return [false, 'Email already registered'];
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
        $stmt->execute([$name, $email, $hash]);
        $userId = (int)$pdo->lastInsertId();
        $address = uuidv4();
        $wallet = $pdo->prepare('INSERT INTO wallets (user_id, address, balance) VALUES (?, ?, 0.00)');
        $wallet->execute([$userId, $address]);
        $pdo->commit();
        return [true, 'Registered successfully'];
    } catch (Exception $e) {
        $pdo->rollBack();
        return [false, 'Registration failed'];
    }
}

function user_wallet(array $user): ?array {
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, address, balance FROM wallets WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $wallet = $stmt->fetch();
    return $wallet ?: null;
}

// --- Role helpers ---
function is_super_admin_user(?array $user): bool {
    return !empty($user) && !empty($user['is_super_admin']);
}

function is_admin_user(?array $user): bool {
    return !empty($user) && (!empty($user['is_admin']) || !empty($user['is_super_admin']));
}
