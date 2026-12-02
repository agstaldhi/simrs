<?php
$user = $data['user'] ?? [];
$roles = $_SESSION['roles'] ?? [];
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Profil Saya</h1>
        <p class="page-subtitle">Informasi akun pengguna pada Sistem Informasi Manajemen Rumah Sakit.</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('auth/change-password') ?>" class="btn btn-secondary">
            <?= lucide_icon('lock', '', 16) ?>
            <span>Ubah Password</span>
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="user-avatar mx-auto mb-3" style="width: 84px; height: 84px; font-size: 1.75rem;">
                    <?= e(strtoupper(substr((string) ($user['full_name'] ?? 'U'), 0, 2))) ?>
                </div>
                <h2 class="h5 mb-1"><?= e($user['full_name'] ?? '') ?></h2>
                <p class="small text-muted font-monospace mb-3">@<?= e($user['username'] ?? '') ?></p>

                <div class="d-flex flex-wrap justify-content-center gap-1 mb-3">
                    <?php foreach ($roles as $role): ?>
                        <span class="badge badge-success"><?= e(ucfirst((string) $role)) ?></span>
                    <?php endforeach; ?>
                </div>

                <hr class="my-3" style="border: 0; border-top: 1px solid var(--color-surface-border);">

                <div class="text-start small text-muted">
                    <div class="mb-2"><strong>Terdaftar:</strong> <?= e(formatDate($user['created_at'] ?? '')) ?></div>
                    <div class="mb-2"><strong>Login Terakhir:</strong> <?= e(formatDatetime($user['last_login_at'] ?? '')) ?></div>
                    <div><strong>IP Login Terakhir:</strong> <span class="font-monospace"><?= e($user['last_login_ip'] ?? '-') ?></span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Ubah Informasi Profil</h2>
            </div>
            <div class="card-body">
                <form action="<?= url('profile/update') ?>" method="POST">
                    <?= CSRF::getField() ?>

                    <div class="form-group">
                        <label for="username" class="form-label">Username (Tidak dapat diubah)</label>
                        <input type="text" id="username" class="form-control font-monospace bg-light" value="<?= e($user['username'] ?? '') ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label for="full_name" class="form-label">Nama Lengkap</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($user['full_name'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Alamat Email</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?= e($user['email'] ?? '') ?>" required>
                    </div>

                    <div class="form-group mb-4">
                        <label for="phone" class="form-label">Nomor Telepon</label>
                        <input type="text" id="phone" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" required>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
                        <a href="<?= url('dashboard') ?>" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
