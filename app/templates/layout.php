<?php
/**
 * SIMRS Authenticated Shell Layout
 */
$user = Auth::user();
$flash = Session::getFlash();
$hospitalInfo = Database::fetchOne("SELECT name FROM hospital_info ORDER BY id ASC LIMIT 1");
$hospitalName = $hospitalInfo['name'] ?? config('app.app_name', 'SIMRS');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= e($title ?? $hospitalName) ?></title>
    <meta name="csrf-token" content="<?= e(CSRF::getToken()) ?>">
    <link rel="icon" type="image/x-icon" href="<?= asset('images/favicon.ico') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=<?= @filemtime(PUBLIC_PATH . '/assets/css/style.css') ?: 1 ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>?v=<?= @filemtime(PUBLIC_PATH . '/assets/css/responsive.css') ?: 1 ?>">
</head>
<body>
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <div class="wrapper">
        <?php if ($user): ?>
            <?php include __DIR__ . '/sidebar.php'; ?>
        <?php endif; ?>

        <div class="main-content" <?= !$user ? 'style="margin-left: 0;"' : '' ?>>
            <?php include __DIR__ . '/header.php'; ?>

            <main id="main-content" class="page-content" role="main">
                <?php if (!empty($flash) && !empty($flash['message'])): ?>
                    <?php $alertType = ($flash['type'] ?? 'info') === 'error' ? 'danger' : ($flash['type'] ?? 'info'); ?>
                    <div class="alert alert-<?= e($alertType) ?>" role="alert">
                        <div><?= e($flash['message']) ?></div>
                        <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup pesan">&times;</button>
                    </div>
                <?php endif; ?>

                <?= $content ?>
            </main>

            <?php include __DIR__ . '/footer.php'; ?>
        </div>
    </div>

    <div class="toast-container" id="toastContainer" aria-live="polite"></div>

    <script src="<?= asset('js/app.js') ?>"></script>
    <script src="<?= asset('js/mobile-menu.js') ?>"></script>
    <?php if (isset($scripts)): ?>
        <?= $scripts ?>
    <?php endif; ?>
</body>
</html>
