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
    <title><?= e($title ?? 'Atur Ulang Password') ?></title>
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
                <?= lucide_icon('shield-check', '', 22) ?>
            </div>
            <h1 class="h4 mb-1">Atur Ulang Password</h1>
            <p class="small text-muted mb-0"><?= e($hospitalName) ?></p>
        </div>

        <?php if (!empty($flash) && !empty($flash['message'])): ?>
            <div class="alert alert-<?= ($flash['type'] ?? 'info') === 'error' ? 'danger' : e($flash['type']) ?>" role="alert">
                <div><?= e($flash['message']) ?></div>
            </div>
        <?php endif; ?>

        <form action="<?= url('auth/do-reset-password') ?>" method="POST">
            <?= CSRF::getField() ?>
            <input type="hidden" name="token" value="<?= e($token ?? '') ?>">

            <div class="form-group">
                <label for="password" class="form-label">Password Baru</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Minimal 8 karakter" required autofocus>
            </div>

            <div class="form-group mb-4">
                <label for="password_confirm" class="form-label">Ulangi Password Baru</label>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control" placeholder="Ketik ulang password baru" required>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                Simpan Password Baru
            </button>
        </form>

        <div class="pt-3 border-top text-center">
            <a href="<?= url('auth/login') ?>" class="small fw-semibold">Batal dan Kembali ke Login</a>
        </div>
    </div>
</body>
</html>
