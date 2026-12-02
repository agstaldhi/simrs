<?php
$hospitalInfo = Database::fetchOne("SELECT name FROM hospital_info ORDER BY id ASC LIMIT 1");
$hospitalName = $hospitalInfo['name'] ?? config('app.app_name', 'SIMRS');
?>
<footer class="app-footer">
    <span>&copy; <?= date('Y') ?> <?= e($hospitalName) ?> | SIMRS Terpadu</span>
    <div class="d-flex align-items-center gap-3">
        <a href="<?= url('') ?>" target="_blank" rel="noopener">Website Rumah Sakit</a>
        <a href="<?= url('integrasi') ?>">SATUSEHAT &amp; BPJS</a>
    </div>
</footer>
