<div class="emergency-container mt-3">
    <div class="page-header mb-4" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 class="font-xl font-bold">Instalasi Gawat Darurat (IGD) &amp; Triase</h1>
            <p class="text-muted font-md">Pemantauan pasien gawat darurat berdasarkan prioritas triase klinis (ATS/ESI).</p>
        </div>
        <a href="<?= url('emergency/triage') ?>" class="btn btn-danger" style="text-decoration: none; font-weight: bold;">
            + Registrasi Triase IGD Baru
        </a>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px;" class="mb-4">
        <div class="card shadow-sm" style="border-left: 5px solid #dc2626;">
            <div class="card-body">
                <div class="text-muted font-sm">Merah (Resusitasi)</div>
                <div class="font-xl font-bold text-danger"><?= (int) ($counts['red'] ?? 0) ?></div>
            </div>
        </div>
        <div class="card shadow-sm" style="border-left: 5px solid #d97706;">
            <div class="card-body">
                <div class="text-muted font-sm">Kuning (Urgent)</div>
                <div class="font-xl font-bold" style="color: #b45309;"><?= (int) ($counts['yellow'] ?? 0) ?></div>
            </div>
        </div>
        <div class="card shadow-sm" style="border-left: 5px solid #16a34a;">
            <div class="card-body">
                <div class="text-muted font-sm">Hijau (Non-Urgent)</div>
                <div class="font-xl font-bold text-success"><?= (int) ($counts['green'] ?? 0) ?></div>
            </div>
        </div>
        <div class="card shadow-sm" style="border-left: 5px solid #1e293b;">
            <div class="card-body">
                <div class="text-muted font-sm">Hitam (DOA)</div>
                <div class="font-xl font-bold"><?= (int) ($counts['black'] ?? 0) ?></div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Triase / Waktu</th>
                            <th>Prioritas</th>
                            <th>Pasien</th>
                            <th>Keluhan &amp; Vital</th>
                            <th>GCS</th>
                            <th>Disposisi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($triages)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted" style="padding: 28px;">Belum ada pasien IGD tercatat.</td>
                            </tr>
                        <?php else: ?>
                            <?php
                            $levelStyles = [
                                'red' => ['label' => 'MERAH', 'bg' => '#fee2e2', 'color' => '#991b1b'],
                                'yellow' => ['label' => 'KUNING', 'bg' => '#fef3c7', 'color' => '#92400e'],
                                'green' => ['label' => 'HIJAU', 'bg' => '#dcfce7', 'color' => '#166534'],
                                'black' => ['label' => 'HITAM', 'bg' => '#e2e8f0', 'color' => '#0f172a'],
                            ];
                            $dispLabels = [
                                'in_igd' => 'Di IGD',
                                'admitted_inpatient' => 'Rawat Inap',
                                'discharged' => 'Pulang',
                                'referred' => 'Dirujuk',
                                'deceased' => 'Meninggal',
                            ];
                            ?>
                            <?php foreach ($triages as $t): ?>
                                <?php $lvl = $levelStyles[$t['triage_level']] ?? $levelStyles['yellow']; ?>
                                <tr>
                                    <td>
                                        <strong class="font-monospace"><?= e($t['triage_number']) ?></strong>
                                        <div class="text-muted font-xs"><?= e(formatDatetime($t['triaged_at'] ?? null)) ?></div>
                                        <div class="text-muted font-xs">Reg: <?= e($t['visit_number']) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: <?= $lvl['bg'] ?>; color: <?= $lvl['color'] ?>; font-weight: 700;">
                                            <?= e($lvl['label']) ?>
                                        </span>
                                        <?php if (!empty($t['is_unknown_patient'])): ?>
                                            <div class="badge" style="background: #ede9fe; color: #5b21b6; margin-top: 4px;">Mr./Mrs. X</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= e($t['patient_name']) ?></strong>
                                        <div class="text-muted font-xs">RM: <?= e($t['medical_record_number']) ?></div>
                                        <?php if (!empty($t['doctor_name'])): ?>
                                            <div class="text-muted font-xs">Dr. <?= e($t['doctor_name']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><?= e($t['chief_complaint']) ?></div>
                                        <small class="text-muted">
                                            TD: <?= e($t['systolic'] ?: '-') ?>/<?= e($t['diastolic'] ?: '-') ?> |
                                            N: <?= e($t['heart_rate'] ?: '-') ?> |
                                            SpO2: <?= e($t['oxygen_saturation'] ?: '-') ?>% |
                                            T: <?= e($t['temperature'] ?: '-') ?>&deg;C
                                        </small>
                                    </td>
                                    <td class="font-monospace font-bold">
                                        <?= (int) ($t['gcs_total'] ?? 15) ?>
                                        <div class="text-muted font-xs">E<?= (int) $t['gcs_eye'] ?>V<?= (int) $t['gcs_verbal'] ?>M<?= (int) $t['gcs_motor'] ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-info"><?= e($dispLabels[$t['disposition']] ?? $t['disposition']) ?></span>
                                    </td>
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 6px;">
                                            <a href="<?= url('medical-record/create?visit_id=' . (int) $t['visit_id']) ?>" class="btn btn-sm btn-primary" style="text-decoration: none;">
                                                Isi SOAP RME
                                            </a>
                                            <?php if ($t['disposition'] === 'in_igd'): ?>
                                                <form action="<?= url('emergency/disposition/' . (int) $t['id']) ?>" method="POST" style="display: flex; gap: 4px;">
                                                    <?= CSRF::getField() ?>
                                                    <select name="disposition" class="form-control" style="padding: 4px; font-size: 12px;">
                                                        <option value="admitted_inpatient">Masuk Rawat Inap</option>
                                                        <option value="discharged">Pulang</option>
                                                        <option value="referred">Dirujuk</option>
                                                        <option value="deceased">Meninggal</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-secondary">Simpan</button>
                                                </form>
                                            <?php endif; ?>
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
