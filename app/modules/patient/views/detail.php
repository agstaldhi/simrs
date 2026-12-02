<div class="patients-container mt-3">
    <div class="page-header mb-4" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 class="font-xl font-bold">Detail Data Pasien</h1>
            <p class="text-muted font-md">
                No. RM: <strong class="font-monospace"><?= e($patient['medical_record_number'] ?? '-') ?></strong>
                &bull; Terdaftar: <?= e(formatDatetime($patient['registration_date'] ?? null)) ?>
            </p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="<?= url('patient') ?>" class="btn btn-secondary" style="text-decoration: none;">
                &larr; Kembali
            </a>
            <?php if (Auth::can('patients.edit')): ?>
                <a href="<?= url('patient/edit/' . (int) $patient['id']) ?>" class="btn btn-warning" style="text-decoration: none;">
                    Edit Pasien
                </a>
            <?php endif; ?>
            <?php if (Auth::can('appointments.create')): ?>
                <a href="<?= url('appointment/create?patient_id=' . (int) $patient['id']) ?>" class="btn btn-primary" style="text-decoration: none;">
                    + Buat Kunjungan / Antrean
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px;" class="mb-4">
        <div class="card shadow-sm">
            <div class="card-header" style="background: #f8f9fa; padding: 14px 20px; border-bottom: 1px solid #dee2e6;">
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700;">Identitas &amp; Demografi</h3>
            </div>
            <div class="card-body" style="padding: 20px;">
                <table class="table mb-0" style="width: 100%;">
                    <tr>
                        <th style="width: 40%; color: #64748b;">Nama Lengkap</th>
                        <td><strong><?= e(trim((string) ($patient['title'] ?? '') . ' ' . (string) ($patient['full_name'] ?? ''))) ?></strong></td>
                    </tr>
                    <tr>
                        <th style="color: #64748b;">NIK</th>
                        <td class="font-monospace"><?= e($patient['nik'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <th style="color: #64748b;">Tempat / Tgl Lahir</th>
                        <td>
                            <?= e($patient['birth_place'] ?: '-') ?>,
                            <?= e(formatDate($patient['birth_date'] ?? null)) ?>
                            (<?= (int) ($age ?? 0) ?> Thn)
                        </td>
                    </tr>
                    <tr>
                        <th style="color: #64748b;">Jenis Kelamin</th>
                        <td><?= ($patient['gender'] ?? '') === 'male' ? 'Laki-laki' : 'Perempuan' ?></td>
                    </tr>
                    <tr>
                        <th style="color: #64748b;">Golongan Darah</th>
                        <td><?= e(($patient['blood_type'] ?? 'unknown') === 'unknown' ? 'Tidak Diketahui' : $patient['blood_type']) ?></td>
                    </tr>
                    <tr>
                        <th style="color: #64748b;">Agama / Pendidikan</th>
                        <td><?= e(ucfirst((string) ($patient['religion'] ?? '-'))) ?> / <?= e(strtoupper(str_replace('_', ' ', (string) ($patient['education'] ?? '-')))) ?></td>
                    </tr>
                    <tr>
                        <th style="color: #64748b;">Status / Pekerjaan</th>
                        <td><?= e(ucwords(str_replace('_', ' ', (string) ($patient['marital_status'] ?? '-')))) ?> / <?= e($patient['occupation'] ?: '-') ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header" style="background: #f8f9fa; padding: 14px 20px; border-bottom: 1px solid #dee2e6;">
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700;">Kontak, Alamat &amp; Jaminan</h3>
            </div>
            <div class="card-body" style="padding: 20px;">
                <table class="table mb-0" style="width: 100%;">
                    <tr>
                        <th style="width: 40%; color: #64748b;">No. HP / Telepon</th>
                        <td><?= e($patient['mobile'] ?: '-') ?> / <?= e($patient['phone'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <th style="color: #64748b;">Email</th>
                        <td><?= e($patient['email'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <th style="color: #64748b;">Alamat</th>
                        <td>
                            <?= e($patient['address'] ?: '-') ?>
                            <?php if (!empty($patient['rt']) || !empty($patient['rw'])): ?>
                                RT <?= e($patient['rt'] ?: '-') ?>/RW <?= e($patient['rw'] ?: '-') ?>
                            <?php endif; ?>
                            <?php if (!empty($patient['kelurahan']) || !empty($patient['kecamatan'])): ?>
                                <br><small class="text-muted"><?= e($patient['kelurahan'] ?: '') ?> <?= e($patient['kecamatan'] ?: '') ?> <?= e($patient['city'] ?: '') ?> <?= e($patient['province'] ?: '') ?> <?= e($patient['postal_code'] ?: '') ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th style="color: #64748b;">Jaminan</th>
                        <td>
                            <?php
                            $insMap = ['bpjs' => 'BPJS Kesehatan', 'asuransi_swasta' => 'Asuransi Swasta', 'umum' => 'Umum (Mandiri)'];
                            echo e($insMap[$patient['insurance_type'] ?? 'umum'] ?? (string) ($patient['insurance_type'] ?? 'Umum'));
                            ?>
                            <?php if (!empty($patient['insurance_number'])): ?>
                                <br><span class="font-monospace text-muted"><?= e($patient['insurance_number']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th style="color: #64748b;">Kontak Darurat</th>
                        <td>
                            <?= e($patient['emergency_contact_name'] ?: '-') ?>
                            <?php if (!empty($patient['emergency_contact_relation'])): ?>
                                (<?= e($patient['emergency_contact_relation']) ?>)
                            <?php endif; ?>
                            <?php if (!empty($patient['emergency_contact_phone'])): ?>
                                <br><small class="text-muted"><?= e($patient['emergency_contact_phone']) ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th style="color: #64748b;">ID SatuSehat</th>
                        <td class="font-monospace"><?= e($patient['satusehat_id'] ?: 'Belum terhubung') ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header" style="background: #f8f9fa; padding: 14px 20px; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700;">Riwayat Alergi Aktif</h3>
            <a href="<?= url('consent?patient_id=' . (int) $patient['id']) ?>" class="btn btn-sm btn-secondary" style="text-decoration: none;">Dokumen Consent Pasien</a>
        </div>
        <div class="card-body" style="padding: 20px;">
            <?php if (empty($allergies)): ?>
                <p class="text-muted mb-3">Tidak ada alergi aktif yang tercatat.</p>
            <?php else: ?>
                <div style="display: flex; flex-wrap: wrap; gap: 10px;" class="mb-3">
                    <?php foreach ($allergies as $allergy): ?>
                        <div class="badge" style="background: #fee2e2; color: #991b1b; padding: 8px 12px; border-radius: 6px; display: inline-flex; align-items: center; gap: 8px;">
                            <span>
                                <strong><?= e($allergy['allergen'] ?? '-') ?></strong>
                                (<?= e($allergy['allergy_type'] ?? '-') ?> &bull; <?= e($allergy['severity'] ?? '-') ?>)
                                <?php if (!empty($allergy['reaction'])): ?>
                                    - <?= e($allergy['reaction']) ?>
                                <?php endif; ?>
                            </span>
                            <?php if (Auth::can('patients.edit') || Auth::can('medical_records.create')): ?>
                                <form action="<?= url('patient/allergy/deactivate/' . (int) $allergy['id']) ?>" method="POST" style="display: inline; margin: 0;">
                                    <?= CSRF::getField() ?>
                                    <input type="hidden" name="patient_id" value="<?= (int) $patient['id'] ?>">
                                    <button type="submit" title="Nonaktifkan alergi" style="background: transparent; border: 0; color: #991b1b; cursor: pointer; font-weight: bold;">&times;</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (Auth::can('patients.edit') || Auth::can('medical_records.create')): ?>
                <form action="<?= url('patient/allergy/store/' . (int) $patient['id']) ?>" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; align-items: end; padding-top: 12px; border-top: 1px solid #e2e8f0;">
                    <?= CSRF::getField() ?>
                    <div>
                        <label for="allergen" class="form-label font-sm">Zat / Obat Alergen</label>
                        <input type="text" id="allergen" name="allergen" class="form-control" required placeholder="Mis. Amoxicillin / Kacang">
                    </div>
                    <div>
                        <label for="allergy_type" class="form-label font-sm">Kategori</label>
                        <select id="allergy_type" name="allergy_type" class="form-control">
                            <option value="drug">Obat (Drug)</option>
                            <option value="food">Makanan</option>
                            <option value="environmental">Lingkungan</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label for="severity" class="form-label font-sm">Keparahan</label>
                        <select id="severity" name="severity" class="form-control">
                            <option value="mild">Ringan</option>
                            <option value="moderate">Sedang</option>
                            <option value="severe">Berat / Anafilaksis</option>
                        </select>
                    </div>
                    <div>
                        <label for="reaction" class="form-label font-sm">Reaksi</label>
                        <input type="text" id="reaction" name="reaction" class="form-control" placeholder="Ruam, sesak, gatal...">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-danger btn-block font-bold">+ Tambah Alergi</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header" style="background: #f8f9fa; padding: 14px 20px; border-bottom: 1px solid #dee2e6;">
            <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700;">10 Kunjungan Terakhir</h3>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>No. Kunjungan</th>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Poliklinik</th>
                            <th>Dokter</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($visits)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted" style="padding: 24px;">Belum ada riwayat kunjungan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($visits as $visit): ?>
                                <tr>
                                    <td class="font-monospace"><?= e($visit['visit_number'] ?? '-') ?></td>
                                    <td><?= e(formatDatetime($visit['visit_date'] ?? null)) ?></td>
                                    <td><?= e(ucfirst((string) ($visit['visit_type'] ?? '-'))) ?></td>
                                    <td><?= e($visit['polyclinic_name'] ?: '-') ?></td>
                                    <td><?= e($visit['doctor_name'] ?: '-') ?></td>
                                    <td><?= e(ucfirst(str_replace('_', ' ', (string) ($visit['visit_status'] ?? '-')))) ?></td>
                                    <td>
                                        <?php if (Auth::can('medical_records.create')): ?>
                                            <a href="<?= url('medical-record/create?visit_id=' . (int) $visit['id']) ?>" class="btn btn-sm btn-primary" style="text-decoration: none;">RME</a>
                                        <?php endif; ?>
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
