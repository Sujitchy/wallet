<?php
require_once __DIR__ . '/db.php';

function get_setting(string $key, $default = null) {
    global $pdo;
    static $cache = null;
    if ($cache === null) {
        try {
            $cache = [];
            $stmt = $pdo->query('SELECT `key`, `value` FROM settings');
            foreach ($stmt->fetchAll() as $row) {
                $cache[$row['key']] = $row['value'];
            }
        } catch (Throwable $e) {
            // Table may not exist yet
            $cache = [];
        }
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

function set_setting(string $key, $value): bool {
    global $pdo;
    $pdo->exec('CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        `key` VARCHAR(100) UNIQUE NOT NULL,
        `value` TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB');
    $stmt = $pdo->prepare('INSERT INTO settings(`key`, `value`) VALUES(?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
    $ok = $stmt->execute([$key, $value]);
    // bust cache
    if ($ok) {
        // reset local cache so subsequent get_setting reads fresh values
        $ref = new ReflectionFunction('get_setting');
        $static = $ref->getStaticVariables();
        if (isset($static['cache'])) {
            $static['cache'] = null;
        }
    }
    return $ok;
}

function all_settings(): array {
    global $pdo;
    try {
        $stmt = $pdo->query('SELECT `key`, `value` FROM settings');
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[$row['key']] = $row['value'];
        }
        return $out;
    } catch (Throwable $e) {
        return [];
    }
}
