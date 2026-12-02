<?php

/**
 * SIMRS Application Entry Point
 */

ob_start();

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

$appConfig = require ROOT_PATH . '/config/app.php';

define('APP_ENV', $appConfig['environment'] ?? 'production');
define('APP_DEBUG', $appConfig['debug'] ?? false);
define('BASE_URL', $appConfig['app_url'] ?? 'http://localhost');
define('SESSION_NAME', $appConfig['session_name'] ?? 'SIMRS_SESSION');
define('SESSION_LIFETIME', $appConfig['session_lifetime'] ?? 7200);
define('LOGIN_MAX_ATTEMPTS', $appConfig['login_max_attempts'] ?? 5);
define('LOGIN_LOCKOUT_MINUTES', $appConfig['login_lockout_minutes'] ?? 15);

if (!is_dir(STORAGE_PATH . '/logs')) {
    @mkdir(STORAGE_PATH . '/logs', 0750, true);
}

if (APP_ENV === 'production') {
    ini_set('display_errors', 0);
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
} else {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
}

date_default_timezone_set($appConfig['timezone'] ?? 'Asia/Jakarta');

ini_set('log_errors', 1);
ini_set('error_log', STORAGE_PATH . '/logs/php_errors.log');

set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }

    $errorLog = sprintf(
        "[%s] Error %d: %s in %s on line %d\n",
        date('Y-m-d H:i:s'),
        $errno,
        $errstr,
        $errfile,
        $errline
    );

    @error_log($errorLog, 3, STORAGE_PATH . '/logs/app_errors.log');

    $isNonVisualError = in_array($errno, [E_DEPRECATED, E_USER_DEPRECATED, E_NOTICE, E_USER_NOTICE], true);
    $isAjaxRequest = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    // Avoid corrupting JSON responses or binary downloads with inline HTML errors
    if (APP_DEBUG && !$isNonVisualError && !$isAjaxRequest && !isset($_GET['export'])) {
        echo '<b>Error [' . (int) $errno . ']:</b> '
            . htmlspecialchars((string) $errstr, ENT_QUOTES, 'UTF-8')
            . ' in <b>' . htmlspecialchars((string) $errfile, ENT_QUOTES, 'UTF-8')
            . '</b> on line <b>' . (int) $errline . '</b><br>';
    }

    return true;
});

set_exception_handler(function ($exception) {
    $errorLog = sprintf(
        "[%s] Exception: %s in %s on line %d\nStack trace:\n%s\n",
        date('Y-m-d H:i:s'),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    );

    @error_log($errorLog, 3, STORAGE_PATH . '/logs/app_errors.log');

    if (ob_get_level() > 0) {
        ob_clean();
    }

    http_response_code(500);

    $isAjaxRequest = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    if ($isAjaxRequest) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => APP_DEBUG ? $exception->getMessage() : 'Terjadi gangguan sistem internal.'
        ]);
        return;
    }

    if (APP_DEBUG) {
        echo '<h1>Exception</h1>';
        echo '<p><b>Message:</b> ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
        echo '<p><b>File:</b> ' . htmlspecialchars($exception->getFile(), ENT_QUOTES, 'UTF-8') . '</p>';
        echo '<p><b>Line:</b> ' . (int) $exception->getLine() . '</p>';
        echo '<pre>' . htmlspecialchars($exception->getTraceAsString(), ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        require APP_PATH . '/templates/errors/500.php';
    }
});

require_once APP_PATH . '/helpers/functions.php';
require_once APP_PATH . '/core/Autoloader.php';

if (APP_ENV === 'production') {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

    if (!$isHttps) {
        $parsedBase = parse_url(BASE_URL);
        $safeHost = $parsedBase['host'] ?? '';
        if ($safeHost !== '') {
            $port = isset($parsedBase['port']) ? ':' . (int) $parsedBase['port'] : '';
            $reqUri = $_SERVER['REQUEST_URI'] ?? '/';
            header('Location: https://' . $safeHost . $port . $reqUri, true, 301);
            exit;
        }
    }
}

Session::init();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (APP_ENV === 'production') {
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; img-src 'self' data:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com;");
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

$middlewareDir = APP_PATH . '/middleware/';
if (is_dir($middlewareDir)) {
    foreach (glob($middlewareDir . '*.php') ?: [] as $file) {
        require_once $file;
    }
}

try {
    $router = new Router();
    require_once APP_PATH . '/routes.php';

    $method = $_SERVER['REQUEST_METHOD'];
    $url = $_GET['url'] ?? '/';

    $router->dispatch($method, $url);
} catch (Throwable $e) {
    @error_log("Application Error: " . $e->getMessage() . "\n", 3, STORAGE_PATH . '/logs/app_errors.log');

    if (APP_DEBUG) {
        throw $e;
    } else {
        if (ob_get_level() > 0) {
            ob_clean();
        }
        http_response_code(500);
        require APP_PATH . '/templates/errors/500.php';
    }
}

if (ob_get_level() > 0) {
    ob_end_flush();
}
