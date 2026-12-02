<div class="page-header">
    <div>
        <h1 class="page-title">Integrasi Nasional: SATUSEHAT &amp; BPJS Kesehatan</h1>
        <p class="page-subtitle">Status konektivitas API Kemenkes FHIR, VClaim/Antrean Online BPJS, dan ringkasan sinkronisasi.</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('settings/general') ?>" class="btn btn-secondary btn-sm">
            <?= lucide_icon('settings', '', 16) ?>
            <span>Pengaturan Sistem</span>
        </a>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Pasien Terdaftar IHS</span>
            <span class="kpi-icon"><?= lucide_icon('link-2', '', 18) ?></span>
        </div>
        <div class="kpi-value"><?= (int) $syncCounts['patients_with_ihs'] ?> / <?= (int) $syncCounts['total_patients'] ?></div>
        <div class="kpi-foot">Pasien memiliki ID SATUSEHAT</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Peserta Penjamin BPJS</span>
            <span class="kpi-icon info"><?= lucide_icon('shield-check', '', 18) ?></span>
        </div>
        <div class="kpi-value"><?= (int) $syncCounts['bpjs_patients'] ?></div>
        <div class="kpi-foot">Pasien aktif penjamin BPJS</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Janji Temu Portal Publik</span>
            <span class="kpi-icon"><?= lucide_icon('calendar-check', '', 18) ?></span>
        </div>
        <div class="kpi-value"><?= (int) $syncCounts['online_appointments'] ?></div>
        <div class="kpi-foot">Pendaftaran online masuk ke SIMRS</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-header">
            <span class="kpi-label">Masa Berlaku Token SATUSEHAT</span>
            <span class="kpi-icon warning"><?= lucide_icon('clock', '', 18) ?></span>
        </div>
        <div class="kpi-value" style="font-size: 1rem;"><?= e($tokenExpiresAt) ?></div>
        <div class="kpi-foot">Cache token pada tabel system_settings</div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="status-dot <?= $satusehat['enabled'] ? '' : 'warning' ?>"></span>
                    <h2 class="card-title">Kemenkes SATUSEHAT (FHIR R4)</h2>
                </div>
                <span class="badge <?= $satusehat['enabled'] ? 'badge-success' : 'badge-warning' ?>">
                    <?= $satusehat['enabled'] ? 'Aktif (API Live)' : 'Mode Simulasi' ?>
                </span>
            </div>
            <div class="card-body">
                <table class="table mb-3">
                    <tbody>
                        <tr>
                            <td class="text-muted">Base Endpoint</td>
                            <td class="font-monospace small"><?= e($satusehat['base_url']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Organization ID</td>
                            <td class="font-monospace"><?= e($satusehat['org_id']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Client ID</td>
                            <td class="font-monospace"><?= e($satusehat['client_id']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Client Secret</td>
                            <td class="font-monospace"><?= e($satusehat['client_secret']) ?></td>
                        </tr>
                    </tbody>
                </table>

                <form action="<?= url('integrasi/test') ?>" method="POST">
                    <?= CSRF::getField() ?>
                    <input type="hidden" name="target" value="satusehat">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <?= lucide_icon('refresh-cw', '', 15) ?>
                        <span>Uji Koneksi SATUSEHAT</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-4">
        <div class="card h-100 mb-0">
            <div class="card-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="status-dot <?= $bpjs['enabled'] ? '' : 'warning' ?>"></span>
                    <h2 class="card-title">BPJS Kesehatan (VClaim &amp; Antrean)</h2>
                </div>
                <span class="badge <?= $bpjs['enabled'] ? 'badge-success' : 'badge-warning' ?>">
                    <?= $bpjs['enabled'] ? 'Aktif (API Live)' : 'Mode Simulasi' ?>
                </span>
            </div>
            <div class="card-body">
                <table class="table mb-3">
                    <tbody>
                        <tr>
                            <td class="text-muted">Base Endpoint</td>
                            <td class="font-monospace small"><?= e($bpjs['base_url']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Consumer ID</td>
                            <td class="font-monospace"><?= e($bpjs['cons_id']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Secret Key</td>
                            <td class="font-monospace"><?= e($bpjs['secret_key']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">User Key VClaim</td>
                            <td class="font-monospace"><?= e($bpjs['user_key_vclaim']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">User Key Antrean</td>
                            <td class="font-monospace"><?= e($bpjs['user_key_antrean']) ?></td>
                        </tr>
                    </tbody>
                </table>

                <form action="<?= url('integrasi/test') ?>" method="POST">
                    <?= CSRF::getField() ?>
                    <input type="hidden" name="target" value="bpjs">
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        <?= lucide_icon('refresh-cw', '', 15) ?>
                        <span>Uji Koneksi BPJS (Dry-Run)</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Log Pertukaran Data Integrasi Terbaru (Disamarkan)</h2>
        <span class="small text-muted">Data sensitif disamarkan sesuai kebijakan UU PDP</span>
    </div>
    <div class="card-body">
        <?php if (empty($logs)): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><?= lucide_icon('link-2', '', 22) ?></div>
                <p class="mb-2">Belum ada catatan aktivitas integrasi SATUSEHAT atau BPJS.</p>
                <p class="small text-muted mb-0">Jalankan tombol uji koneksi di atas untuk memverifikasi alur integrasi dan mencatat log diagnostik.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Sumber</th>
                            <th>Catatan Log (Terfilter)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $entry): ?>
                            <tr>
                                <td><span class="badge badge-info"><?= e($entry['source']) ?></span></td>
                                <td class="font-monospace small"><?= e($entry['line']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
