<?php
$hospitalName = $hospital['name'] ?? 'Rumah Sakit Umum';
$hospitalCity = $hospital['city'] ?? '';
$hospitalPhone = $hospital['phone'] ?? '-';
$hospitalEmail = $hospital['email'] ?? '-';
$hospitalHours = $hospital['operating_hours'] ?? 'IGD 24 Jam | Poliklinik 08:00 - 20:00';
$hospitalAccreditation = $hospital['accreditation'] ?? 'Terakreditasi';
$hospitalLicense = $hospital['license_number'] ?? '-';
$activeNav = $activePublicNav ?? '';
$flash = null;
if (isset($_SESSION['flash']) && ($_SESSION['flash']['message'] ?? '') !== 'Silakan login terlebih dahulu') {
    $flash = Session::getFlash();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(CSRF::getToken()) ?>">
    <title><?= e($title ?? $hospitalName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=<?= @filemtime(PUBLIC_PATH . '/assets/css/style.css') ?: 1 ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>?v=<?= @filemtime(PUBLIC_PATH . '/assets/css/responsive.css') ?: 1 ?>">
    <link rel="stylesheet" href="<?= asset('css/public.css') ?>?v=<?= @filemtime(PUBLIC_PATH . '/assets/css/public.css') ?: 1 ?>">
</head>
<body class="pub-body">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <div class="pub-topbar">
        <div class="pub-container pub-topbar-inner">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <span class="pub-topbar-item">
                    <?= lucide_icon('phone', '', 15) ?>
                    <span>IGD &amp; Informasi: <strong><?= e($hospitalPhone) ?></strong></span>
                </span>
                <span class="pub-topbar-item pub-topbar-desktop">
                    <?= lucide_icon('clock', '', 15) ?>
                    <span><?= e($hospitalHours) ?></span>
                </span>
            </div>
            <span class="pub-topbar-item pub-topbar-desktop">
                <?= lucide_icon('shield-check', '', 15) ?>
                <span>Akreditasi <?= e($hospitalAccreditation) ?></span>
            </span>
        </div>
    </div>

    <header class="pub-header">
        <div class="pub-container pub-nav-inner">
            <a href="<?= url('') ?>" class="pub-brand">
                <span class="brand-mark">
                    <?= lucide_icon('heart-pulse', '', 20) ?>
                </span>
                <span>
                    <span class="pub-brand-name"><?= e($hospitalName) ?></span>
                    <span class="pub-brand-meta"><?= e($hospitalCity !== '' ? 'Kota ' . $hospitalCity : 'Portal Pasien Terintegrasi') ?></span>
                </span>
            </a>

            <nav aria-label="Navigasi utama">
                <ul class="pub-nav-links">
                    <li><a href="<?= url('') ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Beranda</a></li>
                    <li><a href="<?= url('layanan') ?>" class="<?= $activeNav === 'services' ? 'active' : '' ?>">Layanan</a></li>
                    <li><a href="<?= url('jadwal-dokter') ?>" class="<?= $activeNav === 'doctors' ? 'active' : '' ?>">Jadwal Dokter</a></li>
                    <li><a href="<?= url('cek-antrean') ?>" class="<?= $activeNav === 'queue' ? 'active' : '' ?>">Cek Antrean</a></li>
                </ul>
            </nav>

            <div class="pub-nav-actions">
                <?php if (Auth::check()): ?>
                    <a href="<?= url('dashboard') ?>" class="btn btn-outline-secondary btn-sm">
                        <?= lucide_icon('layout-dashboard', '', 16) ?>
                        <span>Dashboard SIMRS</span>
                    </a>
                <?php else: ?>
                    <a href="<?= url('auth/login') ?>" class="btn btn-outline-secondary btn-sm">
                        <?= lucide_icon('lock', '', 16) ?>
                        <span>Login Staf</span>
                    </a>
                <?php endif; ?>
                <a href="<?= url('daftar-online') ?>" class="btn btn-primary btn-sm">
                    <span>Daftar Online</span>
                    <?= lucide_icon('arrow-right', '', 16) ?>
                </a>
            </div>

            <button
                type="button"
                id="pubMobileToggle"
                class="icon-btn pub-mobile-btn"
                aria-label="Buka menu navigasi"
                aria-expanded="false"
                aria-controls="pubMobileDrawer"
            >
                <?= lucide_icon('menu', '', 20) ?>
            </button>
        </div>
    </header>

    <div id="pubMobileDrawer" class="pub-mobile-drawer" aria-label="Menu seluler">
        <nav>
            <a href="<?= url('') ?>">Beranda</a>
            <a href="<?= url('layanan') ?>">Layanan Medis</a>
            <a href="<?= url('jadwal-dokter') ?>">Jadwal Dokter</a>
            <a href="<?= url('cek-antrean') ?>">Cek Antrean</a>
            <a href="<?= url('daftar-online') ?>" class="text-primary fw-semibold">Daftar Online Sekarang</a>
            <?php if (Auth::check()): ?>
                <a href="<?= url('dashboard') ?>">Buka Dashboard SIMRS</a>
            <?php else: ?>
                <a href="<?= url('auth/login') ?>">Login Staf SIMRS</a>
            <?php endif; ?>
        </nav>
    </div>

    <main id="main-content">
        <?php if (!empty($flash) && !empty($flash['message'])): ?>
            <?php $alertType = ($flash['type'] ?? 'info') === 'error' ? 'danger' : ($flash['type'] ?? 'info'); ?>
            <div class="pub-container mt-3">
                <div class="alert alert-<?= e($alertType) ?> alert-permanent" role="alert">
                    <div><?= e($flash['message']) ?></div>
                    <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup pesan">&times;</button>
                </div>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="pub-footer">
        <div class="pub-container">
            <div class="pub-footer-grid">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="brand-mark"><?= lucide_icon('heart-pulse', '', 18) ?></span>
                        <strong class="text-dark"><?= e($hospitalName) ?></strong>
                    </div>
                    <p class="mb-2"><?= e($hospital['description'] ?? 'Pelayanan kesehatan terpadu berbasis Sistem Informasi Manajemen Rumah Sakit.') ?></p>
                    <p class="small mb-1">
                        <?= e($hospital['address'] ?? '') ?>,
                        <?= e($hospital['city'] ?? '') ?>
                        <?= e($hospital['province'] ?? '') ?>
                        <?= e($hospital['postal_code'] ?? '') ?>
                    </p>
                    <p class="small mb-1">Telepon: <?= e($hospitalPhone) ?> | Email: <?= e($hospitalEmail) ?></p>
                    <p class="small mb-0">Izin Operasional: <span class="font-monospace"><?= e($hospitalLicense) ?></span></p>
                </div>

                <div>
                    <div class="pub-footer-title">Layanan Pasien</div>
                    <ul class="pub-footer-links">
                        <li><a href="<?= url('layanan') ?>">Poliklinik &amp; Penunjang</a></li>
                        <li><a href="<?= url('jadwal-dokter') ?>">Jadwal Praktik Dokter</a></li>
                        <li><a href="<?= url('daftar-online') ?>">Pendaftaran Rawat Jalan</a></li>
                        <li><a href="<?= url('cek-antrean') ?>">Pantau Antrean &amp; Booking</a></li>
                    </ul>
                </div>

                <div>
                    <div class="pub-footer-title">Sistem &amp; Tata Kelola</div>
                    <ul class="pub-footer-links">
                        <li><a href="<?= url('auth/login') ?>">Portal Staf SIMRS</a></li>
                        <li><a href="<?= url('privasi') ?>">Kebijakan Privasi (UU PDP)</a></li>
                        <li><a href="<?= url('syarat') ?>">Syarat &amp; Ketentuan</a></li>
                    </ul>
                </div>

                <div>
                    <div class="pub-footer-title">Jam Pelayanan</div>
                    <p class="mb-2"><?= e($hospitalHours) ?></p>
                    <p class="small text-muted mb-0">
                        Data jadwal dokter, kuota antrean, dan ketersediaan tempat tidur ditampilkan langsung dari sistem rumah sakit.
                    </p>
                </div>
            </div>

            <div class="pub-footer-bottom">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <span>&copy; <?= date('Y') ?> <?= e($hospitalName) ?>. Terintegrasi SIMRS.</span>
                    <span>Pelindungan Data Pribadi mengacu pada UU No. 27 Tahun 2022.</span>
                </div>
                <div>
                    Kredit foto (Wikimedia Commons):
                    <a href="https://commons.wikimedia.org/wiki/File:Doctor_sitting_at_a_table_during_a_consultation_in_a_clinic_office.jpg" target="_blank" rel="noopener">Shixart1985 (CC BY 2.0)</a>,
                    <a href="https://commons.wikimedia.org/wiki/File:Doctor_stands_in_clinic_holding_tablet_and_discussing_with_patient.jpg" target="_blank" rel="noopener">Shixart1985 (CC BY 2.0)</a>,
                    <a href="https://commons.wikimedia.org/wiki/File:Hospital_room_ubt.jpeg" target="_blank" rel="noopener">Tomasz Sienicki (Domain Publik)</a>,
                    <a href="https://commons.wikimedia.org/wiki/File:Southland_Hospital_Lobby.jpg" target="_blank" rel="noopener">Nixleovel (CC BY-SA 4.0)</a>.
                </div>
            </div>
        </div>
    </footer>

    <script src="<?= asset('js/app.js') ?>"></script>
    <script src="<?= asset('js/mobile-menu.js') ?>"></script>
</body>
</html>
