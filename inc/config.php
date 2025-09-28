<?php
// Basic configuration for database and app
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'wallet_db',
        'user' => 'root',
        'pass' => '', // default XAMPP MySQL has empty password for root
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name' => 'SwiftPay',
        'base_url' => '/wallet', // adjust if your folder name differs
        'session_name' => 'swiftpay_session',
        'csrf_key' => 'swiftpay_csrf_token',
    ],
];
