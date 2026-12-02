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
    <title><?= e($title ?? 'Lupa Password') ?></title>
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
                <?= lucide_icon('mail', '', 22) ?>
            </div>
            <h1 class="h4 mb-1">Reset Password Staf</h1>
            <p class="small text-muted mb-0"><?= e($hospitalName) ?></p>
        </div>

        <?php if (!empty($flash) && !empty($flash['message'])): ?>
            <div class="alert alert-<?= ($flash['type'] ?? 'info') === 'error' ? 'danger' : e($flash['type']) ?>" role="alert">
                <div><?= e($flash['message']) ?></div>
            </div>
        <?php endif; ?>

        <p class="small text-muted mb-4">
            Masukkan alamat email yang terdaftar pada akun SIMRS Anda untuk menerima tautan pembaruan kata sandi.
        </p>

        <form action="<?= url('auth/do-forgot-password') ?>" method="POST">
            <?= CSRF::getField() ?>
            <div class="form-group mb-4">
                <label for="email" class="form-label">Alamat Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    placeholder="nama@rs.co.id"
                    value="<?= e(old('email')) ?>"
                    required
                    autofocus
                >
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                Kirim Tautan Reset Password
            </button>
        </form>

        <div class="pt-3 border-top text-center">
            <a href="<?= url('auth/login') ?>" class="small fw-semibold">&larr; Kembali ke Halaman Login</a>
        </div>
    </div>
</body>
</html>
