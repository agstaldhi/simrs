<?php

/**
 * SIMRS - PHPUnit Test Bootstrap File
 */

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('STORAGE_PATH', ROOT_PATH . '/storage');

if (file_exists(ROOT_PATH . '/vendor/autoload.php')) {
    require_once ROOT_PATH . '/vendor/autoload.php';
}

if (class_exists('Dotenv\Dotenv') && file_exists(ROOT_PATH . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(ROOT_PATH);
    $dotenv->safeLoad();
}

// Override app constants for test isolation
define('APP_ENV', 'testing');
define('APP_DEBUG', true);
define('BASE_URL', 'http://localhost');
define('SESSION_NAME', 'SIMRS_SESSION_TEST');
define('SESSION_LIFETIME', 7200);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);

date_default_timezone_set('Asia/Jakarta');

require_once APP_PATH . '/helpers/functions.php';
require_once APP_PATH . '/core/Autoloader.php';

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'PHPUnit Test Runner';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    // Prevent PHPUnit header warnings from session cookie settings in CLI
    ini_set('session.use_cookies', 0);
    ini_set('session.use_only_cookies', 0);
    ini_set('session.use_trans_sid', 0);

    session_start();
}
