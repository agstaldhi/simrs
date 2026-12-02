<?php

/**
 * Database Configuration
 */

$dbDsn = $_ENV['DB_DSN'] ?? $_SERVER['DB_DSN'] ?? (getenv('DB_DSN') ?: 'mysql:host=localhost;dbname=simrs;charset=utf8mb4');
$dbUser = $_ENV['DB_USER'] ?? $_SERVER['DB_USER'] ?? (getenv('DB_USER') !== false ? getenv('DB_USER') : 'root');
$dbPass = $_ENV['DB_PASS'] ?? $_SERVER['DB_PASS'] ?? (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

return [
    'dsn' => $dbDsn,
    'user' => $dbUser,
    'pass' => $dbPass,
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        (defined('Pdo\Mysql::ATTR_INIT_COMMAND')
            ? Pdo\Mysql::ATTR_INIT_COMMAND
            : PDO::MYSQL_ATTR_INIT_COMMAND) => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ]
];
