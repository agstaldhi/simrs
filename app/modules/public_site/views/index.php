<?php
$hospitalName = $hospital['name'] ?? 'Rumah Sakit Umum';
$hospitalSlogan = $hospital['slogan'] ?? 'Pelayanan Kesehatan Terpadu untuk Masyarakat';
$hospitalAccreditation = $hospital['accreditation'] ?? 'Paripurna';
$hospitalDirector = $hospital['director_name'] ?? '-';
$bedByType = [];
foreach ($beds['by_type'] ?? [] as $bRow) {
    $bedByType[$bRow['type']] = $bRow;
}
$typeLabels = [
    'inpatient' => ['label' => 'Rawat Inap Reguler', 'desc' => 'Ruang perawatan kelas standar, utama, hingga VIP'],
    'icu' => ['label' => 'Perawatan Intensif (ICU)', 'desc' => 'Pemantauan intensif 24 jam dengan dukungan monitor pasien'],
    'emergency' => ['label' => 'Instalasi Gawat Darurat', 'desc' => 'Penanganan kasus akut dan triase 24 jam setiap hari'],
];
?>

<section class="pub-hero">
    <div class="pub-container pub-hero-grid">
        <div>
            <div class="pub-eyebrow">
                <?= lucide_icon('award', '', 16) ?>
                <span>Akreditasi <?= e($hospitalAccreditation) ?> | <?= e($hospital['city'] ?? 'Indonesia') ?></span>
            </div>
            <h1 class="pub-hero-title">
                Pelayanan medis cepat dan terintegrasi.
            </h1>
            <p class="pub-hero-subtitle">
                Cek jadwal dokter aktif, sisa tempat tidur rawat inap, dan daftar kunjungan poli secara daring sebelum datang ke <?= e($hospitalName) ?>.
            </p>
            <div class="pub-hero-cta">
                <a href="<?= url('daftar-online') ?>" class="btn btn-primary btn-lg">
                    <span>Daftar Online</span>
                    <?= lucide_icon('arrow-right', '', 17) ?>
                </a>
                <a href="<?= url('jadwal-dokter') ?>" class="btn btn-secondary btn-lg">
                    <?= lucide_icon('calendar', '', 17) ?>
                    <span>Jadwal Dokter</span>
                </a>
            </div>

            <div class="pub-hero-facts">
                <div>
                    <div class="pub-fact-value"><?= (int) ($summary['polyclinics_count'] ?? 0) ?></div>
                    <div class="pub-fact-label">Poliklinik Aktif</div>
                </div>
                <div>
                    <div class="pub-fact-value"><?= (int) ($summary['doctors_count'] ?? 0) ?></div>
                    <div class="pub-fact-label">Dokter Praktik</div>
                </div>
                <div>
                    <div class="pub-fact-value"><?= (int) ($summary['available_beds'] ?? 0) ?> / <?= (int) ($summary['total_beds'] ?? 0) ?></div>
                    <div class="pub-fact-label">Tempat Tidur Tersedia</div>
                </div>
            </div>
        </div>

        <div class="pub-hero-media">
            <div class="pub-hero-frame">
                <?= render_public_picture(
                    'f200472054',
                    'Dokter berkonsultasi dengan pasien di ruang poliklinik ' . $hospitalName,
                    '(max-width: 991px) 100vw, 45vw',
                    '',
                    'portrait',
                    true
                ) ?>
            </div>
            <div class="pub-media-caption">
                <div>
                    <div class="fw-semibold text-dark">Status Layanan Hari Ini (<?= e(formatDate(date('Y-m-d'))) ?>)</div>
                    <div class="small text-muted">
                        <?= (int) ($summary['today_doctors_count'] ?? 0) ?> dokter terjadwal hari ini,
                        <?= (int) ($summary['today_queues_count'] ?? 0) ?> nomor antrean terdaftar.
                    </div>
                </div>
                <a href="<?= url('cek-antrean') ?>" class="btn btn-outline-primary btn-sm">Cek Antrean</a>
            </div>
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="pub-container">
        <div class="pub-section-header">
            <div class="pub-eyebrow">Poliklinik Terpadu</div>
            <h2 class="pub-section-title">Unit poliklinik rawat jalan aktif</h2>
            <p class="pub-section-desc">
                Seluruh poliklinik di bawah ini terdaftar langsung pada sistem penjadwalan dokter dan antrean SIMRS.
            </p>
        </div>

        <?php if (empty($polyclinics)): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><?= lucide_icon('stethoscope', '', 22) ?></div>
                <p class="mb-0">Belum ada data poliklinik aktif saat ini.</p>
            </div>
        <?php else: ?>
            <div class="pub-poly-grid">
                <?php foreach ($polyclinics as $poly): ?>
                    <article class="pub-poly-card">
                        <span class="pub-poly-code"><?= e($poly['code']) ?></span>
                        <h3 class="h5 mb-1"><?= e($poly['name']) ?></h3>
                        <p class="small text-muted mb-2 tabular-nums">
                            <?= (int) $poly['doctor_count'] ?> dokter terjadwal, <?= (int) $poly['today_schedule_count'] ?> sesi hari ini
                        </p>
                        <a href="<?= url('jadwal-dokter?polyclinic_id=' . (int) $poly['id']) ?>" class="small fw-semibold">
                            Lihat jadwal poli &rarr;
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="pub-section pub-section-muted">
    <div class="pub-container">
        <div class="pub-zigzag">
            <div class="pub-zigzag-media">
                <?= render_public_picture(
                    'f199976223',
                    'Dokter memeriksa catatan klinis pasien secara digital menggunakan tablet',
                    '(max-width: 991px) 100vw, 48vw',
                    '',
                    'landscape',
                    false
                ) ?>
            </div>
            <div>
                <div class="pub-eyebrow">Rekam Medis Terpadu</div>
                <h2 class="pub-section-title">Pendaftaran pasien terhubung langsung ke meja pendaftaran dan poli</h2>
                <p class="text-muted">
                    Pasien tidak perlu mengisi ulang formulir kertas saat tiba di rumah sakit. Data kunjungan daring langsung masuk ke daftar janji temu dan nomor antrean harian di loket.
                </p>
                <ul class="pub-feature-list">
                    <li>
                        <?= lucide_icon('check-circle-2', '', 18) ?>
                        <span>Pasien lama cukup memasukkan Nomor Rekam Medis dan tanggal lahir.</span>
                    </li>
                    <li>
                        <?= lucide_icon('check-circle-2', '', 18) ?>
                        <span>NIK pasien baru dienkripsi sesuai standar perlindungan data rumah sakit.</span>
                    </li>
                    <li>
                        <?= lucide_icon('check-circle-2', '', 18) ?>
                        <span>Mendukung penjamin BPJS Kesehatan, asuransi swasta, maupun pasien umum.</span>
                    </li>
                </ul>
                <a href="<?= url('daftar-online') ?>" class="btn btn-primary">Mulai Pendaftaran Online</a>
            </div>
        </div>

        <div class="pub-zigzag reverse">
            <div class="pub-zigzag-media">
                <?= render_public_picture(
                    'f121371',
                    'Ruang rawat inap pasien di rumah sakit',
                    '(max-width: 991px) 100vw, 48vw',
                    '',
                    'landscape',
                    false
                ) ?>
            </div>
            <div>
                <div class="pub-eyebrow">Informasi Tempat Tidur Langsung</div>
                <h2 class="pub-section-title">Ketersediaan ruang rawat inap dan IGD</h2>
                <p class="text-muted mb-3">
                    Ringkasan kapasitas dan tempat tidur kosong yang diperbarui langsung dari modul Rawat Inap rumah sakit.
                </p>

                <div class="d-flex flex-column gap-3 mb-4">
                    <?php foreach ($typeLabels as $typeKey => $meta):
                        $row = $bedByType[$typeKey] ?? ['total_capacity' => 0, 'total_available' => 0, 'room_count' => 0];
                        $cap = (int) $row['total_capacity'];
                        $avail = (int) $row['total_available'];
                        $occPct = $cap > 0 ? (int) round((($cap - $avail) / $cap) * 100) : 0;
                    ?>
                        <div class="card mb-0">
                            <div class="card-body py-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong><?= e($meta['label']) ?></strong>
                                    <span class="font-monospace fw-semibold text-primary tabular-nums">
                                        <?= $avail ?> tersedia / <?= $cap ?> bed
                                    </span>
                                </div>
                                <div class="small text-muted mb-2"><?= e($meta['desc']) ?> (<?= (int) $row['room_count'] ?> ruang)</div>
                                <div class="progress" aria-label="Okupansi <?= e($meta['label']) ?> <?= $occPct ?>%">
                                    <div class="progress-bar" style="width: <?= $occPct ?>%"></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <a href="<?= url('layanan') ?>" class="btn btn-secondary">Rincian Semua Kamar &amp; Layanan</a>
            </div>
        </div>
    </div>
</section>

<section class="pub-section">
    <div class="pub-container">
        <div class="pub-section-header">
            <div class="pub-eyebrow">Alur Pendaftaran Daring</div>
            <h2 class="pub-section-title">Tiga langkah sebelum datang ke rumah sakit</h2>
            <p class="pub-section-desc">
                Proses cepat untuk pasien baru maupun pasien lama yang sudah memiliki Nomor Rekam Medis.
            </p>
        </div>

        <div class="pub-steps-grid">
            <div class="pub-step-card">
                <span class="pub-step-num">01</span>
                <h3 class="h5">Pilih Poliklinik &amp; Dokter</h3>
                <p class="text-muted mb-0">
                    Periksa hari dan jam praktik dokter spesialis serta kuota kunjungan pada halaman Jadwal Dokter.
                </p>
            </div>
            <div class="pub-step-card">
                <span class="pub-step-num">02</span>
                <h3 class="h5">Isi Identitas &amp; Penjamin</h3>
                <p class="text-muted mb-0">
                    Gunakan No. RM + tanggal lahir untuk pasien lama, atau lengkapi data pasien baru termasuk opsi BPJS/Umum.
                </p>
            </div>
            <div class="pub-step-card">
                <span class="pub-step-num">03</span>
                <h3 class="h5">Simpan Kode Booking</h3>
                <p class="text-muted mb-0">
                    Dapatkan kode <span class="font-monospace">APT-...</span> serta nomor antrean otomatis bila memilih kunjungan hari ini.
                </p>
            </div>
        </div>
    </div>
</section>

<section class="pub-section pub-section-muted">
    <div class="pub-container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="pub-eyebrow">Tim Medis Aktif</div>
                <h2 class="pub-section-title mb-1">Jadwal dokter tersedia</h2>
                <p class="pub-section-desc">Pilih dokter sesuai kebutuhan konsultasi Anda dan lanjutkan pembuatan janji temu.</p>
            </div>
            <a href="<?= url('jadwal-dokter') ?>" class="btn btn-outline-primary">Semua Jadwal Dokter</a>
        </div>

        <?php if (empty($todayDoctors)): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><?= lucide_icon('calendar', '', 22) ?></div>
                <p class="mb-0">Belum ada jadwal dokter yang aktif pada sistem.</p>
            </div>
        <?php else: ?>
            <div class="pub-doctor-grid">
                <?php foreach ($todayDoctors as $doc): ?>
                    <article class="pub-doctor-card">
                        <div>
                            <div class="d-flex align-items-start gap-3 mb-3">
                                <div class="pub-doctor-avatar" aria-hidden="true">
                                    <?= e(strtoupper(substr(preg_replace('/^(dr\.?\s+)/i', '', (string) $doc['full_name']), 0, 2))) ?>
                                </div>
                                <div>
                                    <h3 class="h6 mb-1"><?= e($doc['full_name']) ?></h3>
                                    <div class="small text-primary fw-semibold"><?= e($doc['specialization'] ?: 'Dokter Umum') ?></div>
                                    <div class="small text-muted"><?= e($doc['polyclinic_name']) ?></div>
                                </div>
                            </div>
                            <div class="small text-secondary mb-2">
                                <?= lucide_icon('clock', 'me-1', 15) ?>
                                <strong><?= e(dayNameId($doc['day_of_week'])) ?></strong>,
                                <span class="font-monospace"><?= e(substr((string) $doc['start_time'], 0, 5)) ?> - <?= e(substr((string) $doc['end_time'], 0, 5)) ?></span>
                            </div>
                            <div class="small text-muted">
                                Tarif konsultasi: <strong class="text-dark tabular-nums"><?= e(formatRupiah((float) ($doc['consultation_fee'] ?? 0))) ?></strong>
                            </div>
                        </div>
                        <div>
                            <a href="<?= url('daftar-online?polyclinic_id=' . (int) $doc['polyclinic_id'] . '&doctor_id=' . (int) $doc['doctor_id']) ?>" class="btn btn-outline-primary btn-sm w-100">
                                Buat Janji Temu
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="pub-section">
    <div class="pub-container">
        <div class="pub-zigzag">
            <div>
                <div class="pub-eyebrow">Akses Lobi &amp; IGD 24 Jam</div>
                <h2 class="pub-section-title">Siap melayani kunjungan rawat jalan dan gawat darurat</h2>
                <p class="text-muted mb-3">
                    Dipimpin oleh <?= e($hospitalDirector) ?>. Lokasi kami di <?= e($hospital['address'] ?? '-') ?>, <?= e($hospital['city'] ?? '-') ?>, dengan layanan informasi melalui telepon <?= e($hospital['phone'] ?? '-') ?>.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= url('daftar-online') ?>" class="btn btn-primary">Daftar Kunjungan</a>
                    <a href="<?= url('cek-antrean') ?>" class="btn btn-secondary">Monitor Antrean Hari Ini</a>
                </div>
            </div>
            <div class="pub-zigzag-media">
                <?= render_public_picture(
                    'f168138160',
                    'Area lobi utama dan penerimaan pasien rumah sakit',
                    '(max-width: 991px) 100vw, 48vw',
                    '',
                    'landscape',
                    false
                ) ?>
            </div>
        </div>
    </div>
</section>
