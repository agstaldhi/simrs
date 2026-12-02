<div class="consent-container mt-3">
    <div class="page-header mb-4" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 class="font-xl font-bold">Persetujuan Pasien (General &amp; Informed Consent)</h1>
            <p class="text-muted font-md">Dokumentasi General Consent, Informed Consent Tindakan, dan Penolakan Tindakan (APS) sesuai Permenkes 24/2022.</p>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 20px; align-items: start;">
        <div class="card shadow-sm">
            <div class="card-header" style="background: #f8f9fa; padding: 14px 20px; border-bottom: 1px solid #dee2e6;">
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700;">Catat Dokumen Persetujuan</h3>
            </div>
            <div class="card-body" style="padding: 20px;">
                <form action="<?= url('consent/store') ?>" method="POST">
                    <?= CSRF::getField() ?>
                    <div class="mb-3">
                        <label for="patient_id" class="form-label">Pasien <span style="color: red;">*</span></label>
                        <select id="patient_id" name="patient_id" class="form-control" required>
                            <option value="">-- Pilih Pasien --</option>
                            <?php foreach ($patients as $p): ?>
                                <option value="<?= (int) $p['id'] ?>" <?= (int) ($selectedPatientId ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
                                    <?= e($p['medical_record_number']) ?> - <?= e($p['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="visit_id" class="form-label">Kunjungan Terkait (Opsional)</label>
                        <select id="visit_id" name="visit_id" class="form-control">
                            <option value="">-- Tanpa Kunjungan Spesifik --</option>
                            <?php foreach ($visits as $v): ?>
                                <option value="<?= (int) $v['id'] ?>"><?= e($v['visit_number']) ?> - <?= e($v['patient_name']) ?> (<?= e($v['visit_type']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="consent_type" class="form-label">Jenis Persetujuan <span style="color: red;">*</span></label>
                        <select id="consent_type" name="consent_type" class="form-control" required>
                            <option value="general_consent">General Consent (Admisi/Pendaftaran)</option>
                            <option value="informed_consent">Informed Consent (Tindakan Medis/Operasi)</option>
                            <option value="refusal_aps">Penolakan Tindakan / Pulang Paksa (APS)</option>
                            <option value="privacy_pdp">Persetujuan Pemrosesan Data Medis (UU PDP)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="procedure_name" class="form-label">Nama Tindakan / Layanan</label>
                        <input type="text" id="procedure_name" name="procedure_name" class="form-control" placeholder="Contoh: Pemasangan Infus / Tindakan Bedah">
                    </div>
                    <div class="mb-3">
                        <label for="decision" class="form-label">Keputusan <span style="color: red;">*</span></label>
                        <select id="decision" name="decision" class="form-control" required>
                            <option value="agreed">SETUJU (Agreed)</option>
                            <option value="refused">MENOLAK (Refused / APS)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="signer_name" class="form-label">Nama Penanda Tangan <span style="color: red;">*</span></label>
                        <input type="text" id="signer_name" name="signer_name" class="form-control" required placeholder="Nama pasien atau wali sah">
                    </div>
                    <div class="mb-3">
                        <label for="signer_relation" class="form-label">Hubungan dengan Pasien</label>
                        <input type="text" id="signer_relation" name="signer_relation" class="form-control" value="Pasien Sendiri">
                    </div>
                    <div class="mb-3">
                        <label for="witness_name" class="form-label">Nama Saksi (Perawat/Keluarga)</label>
                        <input type="text" id="witness_name" name="witness_name" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="explanation_summary" class="form-label">Ringkasan Penjelasan Edukasi</label>
                        <textarea id="explanation_summary" name="explanation_summary" class="form-control" rows="2" placeholder="Indikasi, risiko, alternatif tindakan..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block font-bold">Simpan Persetujuan</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header" style="background: #f8f9fa; padding: 14px 20px; border-bottom: 1px solid #dee2e6;">
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700;">Riwayat Dokumen Persetujuan</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>No. / Waktu</th>
                                <th>Pasien</th>
                                <th>Jenis &amp; Tindakan</th>
                                <th>Keputusan</th>
                                <th>Penanda Tangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($consents)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted" style="padding: 24px;">Belum ada dokumen persetujuan tercatat.</td>
                                </tr>
                            <?php else: ?>
                                <?php
                                $typeMap = [
                                    'general_consent' => 'General Consent',
                                    'informed_consent' => 'Informed Consent',
                                    'refusal_aps' => 'Penolakan / APS',
                                    'privacy_pdp' => 'Privasi UU PDP',
                                ];
                                ?>
                                <?php foreach ($consents as $c): ?>
                                    <tr>
                                        <td>
                                            <strong class="font-monospace"><?= e($c['consent_number']) ?></strong>
                                            <div class="text-muted font-xs"><?= e(formatDatetime($c['signed_at'] ?? null)) ?></div>
                                        </td>
                                        <td>
                                            <strong><?= e($c['patient_name']) ?></strong>
                                            <div class="text-muted font-xs">RM: <?= e($c['medical_record_number']) ?></div>
                                        </td>
                                        <td>
                                            <div><?= e($typeMap[$c['consent_type']] ?? $c['consent_type']) ?></div>
                                            <?php if (!empty($c['procedure_name'])): ?>
                                                <small class="text-muted"><?= e($c['procedure_name']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($c['decision'] === 'agreed'): ?>
                                                <span class="badge bg-success">SETUJU</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">MENOLAK</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div><?= e($c['signer_name']) ?></div>
                                            <small class="text-muted"><?= e($c['signer_relation']) ?></small>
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
</div>
