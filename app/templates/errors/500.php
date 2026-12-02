<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 Gangguan Sistem - SIMRS</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap">
    <link rel="stylesheet" href="<?= function_exists('asset') ? asset('css/style.css') : 'assets/css/style.css' ?>">
</head>
<body class="error-shell">
    <div class="error-card">
        <div class="kpi-icon danger mx-auto mb-3" style="width: 56px; height: 56px; border-radius: 16px;">
            <?= function_exists('lucide_icon') ? lucide_icon('alert-triangle', '', 28) : '!' ?>
        </div>
        <div class="font-monospace fw-bold text-danger mb-2" style="font-size: 2rem;">500</div>
        <h1 class="h4 mb-2">Terjadi Gangguan Sistem</h1>
        <p class="text-muted mb-4">
            Permintaan Anda belum dapat diproses saat ini. Silakan muat ulang atau hubungi administrator SIMRS.
        </p>
        <div class="d-flex justify-content-center flex-wrap gap-2">
            <a href="<?= function_exists('url') ? url('') : '/' ?>" class="btn btn-primary">Beranda Rumah Sakit</a>
            <a href="<?= function_exists('url') ? url('dashboard') : '/dashboard' ?>" class="btn btn-secondary">Muat Ulang Dashboard</a>
        </div>
    </div>
</body>
</html>
