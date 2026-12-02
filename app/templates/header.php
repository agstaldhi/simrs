<?php
$user = Auth::user();
$satusehatConfigured = !empty($_ENV['SATUSEHAT_CLIENT_ID'] ?? getenv('SATUSEHAT_CLIENT_ID'));
$bpjsConfigured = !empty($_ENV['BPJS_CONS_ID'] ?? getenv('BPJS_CONS_ID'));
$userInitials = strtoupper(substr((string) ($user['full_name'] ?? 'U'), 0, 2));
$primaryRole = !empty($user['roles']) ? strtoupper((string) ($user['roles'][0]['name'] ?? $user['roles'][0] ?? 'Staf')) : 'Staf';
?>
<header class="top-header" role="banner">
    <div class="header-left">
        <button type="button" class="icon-btn mobile-menu-toggle" id="mobileMenuToggle" aria-label="Buka menu navigasi" aria-expanded="false">
            <?= lucide_icon('menu', '', 20) ?>
        </button>
        <button type="button" class="icon-btn d-none d-lg-inline-flex" id="desktopSidebarToggle" aria-label="Ciutkan sidebar" aria-expanded="true">
            <?= lucide_icon('menu', '', 18) ?>
        </button>

        <?php if ($user && Auth::can('patients.view')): ?>
            <form action="<?= url('patient') ?>" method="GET" class="header-search" id="headerPatientSearch" role="search">
                <span class="header-search-icon"><?= lucide_icon('search', '', 16) ?></span>
                <input
                    type="search"
                    name="search"
                    class="form-control"
                    placeholder="Cari pasien (No. RM / Nama) [/]"
                    aria-label="Cari pasien berdasarkan No. RM atau nama"
                >
            </form>
        <?php endif; ?>
    </div>

    <div class="header-right">
        <div class="status-pill-group" aria-label="Status integrasi nasional">
            <a href="<?= url('integrasi') ?>" class="status-pill" title="Status koneksi SATUSEHAT">
                <span class="status-dot <?= $satusehatConfigured ? '' : 'warning' ?>"></span>
                <span>SATUSEHAT: <?= $satusehatConfigured ? 'Terkonfigurasi' : 'Sandbox/Belum Isi' ?></span>
            </a>
            <a href="<?= url('integrasi') ?>" class="status-pill" title="Status koneksi BPJS VClaim">
                <span class="status-dot <?= $bpjsConfigured ? '' : 'warning' ?>"></span>
                <span>BPJS: <?= $bpjsConfigured ? 'Terkonfigurasi' : 'Sandbox/Belum Isi' ?></span>
            </a>
        </div>

        <?php if ($user): ?>
            <div class="user-menu">
                <button type="button" class="user-menu-btn" id="userMenuBtn" aria-haspopup="true" aria-expanded="false">
                    <span class="user-avatar"><?= e($userInitials) ?></span>
                    <span class="user-meta">
                        <span class="user-name"><?= e($user['full_name'] ?? 'Pengguna') ?></span>
                        <span class="user-role"><?= e($primaryRole) ?></span>
                    </span>
                    <?= lucide_icon('chevron-down', 'text-muted', 15) ?>
                </button>

                <div class="user-dropdown" id="userDropdown" role="menu">
                    <div class="px-3 py-2">
                        <div class="fw-semibold small text-dark"><?= e($user['full_name'] ?? '') ?></div>
                        <div class="small text-muted"><?= e($user['email'] ?? '') ?></div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="<?= url('profile') ?>" class="dropdown-item" role="menuitem">
                        <?= lucide_icon('user', '', 16) ?>
                        <span>Profil Saya</span>
                    </a>
                    <a href="<?= url('auth/change-password') ?>" class="dropdown-item" role="menuitem">
                        <?= lucide_icon('lock', '', 16) ?>
                        <span>Ubah Password</span>
                    </a>
                    <a href="<?= url('integrasi') ?>" class="dropdown-item" role="menuitem">
                        <?= lucide_icon('link-2', '', 16) ?>
                        <span>Integrasi SATUSEHAT/BPJS</span>
                    </a>
                    <?php if (Auth::hasRole('admin')): ?>
                        <a href="<?= url('settings/general') ?>" class="dropdown-item" role="menuitem">
                            <?= lucide_icon('settings', '', 16) ?>
                            <span>Pengaturan Sistem</span>
                        </a>
                    <?php endif; ?>
                    <div class="dropdown-divider"></div>
                    <form action="<?= url('auth/logout') ?>" method="POST">
                        <?= CSRF::getField() ?>
                        <button type="submit" class="dropdown-item text-danger" role="menuitem">
                            <?= lucide_icon('log-out', '', 16) ?>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</header>
