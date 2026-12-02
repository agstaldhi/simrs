<div class="patients-container mt-3">
    <div class="page-header mb-4" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 class="font-xl font-bold">Edit Data Pasien</h1>
            <p class="text-muted font-md">
                No. RM: <strong class="font-monospace"><?= e($patient['medical_record_number'] ?? '-') ?></strong>
            </p>
        </div>
        <a href="<?= url('patient/detail/' . (int) $patient['id']) ?>" class="btn btn-secondary" style="text-decoration: none; padding: 10px 20px; font-weight: bold;">
            &larr; Kembali ke Detail
        </a>
    </div>

    <form action="<?= url('patient/update/' . (int) $patient['id']) ?>" method="POST" id="formEditPasien">
        <?= CSRF::getField() ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header" style="background: #f8f9fa; padding: 16px 20px; border-bottom: 2px solid #dee2e6;">
                <h3 style="margin: 0; font-size: 1.1rem; font-weight: 700;">Data Identitas Pasien</h3>
            </div>
            <div class="card-body" style="padding: 24px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">

                    <div class="form-group">
                        <label for="nik" class="form-label">NIK (Nomor Induk Kependudukan)</label>
                        <input type="text" id="nik" name="nik" class="form-control"
                               placeholder="16 digit NIK" maxlength="16"
                               value="<?= e(old('nik', $patient['nik'] ?? '')) ?>">
                    </div>

                    <div class="form-group">
                        <label for="title" class="form-label">Gelar / Sapaan <span style="color: red;">*</span></label>
                        <?php $currentTitle = old('title', $patient['title'] ?? ''); ?>
                        <select id="title" name="title" class="form-control" required>
                            <option value="">-- Pilih --</option>
                            <?php foreach (['Tn.', 'Ny.', 'Nn.', 'An.'] as $t): ?>
                                <option value="<?= $t ?>" <?= $currentTitle === $t ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="grid-column: span 2;">
                        <label for="full_name" class="form-label">Nama Lengkap <span style="color: red;">*</span></label>
                        <input type="text" id="full_name" name="full_name" class="form-control" required
                               value="<?= e(old('full_name', $patient['full_name'] ?? '')) ?>">
                    </div>

                    <div class="form-group">
                        <label for="birth_place" class="form-label">Tempat Lahir</label>
                        <input type="text" id="birth_place" name="birth_place" class="form-control"
                               value="<?= e(old('birth_place', $patient['birth_place'] ?? '')) ?>">
                    </div>

                    <div class="form-group">
                        <label for="birth_date" class="form-label">Tanggal Lahir <span style="color: red;">*</span></label>
                        <input type="date" id="birth_date" name="birth_date" class="form-control" required
                               value="<?= e(old('birth_date', $patient['birth_date'] ?? '')) ?>">
                    </div>

                    <div class="form-group">
                        <label for="gender" class="form-label">Jenis Kelamin <span style="color: red;">*</span></label>
                        <?php $currentGender = old('gender', $patient['gender'] ?? ''); ?>
                        <select id="gender" name="gender" class="form-control" required>
                            <option value="">-- Pilih --</option>
                            <option value="male" <?= $currentGender === 'male' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="female" <?= $currentGender === 'female' ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="blood_type" class="form-label">Golongan Darah</label>
                        <?php $currentBlood = old('blood_type', $patient['blood_type'] ?? 'unknown'); ?>
                        <select id="blood_type" name="blood_type" class="form-control">
                            <option value="unknown" <?= $currentBlood === 'unknown' ? 'selected' : '' ?>>Tidak Diketahui</option>
                            <?php foreach (['A', 'B', 'AB', 'O'] as $bt): ?>
                                <option value="<?= $bt ?>" <?= $currentBlood === $bt ? 'selected' : '' ?>><?= $bt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="religion" class="form-label">Agama</label>
                        <?php
                        $currentReligion = old('religion', $patient['religion'] ?? 'islam');
                        $religions = ['islam' => 'Islam', 'kristen' => 'Kristen', 'katolik' => 'Katolik',
                                      'hindu' => 'Hindu', 'buddha' => 'Buddha', 'konghucu' => 'Konghucu', 'lainnya' => 'Lainnya'];
                        ?>
                        <select id="religion" name="religion" class="form-control">
                            <?php foreach ($religions as $val => $label): ?>
                                <option value="<?= $val ?>" <?= $currentReligion === $val ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="education" class="form-label">Pendidikan Terakhir</label>
                        <?php
                        $currentEdu = old('education', $patient['education'] ?? 'sma');
                        $educations = [
                            'tidak_sekolah' => 'Tidak Sekolah',
                            'sd' => 'SD',
                            'smp' => 'SMP',
                            'sma' => 'SMA/SMK',
                            'diploma' => 'Diploma (D3)',
                            'sarjana' => 'Sarjana (S1)',
                            'magister' => 'Magister (S2)',
                            'doktor' => 'Doktor (S3)',
                        ];
                        ?>
                        <select id="education" name="education" class="form-control">
                            <?php foreach ($educations as $val => $label): ?>
                                <option value="<?= $val ?>" <?= $currentEdu === $val ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="marital_status" class="form-label">Status Pernikahan</label>
                        <?php
                        $currentMarital = old('marital_status', $patient['marital_status'] ?? 'belum_kawin');
                        $statuses = ['belum_kawin' => 'Belum Kawin', 'kawin' => 'Kawin',
                                     'cerai_hidup' => 'Cerai Hidup', 'cerai_mati' => 'Cerai Mati'];
                        ?>
                        <select id="marital_status" name="marital_status" class="form-control">
                            <?php foreach ($statuses as $val => $label): ?>
                                <option value="<?= $val ?>" <?= $currentMarital === $val ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="occupation" class="form-label">Pekerjaan</label>
                        <input type="text" id="occupation" name="occupation" class="form-control"
                               value="<?= e(old('occupation', $patient['occupation'] ?? '')) ?>">
                    </div>

                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header" style="background: #f8f9fa; padding: 16px 20px; border-bottom: 2px solid #dee2e6;">
                <h3 style="margin: 0; font-size: 1.1rem; font-weight: 700;">Alamat Tempat Tinggal</h3>
            </div>
            <div class="card-body" style="padding: 24px;">
                <div class="form-group mb-3">
                    <label for="address" class="form-label">Alamat Lengkap</label>
                    <textarea id="address" name="address" class="form-control" rows="3"><?= e(old('address', $patient['address'] ?? '')) ?></textarea>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px;">
                    <div class="form-group">
                        <label for="rt" class="form-label">RT</label>
                        <input type="text" id="rt" name="rt" class="form-control" maxlength="3"
                               value="<?= e(old('rt', $patient['rt'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="rw" class="form-label">RW</label>
                        <input type="text" id="rw" name="rw" class="form-control" maxlength="3"
                               value="<?= e(old('rw', $patient['rw'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="kelurahan" class="form-label">Kelurahan / Desa</label>
                        <input type="text" id="kelurahan" name="kelurahan" class="form-control"
                               value="<?= e(old('kelurahan', $patient['kelurahan'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="kecamatan" class="form-label">Kecamatan</label>
                        <input type="text" id="kecamatan" name="kecamatan" class="form-control"
                               value="<?= e(old('kecamatan', $patient['kecamatan'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="city" class="form-label">Kota / Kabupaten</label>
                        <input type="text" id="city" name="city" class="form-control"
                               value="<?= e(old('city', $patient['city'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="province" class="form-label">Provinsi</label>
                        <input type="text" id="province" name="province" class="form-control"
                               value="<?= e(old('province', $patient['province'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="postal_code" class="form-label">Kode Pos</label>
                        <input type="text" id="postal_code" name="postal_code" class="form-control" maxlength="5"
                               value="<?= e(old('postal_code', $patient['postal_code'] ?? '')) ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header" style="background: #f8f9fa; padding: 16px 20px; border-bottom: 2px solid #dee2e6;">
                <h3 style="margin: 0; font-size: 1.1rem; font-weight: 700;">Informasi Kontak &amp; Jaminan</h3>
            </div>
            <div class="card-body" style="padding: 24px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                    <div class="form-group">
                        <label for="phone" class="form-label">Nomor Telepon Rumah</label>
                        <input type="text" id="phone" name="phone" class="form-control"
                               value="<?= e(old('phone', $patient['phone'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="mobile" class="form-label">Nomor HP / WhatsApp <span style="color: red;">*</span></label>
                        <input type="text" id="mobile" name="mobile" class="form-control" required
                               value="<?= e(old('mobile', $patient['mobile'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="email" class="form-label">Alamat Email</label>
                        <input type="email" id="email" name="email" class="form-control"
                               value="<?= e(old('email', $patient['email'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="insurance_type" class="form-label">Jenis Jaminan</label>
                        <?php
                        $currentIns = old('insurance_type', $patient['insurance_type'] ?? 'umum');
                        $insurances = ['umum' => 'Umum (Mandiri)', 'bpjs' => 'BPJS Kesehatan', 'asuransi_swasta' => 'Asuransi Swasta'];
                        ?>
                        <select id="insurance_type" name="insurance_type" class="form-control">
                            <?php foreach ($insurances as $val => $label): ?>
                                <option value="<?= $val ?>" <?= $currentIns === $val ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="insurance_number" class="form-label">Nomor Jaminan / Polis</label>
                        <input type="text" id="insurance_number" name="insurance_number" class="form-control"
                               value="<?= e(old('insurance_number', $patient['insurance_number'] ?? '')) ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header" style="background: #f8f9fa; padding: 16px 20px; border-bottom: 2px solid #dee2e6;">
                <h3 style="margin: 0; font-size: 1.1rem; font-weight: 700;">Kontak Darurat</h3>
            </div>
            <div class="card-body" style="padding: 24px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                    <div class="form-group">
                        <label for="emergency_contact_name" class="form-label">Nama Kontak Darurat</label>
                        <input type="text" id="emergency_contact_name" name="emergency_contact_name" class="form-control"
                               value="<?= e(old('emergency_contact_name', $patient['emergency_contact_name'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="emergency_contact_relation" class="form-label">Hubungan</label>
                        <input type="text" id="emergency_contact_relation" name="emergency_contact_relation" class="form-control"
                               value="<?= e(old('emergency_contact_relation', $patient['emergency_contact_relation'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="emergency_contact_phone" class="form-label">Nomor HP Darurat</label>
                        <input type="text" id="emergency_contact_phone" name="emergency_contact_phone" class="form-control"
                               value="<?= e(old('emergency_contact_phone', $patient['emergency_contact_phone'] ?? '')) ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body" style="padding: 20px; display: flex; gap: 12px; justify-content: flex-end; flex-wrap: wrap;">
                <a href="<?= url('patient/detail/' . (int) $patient['id']) ?>" class="btn btn-secondary"
                   style="text-decoration: none; padding: 12px 28px; font-weight: bold; font-size: 15px;">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary"
                        style="padding: 12px 32px; font-weight: bold; font-size: 15px;">
                    Simpan Perubahan
                </button>
            </div>
        </div>
    </form>
</div>
