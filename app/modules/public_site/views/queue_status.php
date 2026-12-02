<section class="pub-page-hero">
    <div class="pub-container">
        <div class="pub-eyebrow">Status Janji Temu &amp; Antrean</div>
        <h1 class="pub-section-title">Cek Kode Booking &amp; Monitor Antrean Poli</h1>
        <p class="pub-section-desc">
            Masukkan kode booking <span class="font-monospace">APT-...</span> untuk melihat status registrasi Anda, atau pantau antrean poliklinik hari ini.
        </p>
    </div>
</section>

<section class="pub-section">
    <div class="pub-container">
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="<?= url('cek-antrean') ?>" class="row g-3 align-items-end">
                    <div class="col-md-9 mb-2">
                        <label for="bookingCodeInput" class="form-label">Kode Booking Janji Temu</label>
                        <input
                            type="text"
                            id="bookingCodeInput"
                            name="code"
                            class="form-control font-monospace"
                            placeholder="Contoh: APT-20261114-0001"
                            value="<?= e($bookingCode) ?>"
                            required
                        >
                    </div>
                    <div class="col-md-3 mb-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <?= lucide_icon('search', '', 16) ?>
                            <span>Cari Booking</span>
                        </button>
                    </div>
                </form>

                <?php if ($bookingCode !== ''): ?>
                    <hr class="my-4" style="border: 0; border-top: 1px solid var(--color-surface-border);">
                    <?php if (!$lookupResult): ?>
                        <div class="alert alert-warning mb-0">
                            <div>Kode booking <strong class="font-monospace"><?= e(strtoupper($bookingCode)) ?></strong> tidak ditemukan. Periksa kembali penulisan kode booking Anda.</div>
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="small text-muted">Kode Booking</div>
                                <div class="fw-bold font-monospace"><?= e($lookupResult['appointment_number']) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="small text-muted">No. Rekam Medis (Terdaftar)</div>
                                <div class="fw-bold font-monospace"><?= e(mask_sensitive($lookupResult['medical_record_number'], 3, 4)) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="small text-muted">Status Booking</div>
                                <div><?= status_badge((string) $lookupResult['status']) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="small text-muted">Poliklinik</div>
                                <div class="fw-semibold"><?= e($lookupResult['polyclinic_name']) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="small text-muted">Dokter</div>
                                <div class="fw-semibold"><?= e($lookupResult['doctor_name']) ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="small text-muted">Jadwal &amp; Antrean</div>
                                <div class="fw-semibold">
                                    <?= e(formatDate($lookupResult['appointment_date'])) ?> <?= e(substr((string) $lookupResult['appointment_time'], 0, 5)) ?>
                                    <?php if (!empty($lookupResult['queue_number'])): ?>
                                        | Antrean <span class="font-monospace fw-bold"><?= e($lookupResult['polyclinic_code'] . '-' . str_pad((string) $lookupResult['queue_number'], 3, '0', STR_PAD_LEFT)) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h4 mb-1">Monitor Antrean Poliklinik Hari Ini</h2>
                <p class="small text-muted mb-0">Identitas pasien tidak ditampilkan di halaman publik untuk menjaga kerahasiaan data medis.</p>
            </div>
            <span class="badge badge-success"><?= e(formatDate(date('Y-m-d'))) ?></span>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Poliklinik</th>
                            <th class="text-end">Sedang Dilayani</th>
                            <th class="text-end">Antrean Berikutnya</th>
                            <th class="text-end">Menunggu</th>
                            <th class="text-end">Selesai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($queueBoard)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada antrean aktif hari ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($queueBoard as $qb):
                                $currNum = (int) ($qb['current_number'] ?? 0);
                                $nextNum = isset($qb['next_number']) && $qb['next_number'] !== null ? (int) $qb['next_number'] : null;
                            ?>
                                <tr>
                                    <td class="font-monospace fw-semibold"><?= e($qb['code']) ?></td>
                                    <td class="fw-semibold text-dark"><?= e($qb['polyclinic_name']) ?></td>
                                    <td class="text-end font-monospace fw-bold text-primary">
                                        <?= $currNum > 0 ? e($qb['code'] . '-' . str_pad((string) $currNum, 3, '0', STR_PAD_LEFT)) : '-' ?>
                                    </td>
                                    <td class="text-end font-monospace">
                                        <?= $nextNum !== null ? e($qb['code'] . '-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT)) : '-' ?>
                                    </td>
                                    <td class="text-end tabular-nums"><?= (int) ($qb['waiting_count'] ?? 0) ?></td>
                                    <td class="text-end tabular-nums"><?= (int) ($qb['completed_count'] ?? 0) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
