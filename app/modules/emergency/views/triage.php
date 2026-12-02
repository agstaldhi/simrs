<div class="emergency-container mt-3">
    <div class="page-header mb-4" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 class="font-xl font-bold">Registrasi &amp; Triase Pasien IGD</h1>
            <p class="text-muted font-md">Mendukung pasien terdaftar maupun pasien gawat darurat tanpa identitas (Mr./Mrs. X).</p>
        </div>
        <a href="<?= url('emergency') ?>" class="btn btn-secondary" style="text-decoration: none;">&larr; Kembali ke Papan IGD</a>
    </div>

    <form action="<?= url('emergency/triage/store') ?>" method="POST">
        <?= CSRF::getField() ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header" style="background: #f8f9fa; padding: 14px 20px; border-bottom: 1px solid #dee2e6;">
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700;">1. Identitas Pasien &amp; Kedatangan</h3>
            </div>
            <div class="card-body" style="padding: 20px;">
                <div class="mb-3">
                    <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: 700; cursor: pointer;">
                        <input type="checkbox" id="is_unknown_patient" name="is_unknown_patient" value="1">
                        Pasien Tidak Dikenal / Tanpa Identitas (Auto-registrasi Mr./Mrs. X tanpa NIK)
                    </label>
                </div>

                <div id="existing_patient_box" class="mb-3">
                    <label for="patient_id" class="form-label">Pilih Pasien Terdaftar</label>
                    <select id="patient_id" name="patient_id" class="form-control">
                        <option value="">-- Pilih Pasien --</option>
                        <?php foreach ($patients as $p): ?>
                            <option value="<?= (int) $p['id'] ?>">
                                <?= e($p['medical_record_number']) ?> - <?= e($p['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="unknown_patient_box" style="display: none; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;" class="mb-3">
                    <div>
                        <label for="unknown_name" class="form-label">Label Identitas Sementara</label>
                        <input type="text" id="unknown_name" name="unknown_name" class="form-control" placeholder="Mis. Mr. X Kecelakaan Tol">
                    </div>
                    <div>
                        <label for="unknown_gender" class="form-label">Perkiraan Jenis Kelamin</label>
                        <select id="unknown_gender" name="unknown_gender" class="form-control">
                            <option value="male">Laki-laki</option>
                            <option value="female">Perempuan</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                    <div>
                        <label for="triage_level" class="form-label">Kategori Triase <span style="color: red;">*</span></label>
                        <select id="triage_level" name="triage_level" class="form-control" required>
                            <option value="red">MERAH - Resusitasi / Gawat Darurat (Segera)</option>
                            <option value="yellow" selected>KUNING - Urgent (&le; 15 menit)</option>
                            <option value="green">HIJAU - Non-Urgent (&le; 60 menit)</option>
                            <option value="black">HITAM - Meninggal / DOA</option>
                        </select>
                    </div>
                    <div>
                        <label for="arrival_mode" class="form-label">Cara Kedatangan</label>
                        <select id="arrival_mode" name="arrival_mode" class="form-control">
                            <option value="walk_in">Datang Sendiri</option>
                            <option value="ambulance">Ambulans</option>
                            <option value="police">Diantar Polisi / Warga</option>
                            <option value="referral">Rujukan Faskes Lain</option>
                        </select>
                    </div>
                    <div>
                        <label for="doctor_id" class="form-label">Dokter Jaga IGD</label>
                        <select id="doctor_id" name="doctor_id" class="form-control">
                            <option value="">-- Pilih Dokter Jaga --</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?= (int) $doc['id'] ?>"><?= e($doc['doctor_name'] ?: 'Dokter #' . $doc['id']) ?> (<?= e($doc['specialization'] ?: 'Umum') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header" style="background: #f8f9fa; padding: 14px 20px; border-bottom: 1px solid #dee2e6;">
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700;">2. Asesmen ABC, GCS &amp; Tanda Vital Awal</h3>
            </div>
            <div class="card-body" style="padding: 20px;">
                <div class="mb-3">
                    <label for="chief_complaint" class="form-label">Keluhan Utama / Kronologi Singkat <span style="color: red;">*</span></label>
                    <textarea id="chief_complaint" name="chief_complaint" class="form-control" rows="2" required placeholder="Contoh: Nyeri dada mendadak, sesak napas, trauma kepala..."></textarea>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px;" class="mb-3">
                    <div>
                        <label for="airway_status" class="form-label">Airway (Jalan Napas)</label>
                        <input type="text" id="airway_status" name="airway_status" class="form-control" value="Clear">
                    </div>
                    <div>
                        <label for="breathing_status" class="form-label">Breathing (Pernapasan)</label>
                        <input type="text" id="breathing_status" name="breathing_status" class="form-control" value="Spontan">
                    </div>
                    <div>
                        <label for="circulation_status" class="form-label">Circulation (Sirkulasi)</label>
                        <input type="text" id="circulation_status" name="circulation_status" class="form-control" value="Stabil">
                    </div>
                    <div>
                        <label for="gcs_eye" class="form-label">GCS Eye (1-4)</label>
                        <input type="number" id="gcs_eye" name="gcs_eye" class="form-control" min="1" max="4" value="4">
                    </div>
                    <div>
                        <label for="gcs_verbal" class="form-label">GCS Verbal (1-5)</label>
                        <input type="number" id="gcs_verbal" name="gcs_verbal" class="form-control" min="1" max="5" value="5">
                    </div>
                    <div>
                        <label for="gcs_motor" class="form-label">GCS Motor (1-6)</label>
                        <input type="number" id="gcs_motor" name="gcs_motor" class="form-control" min="1" max="6" value="6">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px;">
                    <div>
                        <label for="systolic" class="form-label">Sistolik (mmHg)</label>
                        <input type="number" id="systolic" name="systolic" class="form-control" placeholder="120">
                    </div>
                    <div>
                        <label for="diastolic" class="form-label">Diastolik (mmHg)</label>
                        <input type="number" id="diastolic" name="diastolic" class="form-control" placeholder="80">
                    </div>
                    <div>
                        <label for="heart_rate" class="form-label">Nadi (x/mnt)</label>
                        <input type="number" id="heart_rate" name="heart_rate" class="form-control" placeholder="88">
                    </div>
                    <div>
                        <label for="respiratory_rate" class="form-label">RR (x/mnt)</label>
                        <input type="number" id="respiratory_rate" name="respiratory_rate" class="form-control" placeholder="20">
                    </div>
                    <div>
                        <label for="temperature" class="form-label">Suhu (&deg;C)</label>
                        <input type="number" step="0.1" id="temperature" name="temperature" class="form-control" placeholder="36.8">
                    </div>
                    <div>
                        <label for="oxygen_saturation" class="form-label">SpO2 (%)</label>
                        <input type="number" id="oxygen_saturation" name="oxygen_saturation" class="form-control" placeholder="98">
                    </div>
                    <div>
                        <label for="pain_scale" class="form-label">Skala Nyeri (0-10)</label>
                        <input type="number" id="pain_scale" name="pain_scale" class="form-control" min="0" max="10" placeholder="0">
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="<?= url('emergency') ?>" class="btn btn-secondary" style="text-decoration: none;">Batal</a>
            <button type="submit" class="btn btn-danger font-bold">Simpan Triase &amp; Buka Kunjungan IGD</button>
        </div>
    </form>
</div>

<script>
document.getElementById('is_unknown_patient').addEventListener('change', function () {
    const unknown = this.checked;
    document.getElementById('existing_patient_box').style.display = unknown ? 'none' : 'block';
    document.getElementById('unknown_patient_box').style.display = unknown ? 'grid' : 'none';
});
</script>
