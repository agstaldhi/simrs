<?php
$roomTypeLabels = [
    'emergency' => 'IGD 24 Jam',
    'icu' => 'Ruang Intensif (ICU)',
    'inpatient' => 'Rawat Inap',
];
?>

<section class="pub-page-hero">
    <div class="pub-container">
        <div class="pub-eyebrow">Unit Layanan &amp; Kapasitas</div>
        <h1 class="pub-section-title">Layanan Medis &amp; Ketersediaan Ruang</h1>
        <p class="pub-section-desc">
            Daftar unit pelayanan poliklinik, instalasi gawat darurat, laboratorium, farmasi, serta status ketersediaan tempat tidur langsung dari SIMRS.
        </p>
    </div>
</section>

<section class="pub-section">
    <div class="pub-container">
        <h2 class="h4 mb-3">Poliklinik Rawat Jalan</h2>
        <div class="pub-poly-grid mb-5">
            <?php foreach ($polyclinics as $poly): ?>
                <div class="pub-poly-card">
                    <span class="pub-poly-code"><?= e($poly['code']) ?></span>
                    <h3 class="h6 mb-1"><?= e($poly['name']) ?></h3>
                    <p class="small text-muted mb-2">
                        <?= (int) $poly['doctor_count'] ?> dokter aktif, <?= (int) $poly['today_schedule_count'] ?> jadwal hari ini
                    </p>
                    <div class="d-flex gap-2 mt-auto">
                        <a href="<?= url('jadwal-dokter?polyclinic_id=' . (int) $poly['id']) ?>" class="btn btn-outline-secondary btn-sm">Jadwal</a>
                        <a href="<?= url('daftar-online?polyclinic_id=' . (int) $poly['id']) ?>" class="btn btn-outline-primary btn-sm">Daftar</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <h2 class="h4 mb-3">Penunjang Medis &amp; Layanan 24 Jam</h2>
        <div class="row g-3 mb-5">
            <div class="col-md-4 mb-3">
                <div class="card h-100 mb-0">
                    <div class="card-body">
                        <div class="kpi-icon danger mb-3"><?= lucide_icon('heart-pulse', '', 20) ?></div>
                        <h3 class="h6">Instalasi Gawat Darurat (IGD 24 Jam)</h3>
                        <p class="small text-muted mb-0">
                            Penanganan kasus kegawatdaruratan medik, bedah minor, dan stabilisasi pasien setiap hari 24 jam.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100 mb-0">
                    <div class="card-body">
                        <div class="kpi-icon info mb-3"><?= lucide_icon('microscope', '', 20) ?></div>
                        <h3 class="h6">Laboratorium Klinik</h3>
                        <p class="small text-muted mb-0">
                            Pemeriksaan hematologi, kimia darah, urin, dan mikrobiologi yang terintegrasi dengan rekam medis dokter.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100 mb-0">
                    <div class="card-body">
                        <div class="kpi-icon mb-3"><?= lucide_icon('pill', '', 20) ?></div>
                        <h3 class="h6">Instalasi Farmasi</h3>
                        <p class="small text-muted mb-0">
                            Pelayanan resep elektronik rawat jalan dan rawat inap dengan telaah obat oleh apoteker klinis.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h4 mb-1">Ketersediaan Tempat Tidur Rawat Inap &amp; IGD</h2>
                <p class="small text-muted mb-0">Diperbarui langsung dari tabel kamar aktif rumah sakit.</p>
            </div>
            <a href="<?= url('daftar-online') ?>" class="btn btn-primary btn-sm">Daftar Poliklinik</a>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Kode Ruang</th>
                            <th>Nama Ruang</th>
                            <th>Kategori</th>
                            <th>Lantai / Gedung</th>
                            <th class="text-end">Kapasitas</th>
                            <th class="text-end">Tersedia</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($beds['rooms'])): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada data kamar rawat inap aktif.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($beds['rooms'] as $room):
                                $avail = (int) $room['available_beds'];
                                $cap = (int) $room['capacity'];
                            ?>
                                <tr>
                                    <td class="font-monospace fw-semibold"><?= e($room['code']) ?></td>
                                    <td><?= e($room['name']) ?></td>
                                    <td><?= e($roomTypeLabels[$room['type']] ?? ucfirst((string) $room['type'])) ?></td>
                                    <td>Lantai <?= e((string) ($room['floor'] ?? '-')) ?><?= !empty($room['building']) ? ' / ' . e($room['building']) : '' ?></td>
                                    <td class="text-end tabular-nums"><?= $cap ?></td>
                                    <td class="text-end fw-bold tabular-nums"><?= $avail ?></td>
                                    <td>
                                        <?php if ($avail > 0): ?>
                                            <span class="badge badge-success">Tersedia</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Penuh</span>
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
</section>
