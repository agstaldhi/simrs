<?php

function e($string)
{
    return htmlspecialchars((string) ($string ?? ''), ENT_QUOTES, 'UTF-8');
}

function url($path = '')
{
    return BASE_URL . '/' . ltrim((string) ($path ?? ''), '/');
}

function asset($path)
{
    return BASE_URL . '/assets/' . ltrim((string) ($path ?? ''), '/');
}

function redirect($url)
{
    header('Location: ' . url($url));
    exit;
}

function back()
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $baseHost = parse_url(BASE_URL, PHP_URL_HOST);
    $refHost = $referer !== '' ? parse_url($referer, PHP_URL_HOST) : null;
    $target = ($referer !== '' && ($refHost === null || ($baseHost !== null && strcasecmp((string) $refHost, (string) $baseHost) === 0)))
        ? $referer
        : BASE_URL;
    header('Location: ' . $target);
    exit;
}

function old($key, $default = '')
{
    return $_SESSION['old_input'][$key] ?? $default;
}

function flashOld($data)
{
    $_SESSION['old_input'] = $data;
}

function clearOld()
{
    unset($_SESSION['old_input']);
}

function formatRupiah($amount)
{
    $numericAmount = is_numeric($amount) ? (float) $amount : 0.0;
    return 'Rp ' . number_format($numericAmount, 0, ',', '.');
}

function formatDate($date, $format = 'd-m-Y')
{
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }

    $timestamp = strtotime((string) $date);
    return $timestamp === false ? '-' : date($format, $timestamp);
}

function formatDatetime($datetime, $format = 'd-m-Y H:i')
{
    if (empty($datetime) || $datetime === '0000-00-00 00:00:00') {
        return '-';
    }

    $timestamp = strtotime((string) $datetime);
    return $timestamp === false ? '-' : date($format, $timestamp);
}

function calculateAge($birthDate)
{
    if (empty($birthDate) || $birthDate === '0000-00-00') {
        return 0;
    }

    try {
        $birth = new DateTime((string) $birthDate);
        $today = new DateTime();
        return $birth->diff($today)->y;
    } catch (Exception $e) {
        return 0;
    }
}

function generateRandomString($length = 10)
{
    $length = max(1, (int) $length);
    $bytes = (int) ceil($length / 2);
    return substr(bin2hex(random_bytes($bytes)), 0, $length);
}

/**
 * Get the next sequential value for a key using row-level SELECT ... FOR UPDATE locking.
 */
function getNextSequence($key)
{
    static $seqPdo = null;
    if ($seqPdo === null) {
        try {
            $config = require __DIR__ . '/../../config/db.php';
            $seqPdo = new PDO(
                $config['dsn'],
                $config['user'],
                $config['pass'],
                $config['options']
            );
            $seqPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (Exception $e) {
            error_log("Failed to create sequence DB connection: " . $e->getMessage());
            // Fallback to default connection if separate connection fails
            $seqPdo = Database::getConnection();
        }
    }

    $isInTransaction = $seqPdo->inTransaction();
    if (!$isInTransaction) {
        $seqPdo->beginTransaction();
    }

    try {
        // Ensure row exists before locking to prevent gap-lock deadlocks or duplicate inserts on new keys
        $stmtIgnore = $seqPdo->prepare("INSERT IGNORE INTO sequences (sequence_key, current_value) VALUES (?, 0)");
        $stmtIgnore->execute([$key]);

        // Use prepared statements on the separate connection
        $stmtSelect = $seqPdo->prepare("SELECT current_value FROM sequences WHERE sequence_key = ? FOR UPDATE");
        $stmtSelect->execute([$key]);
        $row = $stmtSelect->fetch(PDO::FETCH_ASSOC);

        $nextVal = intval($row['current_value'] ?? 0) + 1;
        $stmtUpdate = $seqPdo->prepare("UPDATE sequences SET current_value = ? WHERE sequence_key = ?");
        $stmtUpdate->execute([$nextVal, $key]);

        if (!$isInTransaction) {
            $seqPdo->commit();
        }

        return $nextVal;
    } catch (Exception $e) {
        if (!$isInTransaction) {
            $seqPdo->rollBack();
        }
        throw $e;
    }
}

function generateMRN()
{
    $prefix = config('app.mrn_prefix', 'RM');
    $year = date('Y');
    $sequenceKey = "mrn_{$prefix}_{$year}";
    $number = getNextSequence($sequenceKey);

    return sprintf("%s-%s-%04d", $prefix, $year, $number);
}

function generateDocumentNumber($prefix, $table, $column)
{
    $year = date('Y');
    $sequenceKey = "doc_{$prefix}_{$table}_{$column}_{$year}";
    $number = getNextSequence($sequenceKey);

    return sprintf("%s-%s-%04d", $prefix, $year, $number);
}

function isActiveRoute($route)
{
    $currentPath = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $targetPath = trim((string) $route, '/');
    if ($targetPath === '') {
        return $currentPath === '';
    }
    return $currentPath === $targetPath || str_starts_with($currentPath, $targetPath . '/');
}

function activeClass($route, $class = 'active')
{
    return isActiveRoute($route) ? $class : '';
}

function dd($var)
{
    echo '<pre>';
    var_dump($var);
    echo '</pre>';
    die();
}

function dump($var)
{
    echo '<pre>';
    var_dump($var);
    echo '</pre>';
}

function config($key, $default = null)
{
    static $config = [];

    if (empty($config)) {
        $configDir = __DIR__ . '/../../config/';
        foreach (glob($configDir . '*.php') ?: [] as $file) {
            $name = basename($file, '.php');
            $config[$name] = require $file;
        }
    }

    $keys = explode('.', (string) $key);
    $value = $config;

    foreach ($keys as $k) {
        if (!isset($value[$k])) {
            return $default;
        }
        $value = $value[$k];
    }

    return $value;
}

function env($key, $default = null)
{
    if (array_key_exists($key, $_ENV)) {
        $value = $_ENV[$key];
    } elseif (array_key_exists($key, $_SERVER)) {
        $value = $_SERVER[$key];
    } else {
        $value = getenv($key);
        if ($value === false) {
            return $default;
        }
    }

    if (!is_string($value)) {
        return $value;
    }

    switch (strtolower($value)) {
        case 'true':
        case '(true)':
            return true;
        case 'false':
        case '(false)':
            return false;
        case 'empty':
        case '(empty)':
            return '';
        case 'null':
        case '(null)':
            return null;
    }

    return $value;
}

function sanitize($data)
{
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags((string) ($data ?? '')), ENT_QUOTES, 'UTF-8');
}

function isAjax()
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function isPost()
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function isGet()
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET';
}

function uploadedFile($name)
{
    if (!isset($_FILES[$name]) || $_FILES[$name]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    return [
        'name' => $_FILES[$name]['name'],
        'type' => $_FILES[$name]['type'],
        'tmp_name' => $_FILES[$name]['tmp_name'],
        'size' => $_FILES[$name]['size'],
        'error' => $_FILES[$name]['error']
    ];
}

function formatFileSize($bytes)
{
    $bytes = max(0.0, (float) ($bytes ?? 0));
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;

    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }

    return round($bytes, 2) . ' ' . $units[$i];
}

function truncate($text, $length = 100, $suffix = '...')
{
    $text = (string) ($text ?? '');
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text, 'UTF-8') <= $length) {
            return $text;
        }
        return mb_substr($text, 0, $length, 'UTF-8') . $suffix;
    }

    if (strlen($text) <= $length) {
        return $text;
    }

    return substr($text, 0, $length) . $suffix;
}

function slug($text)
{
    $text = strtolower((string) ($text ?? ''));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-');
}

function pluralize($count, $singular, $plural = null)
{
    if ($count == 1) {
        return $singular;
    }

    return $plural ?? $singular . 's';
}

function getClientIP()
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function breadcrumb($items)
{
    $html = '<nav aria-label="breadcrumb"><ol class="breadcrumb">';

    $count = count($items);
    $i = 1;

    foreach ($items as $label => $url) {
        if ($i == $count) {
            $html .= '<li class="breadcrumb-item active" aria-current="page">' . e($label) . '</li>';
        } else {
            $html .= '<li class="breadcrumb-item"><a href="' . url($url) . '">' . e($label) . '</a></li>';
        }
        $i++;
    }

    $html .= '</ol></nav>';

    return $html;
}

function dayNameId($dayEn)
{
    $dayKey = strtolower((string) ($dayEn ?? ''));
    $days = [
        'monday' => 'Senin',
        'tuesday' => 'Selasa',
        'wednesday' => 'Rabu',
        'thursday' => 'Kamis',
        'friday' => 'Jumat',
        'saturday' => 'Sabtu',
        'sunday' => 'Minggu'
    ];

    return $days[$dayKey] ?? (string) ($dayEn ?? '');
}

function monthNameId($month)
{
    $months = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    return $months[(int) $month] ?? '';
}

require_once __DIR__ . '/ui_helpers.php';
