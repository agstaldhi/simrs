<?php

/**
 * Encrypt plaintext NIK & insurance_number rows in `patients` and populate HMAC search hashes.
 * Safe and idempotent to run repeatedly.
 */

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');

if (file_exists(ROOT_PATH . '/vendor/autoload.php')) {
    require_once ROOT_PATH . '/vendor/autoload.php';
}
if (class_exists('Dotenv\Dotenv') && file_exists(ROOT_PATH . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(ROOT_PATH);
    $dotenv->safeLoad();
}

require_once APP_PATH . '/helpers/functions.php';
require_once APP_PATH . '/core/Autoloader.php';

$patients = Database::fetchAll("SELECT id, nik, nik_hash, insurance_number, insurance_number_hash FROM patients");
$updated = 0;

foreach ($patients as $p) {
    $updates = [];

    if (!empty($p['nik'])) {
        $plainNik = Crypt::decrypt($p['nik']);
        if (!empty($plainNik)) {
            $expectedHash = Crypt::hash($plainNik);
            if ($p['nik_hash'] !== $expectedHash || !str_starts_with((string) $p['nik'], 'v2:')) {
                $updates['nik'] = Crypt::encrypt($plainNik);
                $updates['nik_hash'] = $expectedHash;
            }
        }
    }

    if (!empty($p['insurance_number'])) {
        $plainIns = Crypt::decrypt($p['insurance_number']);
        if (!empty($plainIns)) {
            $expectedInsHash = Crypt::hash($plainIns);
            if ($p['insurance_number_hash'] !== $expectedInsHash || !str_starts_with((string) $p['insurance_number'], 'v2:')) {
                $updates['insurance_number'] = Crypt::encrypt($plainIns);
                $updates['insurance_number_hash'] = $expectedInsHash;
            }
        }
    }

    if (!empty($updates)) {
        Database::update('patients', $updates, ['id' => $p['id']]);
        $updated++;
    }
}

echo "Patient encryption backfill complete. Updated {$updated} row(s).\n";
