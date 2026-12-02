<?php
$hospitalInfo = Database::fetchOne("SELECT name FROM hospital_info ORDER BY id ASC LIMIT 1");
$hospitalName = $hospitalInfo['name'] ?? 'SIMRS';
$flash = Session::getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Login Staf SIMRS') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body class="auth-shell">
    <div class="auth-card">
        <div class="text-center mb-4">
            <div class="brand-mark mx-auto mb-3" style="width: 48px; height: 48px; border-radius: 14px;">
                <?= lucide_icon('heart-pulse', '', 24) ?>
            </div>
            <h1 class="h4 mb-1"><?= e($hospitalName) ?></h1>
            <p class="small text-muted mb-0">Masuk ke Portal Staf SIMRS Terpadu</p>
        </div>

        <?php if (!empty($flash) && !empty($flash['message'])): ?>
            <div class="alert alert-<?= ($flash['type'] ?? 'info') === 'error' ? 'danger' : e($flash['type']) ?>" role="alert">
                <div><?= e($flash['message']) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($timeout)): ?>
            <div class="alert alert-warning" role="alert">
                <div>Sesi Anda telah berakhir. Silakan login kembali.</div>
            </div>
        <?php endif; ?>

        <form action="<?= url('auth/do-login') ?>" method="POST">
            <?= CSRF::getField() ?>

            <div class="form-group">
                <label for="username" class="form-label">Username atau Email</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    placeholder="Masukkan username atau email"
                    value="<?= e(old('username')) ?>"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="Masukkan password"
                    required
                >
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <label class="form-check mb-0" style="cursor: pointer;">
                    <input type="checkbox" id="remember" name="remember" class="form-check-input" value="1">
                    <span class="small text-secondary">Ingat saya</span>
                </label>
                <a href="<?= url('auth/forgot-password') ?>" class="small fw-semibold">Lupa password?</a>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                <?= lucide_icon('lock', '', 17) ?>
                <span>Masuk ke SIMRS</span>
            </button>
        </form>

        <div class="pt-3 border-top text-center">
            <a href="<?= url('') ?>" class="small text-muted">
                &larr; Kembali ke Website Utama Rumah Sakit
            </a>
        </div>
    </div>
</body>
</html>
