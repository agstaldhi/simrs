<?php
$doctorMap = [];
foreach ($doctors as $doc) {
    $polyIds = [];
    $scheduleLabels = [];
    foreach ($doc['schedules'] ?? [] as $s) {
        $pid = (int) $s['polyclinic_id'];
        if (!in_array($pid, $polyIds, true)) {
            $polyIds[] = $pid;
        }
        $scheduleLabels[] = dayNameId($s['day_of_week']) . ' ' . substr((string) $s['start_time'], 0, 5) . '-' . substr((string) $s['end_time'], 0, 5);
    }
    $doctorMap[] = [
        'id' => (int) $doc['id'],
        'name' => $doc['full_name'],
        'spec' => $doc['specialization'] ?: 'Umum',
        'polyclinics' => $polyIds,
        'schedules' => implode(', ', array_unique($scheduleLabels)),
    ];
}
$todayDate = date('Y-m-d');
$maxDate = date('Y-m-d', strtotime('+30 days'));
?>

<section class="pub-page-hero">
    <div class="pub-container">
        <div class="pub-eyebrow">Pendaftaran Rawat Jalan Terintegrasi</div>
        <h1 class="pub-section-title">Pendaftaran &amp; Janji Temu Online</h1>
        <p class="pub-section-desc">
            Formulir ini langsung membuat janji temu dan nomor rekam medis pada SIMRS rumah sakit.
        </p>
    </div>
</section>

<section class="pub-section">
    <div class="pub-container">
        <?php if (!empty($bookingResult)): ?>
            <div class="card mb-4" style="border-left: 4px solid var(--color-brand-primary);">
                <div class="card-header">
                    <h2 class="card-title d-flex align-items-center gap-2">
                        <?= lucide_icon('check-circle-2', 'text-primary', 20) ?>
                        <span>Bukti Pendaftaran Online Berhasil Dibuat</span>
                    </h2>
                    <button type="button" class="btn btn-outline-secondary btn-sm no-print" onclick="window.print()">Cetak Bukti</button>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4 mb-2">
                            <div class="small text-muted">Kode Booking</div>
                            <div class="fs-5 fw-bold font-monospace text-primary"><?= e($bookingResult['appointment_number']) ?></div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <div class="small text-muted">Nomor Rekam Medis</div>
                            <div class="fw-bold font-monospace"><?= e($bookingResult['medical_record_number']) ?></div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <div class="small text-muted">Nomor Antrean Hari Ini</div>
                            <div class="fw-bold font-monospace">
                                <?= $bookingResult['queue_number'] !== null ? e($bookingResult['polyclinic_code'] . '-' . str_pad((string) $bookingResult['queue_number'], 3, '0', STR_PAD_LEFT)) : 'Dibuat saat check-in tanggal kunjungan' ?>
                            </div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <div class="small text-muted">Poliklinik</div>
                            <div class="fw-semibold"><?= e($bookingResult['polyclinic_name']) ?></div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <div class="small text-muted">Dokter Pemeriksa</div>
                            <div class="fw-semibold"><?= e($bookingResult['doctor_name']) ?></div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <div class="small text-muted">Tanggal &amp; Jam</div>
                            <div class="fw-semibold font-monospace"><?= e(formatDate($bookingResult['appointment_date'])) ?> (<?= e($bookingResult['appointment_time']) ?> WIB)</div>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-top d-flex flex-wrap gap-2 no-print">
                        <a href="<?= url('cek-antrean?code=' . urlencode($bookingResult['appointment_number'])) ?>" class="btn btn-primary btn-sm">Cek Status Booking Ini</a>
                        <a href="<?= url('daftar-online') ?>" class="btn btn-secondary btn-sm">Daftar Pasien Lain</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8 mb-4">
                <form method="POST" action="<?= url('daftar-online/submit') ?>" class="card" id="onlineBookingForm">
                    <?= CSRF::getField() ?>
                    <div class="card-header">
                        <h2 class="card-title">Lengkapi Data Kunjungan</h2>
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <label class="form-label">Status Pasien</label>
                            <div class="d-flex flex-wrap gap-3">
                                <label class="form-check p-3 border rounded flex-grow-1" style="cursor: pointer;">
                                    <input type="radio" name="patient_mode" value="new" class="form-check-input" checked id="modeNew">
                                    <span>
                                        <strong class="d-block">Pasien Baru</strong>
                                        <span class="small text-muted">Belum memiliki Nomor Rekam Medis di rumah sakit ini</span>
                                    </span>
                                </label>
                                <label class="form-check p-3 border rounded flex-grow-1" style="cursor: pointer;">
                                    <input type="radio" name="patient_mode" value="existing" class="form-check-input" id="modeExisting">
                                    <span>
                                        <strong class="d-block">Pasien Lama</strong>
                                        <span class="small text-muted">Sudah pernah berobat dan punya No. RM</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div id="existingPatientSection" class="d-none mb-4 p-3 bg-light border rounded">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="medicalRecordNumber" class="form-label">Nomor Rekam Medis (No. RM) *</label>
                                    <input type="text" id="medicalRecordNumber" name="medical_record_number" class="form-control font-monospace" placeholder="Contoh: RM-2026-0001">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="existingBirthDate" class="form-label">Tanggal Lahir Pasien *</label>
                                    <input type="date" id="existingBirthDate" name="existing_birth_date" class="form-control" max="<?= e($todayDate) ?>">
                                </div>
                            </div>
                        </div>

                        <div id="newPatientSection" class="mb-4">
                            <h3 class="h6 mb-3">Identitas Pasien Baru</h3>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="patientNik" class="form-label">NIK (16 Digit KTP/KIA) *</label>
                                    <input type="text" id="patientNik" name="nik" class="form-control font-monospace" maxlength="16" pattern="[0-9]{16}" placeholder="16 digit angka" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="patientFullName" class="form-label">Nama Lengkap Sesuai KTP *</label>
                                    <input type="text" id="patientFullName" name="full_name" class="form-control" placeholder="Nama lengkap pasien" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="patientBirthDate" class="form-label">Tanggal Lahir *</label>
                                    <input type="date" id="patientBirthDate" name="birth_date" class="form-control" max="<?= e($todayDate) ?>" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="patientGender" class="form-label">Jenis Kelamin *</label>
                                    <select id="patientGender" name="gender" class="form-select" required>
                                        <option value="male">Laki-laki</option>
                                        <option value="female">Perempuan</option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="patientPhone" class="form-label">No. Telepon / WhatsApp *</label>
                                    <input type="tel" id="patientPhone" name="phone" class="form-control" placeholder="08xxxxxxxxxx" required>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label for="patientAddress" class="form-label">Alamat Domisili</label>
                                    <input type="text" id="patientAddress" name="address" class="form-control" placeholder="Jalan, RT/RW, Kelurahan, Kota">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="insuranceType" class="form-label">Penjamin / Pembayaran</label>
                                    <select id="insuranceType" name="insurance_type" class="form-select">
                                        <option value="umum">Pasien Umum / Pribadi</option>
                                        <option value="bpjs">BPJS Kesehatan</option>
                                        <option value="asuransi_swasta">Asuransi Swasta</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="insuranceNumber" class="form-label">Nomor Kartu BPJS / Polis (Opsional)</label>
                                    <input type="text" id="insuranceNumber" name="insurance_number" class="form-control font-monospace" placeholder="Diisi bila memilih BPJS / Asuransi">
                                </div>
                            </div>
                        </div>

                        <hr class="my-4" style="border: 0; border-top: 1px solid var(--color-surface-border);">

                        <h3 class="h6 mb-3">Pilihan Poli &amp; Jadwal Kunjungan</h3>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="bookingPolyclinic" class="form-label">Poliklinik Tujuan *</label>
                                <select id="bookingPolyclinic" name="polyclinic_id" class="form-select" required>
                                    <option value="">-- Pilih Poliklinik --</option>
                                    <?php foreach ($polyclinics as $poly): ?>
                                        <option value="<?= (int) $poly['id'] ?>" <?= (int) $preselectPolyId === (int) $poly['id'] ? 'selected' : '' ?>>
                                            <?= e($poly['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="bookingDoctor" class="form-label">Dokter Tujuan *</label>
                                <select id="bookingDoctor" name="doctor_id" class="form-select" required>
                                    <option value="">-- Pilih Dokter --</option>
                                    <?php foreach ($doctorMap as $d): ?>
                                        <option
                                            value="<?= (int) $d['id'] ?>"
                                            data-polyclinics="<?= e(json_encode($d['polyclinics'])) ?>"
                                            <?= (int) $preselectDoctorId === (int) $d['id'] ? 'selected' : '' ?>
                                        >
                                            <?= e($d['name']) ?> (<?= e($d['spec']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="appointmentDate" class="form-label">Tanggal Rencana Kunjungan *</label>
                                <input type="date" id="appointmentDate" name="appointment_date" class="form-control" min="<?= e($todayDate) ?>" max="<?= e($maxDate) ?>" value="<?= e($todayDate) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="preferredTime" class="form-label">Perkiraan Jam Kedatangan</label>
                                <input type="time" id="preferredTime" name="preferred_time" class="form-control" value="09:00">
                            </div>
                            <div class="col-12 mb-3">
                                <label for="chiefComplaint" class="form-label">Keluhan Utama Singkat</label>
                                <textarea id="chiefComplaint" name="chief_complaint" class="form-control" placeholder="Jelaskan keluhan singkat Anda untuk mempermudah skrining perawat poli"></textarea>
                            </div>
                        </div>

                        <div class="p-3 bg-light border rounded mb-3">
                            <label class="form-check mb-0" style="cursor: pointer;">
                                <input type="checkbox" name="consent_pdp" value="1" class="form-check-input" required>
                                <span class="small text-secondary">
                                    Saya menyetujui pemrosesan data identitas dan riwayat kunjungan oleh <?= e($hospital['name'] ?? 'Rumah Sakit') ?> untuk keperluan pelayanan medis sesuai <a href="<?= url('privasi') ?>">Kebijakan Privasi (UU PDP No. 27 Tahun 2022)</a> dan <a href="<?= url('syarat') ?>">Syarat &amp; Ketentuan</a>.
                                </span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <?= lucide_icon('calendar-check', '', 18) ?>
                            <span>Konfirmasi Pendaftaran Online</span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header">
                        <h3 class="card-title">Ketentuan Kunjungan</h3>
                    </div>
                    <div class="card-body">
                        <ul class="pub-feature-list mt-0 mb-0 small">
                            <li>
                                <?= lucide_icon('clock', '', 16) ?>
                                <span>Hadir maksimal 15 menit sebelum jam praktik untuk verifikasi di meja registrasi.</span>
                            </li>
                            <li>
                                <?= lucide_icon('file-text', '', 16) ?>
                                <span>Pasien BPJS harap membawa kartu identitas dan surat rujukan aktif dari FKTP.</span>
                            </li>
                            <li>
                                <?= lucide_icon('lock', '', 16) ?>
                                <span>Data NIK dienkripsi menggunakan standar keamanan database SIMRS.</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Sudah Punya Kode Booking?</h3>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-3">Lacak status janji temu atau pantau nomor antrean poli hari ini secara langsung.</p>
                        <a href="<?= url('cek-antrean') ?>" class="btn btn-outline-primary w-100">Buka Monitor Antrean</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    var modeNew = document.getElementById("modeNew");
    var modeExisting = document.getElementById("modeExisting");
    var newSection = document.getElementById("newPatientSection");
    var existingSection = document.getElementById("existingPatientSection");
    var newRequiredIds = ["patientNik", "patientFullName", "patientBirthDate", "patientGender", "patientPhone"];
    var existingRequiredIds = ["medicalRecordNumber", "existingBirthDate"];

    function toggleMode() {
        var isExisting = modeExisting && modeExisting.checked;
        if (newSection) newSection.classList.toggle("d-none", isExisting);
        if (existingSection) existingSection.classList.toggle("d-none", !isExisting);

        newRequiredIds.forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.required = !isExisting;
        });
        existingRequiredIds.forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.required = isExisting;
        });
    }

    if (modeNew) modeNew.addEventListener("change", toggleMode);
    if (modeExisting) modeExisting.addEventListener("change", toggleMode);
    toggleMode();

    var polySelect = document.getElementById("bookingPolyclinic");
    var docSelect = document.getElementById("bookingDoctor");
    if (polySelect && docSelect) {
        function filterDoctors() {
            var selectedPoly = polySelect.value;
            Array.from(docSelect.options).forEach(function (opt) {
                if (!opt.value) return;
                var polys = [];
                try {
                    polys = JSON.parse(opt.getAttribute("data-polyclinics") || "[]");
                } catch (e) {
                    polys = [];
                }
                var matches = !selectedPoly || polys.indexOf(parseInt(selectedPoly, 10)) !== -1;
                opt.hidden = !matches;
                opt.disabled = !matches;
                if (!matches && opt.selected) {
                    docSelect.value = "";
                }
            });
        }
        polySelect.addEventListener("change", filterDoctors);
        filterDoctors();
    }
})();
</script>
