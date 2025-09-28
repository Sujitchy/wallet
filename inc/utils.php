<?php
$config = require __DIR__ . '/config.php';

function base_url(string $path = ''): string {
    global $config;
    $base = rtrim($config['app']['base_url'], '/');
    $path = ltrim($path, '/');
    return $base . ($path ? '/' . $path : '');
}

function redirect(string $path): void {
    header('Location: ' . base_url($path));
    exit;
}

function e(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function json_response(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function validate_amount($amount): bool {
    return is_numeric($amount) && $amount > 0 && $amount < 10000000; // basic sanity
}

function uuidv4(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

// --- Flash messaging helpers ---
// Stores a one-time message in the session
function set_flash(string $type, string $message): void {
    if (!isset($_SESSION)) { @session_start(); }
    $_SESSION['flash'] = [
        'type' => $type, // 'success' | 'error' | 'info'
        'message' => $message,
    ];
}

// Retrieves and clears the flash message
function get_flash(): ?array {
    if (!isset($_SESSION)) { @session_start(); }
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// Helper to render a flash message block
function render_flash(): void {
    $flash = get_flash();
    if (!$flash) return;
    $type = $flash['type'] ?? 'info';
    $msg = e($flash['message'] ?? '');
    $classes = [
        'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'error'   => 'bg-rose-50 text-rose-700 border-rose-200',
        'info'    => 'bg-sky-50 text-sky-700 border-sky-200',
    ];
    $cls = $classes[$type] ?? $classes['info'];
    echo '<div class="mb-4 px-4 py-3 rounded border '.$cls.'">'.$msg.'</div>';
}
