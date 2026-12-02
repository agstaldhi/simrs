<?php
$days = [
    'monday' => 'Senin',
    'tuesday' => 'Selasa',
    'wednesday' => 'Rabu',
    'thursday' => 'Kamis',
    'friday' => 'Jumat',
    'saturday' => 'Sabtu',
    'sunday' => 'Minggu',
];
$selectedPoly = $filters['polyclinic_id'] ?? null;
$selectedDay = $filters['day'] ?? '';
$searchTerm = $filters['search'] ?? '';
?>

<section class="pub-page-hero">
    <div class="pub-container">
        <div class="pub-eyebrow">Direktori Tim Medis</div>
        <h1 class="pub-section-title">Jadwal Praktik Dokter</h1>
        <p class="pub-section-desc">
            Cari dokter berdasarkan poliklinik, hari praktik, atau nama, lalu lanjutkan ke pendaftaran kunjungan daring.
        </p>
    </div>
</section>

<section class="pub-section">
    <div class="pub-container">
        <form method="GET" action="<?= url('jadwal-dokter') ?>" class="card mb-4">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4 mb-2">
                        <label for="filterSearch" class="form-label">Cari Nama Dokter / Spesialisasi</label>
                        <input
                            type="text"
                            id="filterSearch"
                            name="search"
                            class="form-control"
                            placeholder="Contoh: Penyakit Dalam"
                            value="<?= e((string) $searchTerm) ?>"
                        >
                    </div>
                    <div class="col-md-3 mb-2">
                        <label for="filterPolyclinic" class="form-label">Poliklinik</label>
                        <select id="filterPolyclinic" name="polyclinic_id" class="form-select">
                            <option value="">Semua Poliklinik</option>
                            <?php foreach ($polyclinics as $poly): ?>
                                <option value="<?= (int) $poly['id'] ?>" <?= (int) $selectedPoly === (int) $poly['id'] ? 'selected' : '' ?>>
                                    <?= e($poly['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label for="filterDay" class="form-label">Hari Praktik</label>
                        <select id="filterDay" name="day" class="form-select">
                            <option value="">Semua Hari</option>
                            <?php foreach ($days as $dayVal => $dayLabel): ?>
                                <option value="<?= e($dayVal) ?>" <?= strtolower((string) $selectedDay) === $dayVal ? 'selected' : '' ?>>
                                    <?= e($dayLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </div>
            </div>
        </form>

        <?php if (empty($doctors)): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><?= lucide_icon('search', '', 22) ?></div>
                <h2 class="h5">Jadwal dokter tidak ditemukan</h2>
                <p class="mb-3">Coba ubah kata kunci pencarian atau pilih semua hari praktik.</p>
                <a href="<?= url('jadwal-dokter') ?>" class="btn btn-secondary">Reset Filter</a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($doctors as $doc): ?>
                    <div class="col-lg-6 mb-3">
                        <article class="card h-100 mb-0">
                            <div class="card-body d-flex flex-column justify-content-between gap-3">
                                <div>
                                    <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <div class="pub-doctor-avatar" aria-hidden="true">
                                                <?= e(strtoupper(substr(preg_replace('/^(dr\.?\s+)/i', '', (string) $doc['full_name']), 0, 2))) ?>
                                            </div>
                                            <div>
                                                <h2 class="h5 mb-1"><?= e($doc['full_name']) ?></h2>
                                                <div class="small text-primary fw-semibold"><?= e($doc['specialization'] ?: 'Dokter Umum') ?></div>
                                                <?php if (!empty($doc['sip_number'])): ?>
                                                    <div class="small text-muted">SIP: <span class="font-monospace"><?= e($doc['sip_number']) ?></span></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="small text-muted">Tarif Konsultasi</div>
                                            <div class="fw-bold text-dark tabular-nums"><?= e(formatRupiah((float) ($doc['consultation_fee'] ?? 0))) ?></div>
                                        </div>
                                    </div>

                                    <?php if (empty($doc['schedules'])): ?>
                                        <p class="small text-muted mb-0">Jadwal reguler sedang disesuaikan oleh poli terkait.</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Hari</th>
                                                        <th>Poliklinik</th>
                                                        <th>Jam</th>
                                                        <th class="text-end">Kuota</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($doc['schedules'] as $sch): ?>
                                                        <tr>
                                                            <td class="fw-semibold"><?= e(dayNameId($sch['day_of_week'])) ?></td>
                                                            <td><?= e($sch['polyclinic_name']) ?></td>
                                                            <td class="font-monospace"><?= e(substr((string) $sch['start_time'], 0, 5)) ?> - <?= e(substr((string) $sch['end_time'], 0, 5)) ?></td>
                                                            <td class="text-end tabular-nums"><?= (int) ($sch['quota'] ?? 0) ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex justify-content-end pt-2 border-top">
                                    <?php
                                    $firstPolyId = !empty($doc['schedules']) ? (int) $doc['schedules'][0]['polyclinic_id'] : '';
                                    $bookUrl = 'daftar-online?doctor_id=' . (int) $doc['id'] . ($firstPolyId ? '&polyclinic_id=' . $firstPolyId : '');
                                    ?>
                                    <a href="<?= url($bookUrl) ?>" class="btn btn-primary btn-sm">
                                        <span>Buat Janji Temu</span>
                                        <?= lucide_icon('arrow-right', '', 15) ?>
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
