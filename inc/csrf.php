<?php
require_once __DIR__ . '/session.php';
$config = require __DIR__ . '/config.php';

function csrf_token(): string {
    global $config;
    if (empty($_SESSION[$config['app']['csrf_key']])) {
        $_SESSION[$config['app']['csrf_key']] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$config['app']['csrf_key']];
}

function csrf_field(): string {
    return '<input type="hidden" name="_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_verify(?string $token): bool {
    return is_string($token) && hash_equals(csrf_token(), $token);
}
