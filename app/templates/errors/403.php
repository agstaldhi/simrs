<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak - SIMRS</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="error-shell">
    <div class="error-card">
        <div class="kpi-icon warning mx-auto mb-3" style="width: 56px; height: 56px; border-radius: 16px;">
            <?= lucide_icon('shield-check', '', 28) ?>
        </div>
        <div class="font-monospace fw-bold text-warning mb-2" style="font-size: 2rem;">403</div>
        <h1 class="h4 mb-2">Akses Ditolak</h1>
        <p class="text-muted mb-4">
            Peran akun Anda tidak memiliki izin untuk membuka halaman atau tindakan ini.
        </p>
        <div class="d-flex justify-content-center flex-wrap gap-2">
            <a href="<?= url('dashboard') ?>" class="btn btn-primary">Ke Dashboard SIMRS</a>
            <a href="<?= url('') ?>" class="btn btn-secondary">Website Rumah Sakit</a>
        </div>
    </div>
</body>
</html>
