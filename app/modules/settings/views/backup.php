<?php
/**
 * Database Backup & Restore View
 * Provides a manual database dump interface and lists existing backup SQL files.
 */
?>

<div class="backup-container mt-3">
    <div class="page-header mb-4">
        <h1 class="font-xl font-bold">Pencadangan &amp; Pemulihan Database (Backup &amp; Restore)</h1>
        <p class="text-muted font-md">Cadangkan seluruh tabel database SIMRS secara manual ke dalam folder lokal yang aman atau kelola berkas cadangan yang ada.</p>
    </div>

    <div class="card shadow-sm mb-4" style="border-left: 5px solid #2b8a3e;">
        <div class="card-body p-4" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
            <div style="max-width: 600px;">
                <h2 class="font-lg font-bold mb-2">Jalankan Pencadangan Database Manual</h2>
                <p class="text-muted font-sm mb-0">
                    Proses ini akan mengumpulkan seluruh struktur tabel dan data transaksi medis dalam format SQL. Berkas SQL yang dihasilkan akan disimpan di folder terproteksi <code>storage/backups/</code>.
                </p>
            </div>
            
            <form action="<?= url('settings/backup/run') ?>" method="POST" class="mb-0">
                <?= CSRF::getField() ?>
                <button type="submit" class="btn btn-primary btn-accessible-lg font-bold font-md" style="padding: 14px 28px; background-color: #2b8a3e; border-color: #2b8a3e; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                    Jalankan Backup Sekarang
                </button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light" style="padding: 16px;">
            <h2 class="font-md font-bold text-primary mb-0">Daftar Berkas Cadangan SQL</h2>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0" style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="background-color: #f1f3f5; border-bottom: 2px solid #dee2e6;">
                            <th style="padding: 16px; font-weight: bold;" class="font-md">Nama Berkas SQL</th>
                            <th style="padding: 16px; font-weight: bold; text-align: right;" class="font-md">Ukuran Berkas</th>
                            <th style="padding: 16px; font-weight: bold;" class="font-md">Tanggal &amp; Waktu Pembuatan</th>
                            <th style="padding: 16px; font-weight: bold; text-align: center;" class="font-md">Aksi Kontrol</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($backups)): ?>
                            <tr>
                                <td colspan="4" style="padding: 24px; text-align: center;" class="text-muted font-md">Belum ada berkas cadangan database yang tersimpan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($backups as $backup): ?>
                                <tr style="border-bottom: 1px solid #dee2e6;">
                                    <td style="padding: 16px;" class="font-md">
                                        <code style="background-color: #f1f3f5; padding: 4px 8px; border-radius: 4px; font-family: monospace; font-size: 14px;">
                                            <?= e($backup['name']) ?>
                                        </code>
                                    </td>
                                    <td style="padding: 16px; text-align: right;" class="font-md font-bold">
                                        <?= e(formatFileSize($backup['size'])) ?>
                                    </td>
                                    <td style="padding: 16px;" class="font-md text-muted">
                                        <?= e(date('d-m-Y H:i:s', $backup['created_at'])) ?> WIB
                                    </td>
                                    <td style="padding: 16px; text-align: center;" class="font-md">
                                        <div style="display: inline-flex; gap: 8px; align-items: center;">
                                            <a href="<?= url('settings/backup?action=download&file=' . urlencode($backup['name'])) ?>" 
                                               class="btn btn-light" 
                                               style="text-decoration: none; padding: 6px 12px; font-size: 14px; border: 1px solid #ced4da; border-radius: 4px; font-weight: bold; color: #495057;"
                                               title="Unduh berkas cadangan ini">
                                                Unduh SQL
                                            </a>

                                            <form action="<?= url('settings/backup/delete') ?>" method="POST" class="mb-0" style="display: inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus berkas backup <?= e($backup['name']) ?> secara permanen dari server?');">
                                                <?= CSRF::getField() ?>
                                                <input type="hidden" name="file" value="<?= e($backup['name']) ?>">
                                                <button type="submit"
                                                        class="btn btn-danger"
                                                        style="padding: 6px 12px; font-size: 14px; background-color: #dc2626; color: #fff; border: none; border-radius: 4px; font-weight: bold; cursor: pointer;"
                                                        title="Hapus berkas dari server">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
