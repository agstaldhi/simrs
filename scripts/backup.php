<?php

/**
 * Database Backup Script
 * 
 * Usage:
 * php scripts/backup.php
 * 
 * Or via cron:
 * 0 2 * * * /usr/bin/php /var/www/simrs/scripts/backup.php
 */

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
if (class_exists('Dotenv\Dotenv') && file_exists(__DIR__ . '/../.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->safeLoad();
}

require_once __DIR__ . '/../app/helpers/functions.php';

$config = require __DIR__ . '/../config/db.php';

preg_match('/dbname=([^;]+)/', $config['dsn'], $dbMatch);
preg_match('/host=([^;]+)/', $config['dsn'], $hostMatch);
preg_match('/port=([^;]+)/', $config['dsn'], $portMatch);
preg_match('/unix_socket=([^;]+)/', $config['dsn'], $socketMatch);

$dbName = $dbMatch[1] ?? 'simrs';
$dbHost = $hostMatch[1] ?? 'localhost';
$dbPort = $portMatch[1] ?? null;
$dbSocket = $socketMatch[1] ?? null;
$dbUser = $config['user'];
$dbPass = $config['pass'];

$backupDir = __DIR__ . '/../storage/backups';
$logDir = __DIR__ . '/../storage/logs';
$retentionDays = 30;

if (!is_dir($backupDir)) {
    mkdir($backupDir, 0750, true);
}
if (!is_dir($logDir)) {
    mkdir($logDir, 0750, true);
}

$timestamp = date('Y-m-d_H-i-s');
$backupFile = $backupDir . '/backup_' . $dbName . '_' . $timestamp . '.sql';
$backupFileGz = $backupFile . '.gz';
$errLogTemp = $logDir . '/mysqldump_stderr.log';

echo "===========================================\n";
echo "SIMRS Database Backup\n";
echo "===========================================\n";
echo "Database: $dbName\n";
echo "Host: $dbHost\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n";
echo "===========================================\n\n";

echo "Starting backup...\n";

if ($dbPass !== '') {
    putenv('MYSQL_PWD=' . $dbPass);
}

$extraFlags = '';
if (!empty($dbPort)) {
    $extraFlags .= ' --port=' . escapeshellarg($dbPort);
}
if (!empty($dbSocket)) {
    $extraFlags .= ' --socket=' . escapeshellarg($dbSocket);
}

$command = sprintf(
    'mysqldump --host=%s --user=%s%s --single-transaction --routines --triggers %s > %s 2> %s',
    escapeshellarg($dbHost),
    escapeshellarg($dbUser),
    $extraFlags,
    escapeshellarg($dbName),
    escapeshellarg($backupFile),
    escapeshellarg($errLogTemp)
);

exec($command, $output, $returnVar);
putenv('MYSQL_PWD');

if ($returnVar !== 0) {
    $errDetails = file_exists($errLogTemp) ? trim((string) file_get_contents($errLogTemp)) : implode("\n", $output);
    echo "ERROR: Backup failed!\n";
    echo "Output: " . $errDetails . "\n";

    $logFile = $logDir . '/backup_errors.log';
    $errorMsg = sprintf(
        "[%s] Backup failed for database %s. Return code: %d. Output: %s\n",
        date('Y-m-d H:i:s'),
        $dbName,
        $returnVar,
        $errDetails
    );
    file_put_contents($logFile, $errorMsg, FILE_APPEND);

    exit(1);
}

echo "Backup created: $backupFile\n";

$fileSize = (int) filesize($backupFile);
$fileSizeMB = round($fileSize / 1024 / 1024, 2);
echo "File size: $fileSizeMB MB\n";

echo "Compressing backup...\n";

$compressedOk = false;
if (function_exists('gzopen')) {
    $in = fopen($backupFile, 'rb');
    $gz = gzopen($backupFileGz, 'wb9');
    if ($in && $gz) {
        while (!feof($in)) {
            gzwrite($gz, fread($in, 524288));
        }
        fclose($in);
        gzclose($gz);
        @unlink($backupFile);
        $compressedOk = file_exists($backupFileGz);
    }
}

if ($compressedOk) {
    $compressedSize = (int) filesize($backupFileGz);
    $compressedSizeMB = round($compressedSize / 1024 / 1024, 2);
    $compressionRatio = $fileSize > 0 ? round((1 - $compressedSize / $fileSize) * 100, 1) : 0.0;

    echo "Backup compressed: $backupFileGz\n";
    echo "Compressed size: $compressedSizeMB MB\n";
    echo "Compression ratio: $compressionRatio%\n";
    $finalBackupPath = $backupFileGz;
} else {
    echo "Warning: Compression unavailable, keeping uncompressed backup\n";
    $finalBackupPath = $backupFile;
}

if (file_exists($finalBackupPath)) {
    echo "Encrypting backup...\n";
    $rawContent = file_get_contents($finalBackupPath);
    $key = env('DB_BACKUP_KEY');
    if (empty($key)) {
        fwrite(STDERR, "Error: DB_BACKUP_KEY belum diatur di file .env. Enkripsi backup dibatalkan.\n");
        exit(1);
    }
    $iv = random_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted = openssl_encrypt($rawContent, 'aes-256-cbc', hash('sha256', $key, true), 0, $iv);
    if ($encrypted === false) {
        fwrite(STDERR, "Error: Gagal mengenkripsi file backup.\n");
        exit(1);
    }
    $fileContent = base64_encode($iv) . '::' . $encrypted;
    file_put_contents($finalBackupPath, $fileContent);
    echo "Backup encrypted successfully.\n";
}

echo "\nCleaning old backups (retention: $retentionDays days)...\n";

$files = glob($backupDir . '/backup_*.sql*') ?: [];
$deletedCount = 0;
$currentTime = time();

foreach ($files as $file) {
    $fileAge = $currentTime - filemtime($file);
    $fileAgeDays = $fileAge / 86400;

    if ($fileAgeDays > $retentionDays) {
        if (unlink($file)) {
            echo "Deleted old backup: " . basename($file) . " (age: " . round($fileAgeDays, 1) . " days)\n";
            $deletedCount++;
        }
    }
}

if ($deletedCount === 0) {
    echo "No old backups to delete\n";
} else {
    echo "Deleted $deletedCount old backup(s)\n";
}

$finalSize = file_exists($finalBackupPath) ? (int) filesize($finalBackupPath) : 0;
$finalSizeMB = round($finalSize / 1024 / 1024, 2);
$logFile = $logDir . '/backup_success.log';
$successMsg = sprintf(
    "[%s] Backup successful. File: %s, Size: %s MB\n",
    date('Y-m-d H:i:s'),
    basename($finalBackupPath),
    $finalSizeMB
);
file_put_contents($logFile, $successMsg, FILE_APPEND);

try {
    $pdo = new PDO($config['dsn'], $config['user'], $config['pass'], $config['options']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("
        INSERT INTO backups (
            backup_number, backup_type, backup_method,
            file_name, file_path, file_size,
            backup_start, backup_end, status
        ) VALUES (
            ?, 'full', 'scheduled',
            ?, ?, ?,
            ?, NOW(), 'completed'
        )
    ");

    $backupNumber = 'BKP-' . date('Ymd-His');
    $fileName = basename($finalBackupPath);

    $stmt->execute([
        $backupNumber,
        $fileName,
        $finalBackupPath,
        $finalSize,
        date('Y-m-d H:i:s')
    ]);

    echo "\nBackup record saved to database\n";
} catch (PDOException $e) {
    echo "\nWarning: Could not save backup record to database: " . $e->getMessage() . "\n";
}

echo "\n===========================================\n";
echo "Backup completed successfully!\n";
echo "===========================================\n";

exit(0);
