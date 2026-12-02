<?php

require_once APP_PATH . '/modules/patient/PatientModel.php';

/**
 * PublicSiteModel
 * Queries live SIMRS data for the public hospital website and handles
 * UU PDP compliant online patient registration / appointment booking.
 */
class PublicSiteModel extends Model
{
    protected $table = 'hospital_info';

    public function getHospitalInfo(): array
    {
        $row = Database::fetchOne("SELECT * FROM hospital_info ORDER BY id ASC LIMIT 1");
        if (!$row) {
            return [
                'name' => 'Rumah Sakit Umum',
                'address' => '-',
                'city' => '-',
                'province' => '',
                'postal_code' => '',
                'phone' => '-',
                'email' => '-',
                'website' => '',
                'operating_hours' => 'IGD 24 Jam | Poliklinik 08:00 - 20:00',
                'description' => 'Pelayanan kesehatan terpadu.',
                'slogan' => 'Pelayanan Kesehatan Terpadu',
                'director_name' => '-',
                'license_number' => '-',
                'accreditation' => '-',
            ];
        }

        return $row;
    }

    public function getLiveSummary(): array
    {
        $doctorsCount = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS total FROM doctors WHERE is_active = 1"
        )['total'] ?? 0);

        $polyclinicsCount = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS total FROM polyclinics WHERE is_active = 1"
        )['total'] ?? 0);

        $bedStats = Database::fetchOne(
            "SELECT COALESCE(SUM(capacity), 0) AS total_capacity,
                    COALESCE(SUM(available_beds), 0) AS available_beds
             FROM rooms
             WHERE is_active = 1 AND type IN ('inpatient', 'icu')"
        );

        $todayDay = strtolower(date('l'));
        $todaySchedulesCount = (int) (Database::fetchOne(
            "SELECT COUNT(DISTINCT ds.doctor_id) AS total
             FROM doctor_schedules ds
             INNER JOIN doctors d ON ds.doctor_id = d.id AND d.is_active = 1
             WHERE ds.is_active = 1 AND ds.day_of_week = ?",
            [$todayDay]
        )['total'] ?? 0);

        $todayQueuesCount = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS total FROM queues WHERE queue_date = CURDATE()"
        )['total'] ?? 0);

        return [
            'doctors_count' => $doctorsCount,
            'polyclinics_count' => $polyclinicsCount,
            'total_beds' => (int) ($bedStats['total_capacity'] ?? 0),
            'available_beds' => (int) ($bedStats['available_beds'] ?? 0),
            'today_doctors_count' => $todaySchedulesCount,
            'today_queues_count' => $todayQueuesCount,
        ];
    }

    public function getActivePolyclinicsWithStats(): array
    {
        return Database::fetchAll(
            "SELECT p.id, p.code, p.name,
                    COUNT(DISTINCT ds.doctor_id) AS doctor_count,
                    COUNT(DISTINCT CASE WHEN ds.day_of_week = ? THEN ds.id END) AS today_schedule_count
             FROM polyclinics p
             LEFT JOIN doctor_schedules ds ON ds.polyclinic_id = p.id AND ds.is_active = 1
             WHERE p.is_active = 1
             GROUP BY p.id, p.code, p.name
             ORDER BY p.name ASC",
            [strtolower(date('l'))]
        );
    }

    public function getBedAvailabilitySummary(): array
    {
        $summaryRows = Database::fetchAll(
            "SELECT type,
                    COUNT(*) AS room_count,
                    COALESCE(SUM(capacity), 0) AS total_capacity,
                    COALESCE(SUM(available_beds), 0) AS total_available
             FROM rooms
             WHERE is_active = 1 AND type IN ('inpatient', 'icu', 'emergency')
             GROUP BY type
             ORDER BY FIELD(type, 'inpatient', 'icu', 'emergency')"
        );

        $rooms = Database::fetchAll(
            "SELECT id, code, name, type, floor, building, capacity, available_beds
             FROM rooms
             WHERE is_active = 1 AND type IN ('inpatient', 'icu', 'emergency')
             ORDER BY FIELD(type, 'emergency', 'icu', 'inpatient'), floor ASC, code ASC"
        );

        return [
            'by_type' => $summaryRows,
            'rooms' => $rooms,
        ];
    }

    public function getDoctorsWithSchedules(?int $polyclinicId = null, ?string $day = null, ?string $search = null): array
    {
        $where = ['d.is_active = 1', 'u.is_active = 1'];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $where[] = '(u.full_name LIKE ? OR d.specialization LIKE ?)';
            $params[] = $term;
            $params[] = $term;
        }

        if ($polyclinicId !== null && $polyclinicId > 0) {
            $where[] = 'EXISTS (SELECT 1 FROM doctor_schedules ds_f WHERE ds_f.doctor_id = d.id AND ds_f.is_active = 1 AND ds_f.polyclinic_id = ?)';
            $params[] = $polyclinicId;
        }

        if ($day !== null && $day !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM doctor_schedules ds_d WHERE ds_d.doctor_id = d.id AND ds_d.is_active = 1 AND ds_d.day_of_week = ?)';
            $params[] = strtolower($day);
        }

        $sql = "SELECT d.id, d.specialization, d.education, d.experience_years,
                       d.consultation_fee, d.sip_number,
                       u.full_name
                FROM doctors d
                INNER JOIN users u ON d.user_id = u.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY u.full_name ASC";

        $doctors = Database::fetchAll($sql, $params);
        if (empty($doctors)) {
            return [];
        }

        $doctorIds = array_map(static fn ($row) => (int) $row['id'], $doctors);
        $placeholders = implode(',', array_fill(0, count($doctorIds), '?'));

        $schedWhere = ["ds.doctor_id IN ({$placeholders})", 'ds.is_active = 1'];
        $schedParams = $doctorIds;

        if ($polyclinicId !== null && $polyclinicId > 0) {
            $schedWhere[] = 'ds.polyclinic_id = ?';
            $schedParams[] = $polyclinicId;
        }
        if ($day !== null && $day !== '') {
            $schedWhere[] = 'ds.day_of_week = ?';
            $schedParams[] = strtolower($day);
        }

        $schedules = Database::fetchAll(
            "SELECT ds.id, ds.doctor_id, ds.polyclinic_id, ds.day_of_week,
                    ds.start_time, ds.end_time, ds.quota, ds.booking_available,
                    p.name AS polyclinic_name, p.code AS polyclinic_code,
                    r.name AS room_name
             FROM doctor_schedules ds
             INNER JOIN polyclinics p ON ds.polyclinic_id = p.id
             LEFT JOIN rooms r ON ds.room_id = r.id
             WHERE " . implode(' AND ', $schedWhere) . "
             ORDER BY FIELD(ds.day_of_week, 'monday','tuesday','wednesday','thursday','friday','saturday','sunday'), ds.start_time ASC",
            $schedParams
        );

        $byDoctor = [];
        foreach ($schedules as $s) {
            $byDoctor[(int) $s['doctor_id']][] = $s;
        }

        foreach ($doctors as &$doc) {
            $doc['schedules'] = $byDoctor[(int) $doc['id']] ?? [];
        }
        unset($doc);

        return $doctors;
    }

    public function getTodayDoctorHighlights(int $limit = 6): array
    {
        $limit = max(1, (int) $limit);
        $todayDay = strtolower(date('l'));
        $rows = Database::fetchAll(
            "SELECT ds.id, ds.doctor_id, ds.polyclinic_id, ds.day_of_week,
                    ds.start_time, ds.end_time, ds.quota, ds.booking_available,
                    u.full_name, d.specialization, d.consultation_fee,
                    p.name AS polyclinic_name, p.code AS polyclinic_code
             FROM doctor_schedules ds
             INNER JOIN doctors d ON ds.doctor_id = d.id AND d.is_active = 1
             INNER JOIN users u ON d.user_id = u.id AND u.is_active = 1
             INNER JOIN polyclinics p ON ds.polyclinic_id = p.id AND p.is_active = 1
             WHERE ds.is_active = 1 AND ds.day_of_week = ?
             ORDER BY ds.start_time ASC
             LIMIT ?",
            [$todayDay, $limit]
        );

        if (!empty($rows)) {
            return $rows;
        }

        return Database::fetchAll(
            "SELECT ds.id, ds.doctor_id, ds.polyclinic_id, ds.day_of_week,
                    ds.start_time, ds.end_time, ds.quota, ds.booking_available,
                    u.full_name, d.specialization, d.consultation_fee,
                    p.name AS polyclinic_name, p.code AS polyclinic_code
             FROM doctor_schedules ds
             INNER JOIN doctors d ON ds.doctor_id = d.id AND d.is_active = 1
             INNER JOIN users u ON d.user_id = u.id AND u.is_active = 1
             INNER JOIN polyclinics p ON ds.polyclinic_id = p.id AND p.is_active = 1
             WHERE ds.is_active = 1
             ORDER BY FIELD(ds.day_of_week, 'monday','tuesday','wednesday','thursday','friday','saturday','sunday'), ds.start_time ASC
             LIMIT ?",
            [$limit]
        );
    }

    public function getPublicQueueBoard(): array
    {
        return Database::fetchAll(
            "SELECT p.id, p.code, p.name AS polyclinic_name,
                    SUM(CASE WHEN q.status = 'waiting' THEN 1 ELSE 0 END) AS waiting_count,
                    SUM(CASE WHEN q.status IN ('called', 'in_service') THEN 1 ELSE 0 END) AS active_count,
                    SUM(CASE WHEN q.status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
                    MAX(CASE WHEN q.status IN ('called', 'in_service') THEN q.queue_number ELSE 0 END) AS current_number,
                    MIN(CASE WHEN q.status = 'waiting' THEN q.queue_number ELSE NULL END) AS next_number
             FROM polyclinics p
             LEFT JOIN queues q ON q.polyclinic_id = p.id AND q.queue_date = CURDATE()
             WHERE p.is_active = 1
             GROUP BY p.id, p.code, p.name
             ORDER BY p.name ASC"
        );
    }

    public function lookupAppointment(string $appointmentNumber): ?array
    {
        $code = strtoupper(trim($appointmentNumber));
        if ($code === '') {
            return null;
        }

        $row = Database::fetchOne(
            "SELECT a.id, a.appointment_number, a.appointment_date, a.appointment_time,
                    a.appointment_type, a.booking_method, a.status,
                    p.name AS polyclinic_name, p.code AS polyclinic_code,
                    u.full_name AS doctor_name, d.specialization,
                    pt.medical_record_number,
                    q.queue_number, q.status AS queue_status
             FROM appointments a
             INNER JOIN polyclinics p ON a.polyclinic_id = p.id
             INNER JOIN doctors d ON a.doctor_id = d.id
             INNER JOIN users u ON d.user_id = u.id
             INNER JOIN patients pt ON a.patient_id = pt.id
             LEFT JOIN queues q ON q.appointment_id = a.id
             WHERE a.appointment_number = ?
             LIMIT 1",
            [$code]
        );

        return $row ?: null;
    }

    /**
     * Validate inputs and persist online registration (patient + appointment + optional today queue).
     */
    public function createOnlineBooking(array $input): array
    {
        $polyclinicId = (int) ($input['polyclinic_id'] ?? 0);
        $doctorId = (int) ($input['doctor_id'] ?? 0);
        $appointmentDate = trim((string) ($input['appointment_date'] ?? ''));
        $patientMode = ($input['patient_mode'] ?? 'new') === 'existing' ? 'existing' : 'new';

        $doctorRow = Database::fetchOne(
            "SELECT d.id, d.specialization, u.full_name AS doctor_name
             FROM doctors d
             INNER JOIN users u ON d.user_id = u.id
             WHERE d.id = ? AND d.is_active = 1 LIMIT 1",
            [$doctorId]
        );
        if (!$doctorRow) {
            throw new RuntimeException('Dokter yang dipilih tidak tersedia.');
        }

        $polyRow = Database::fetchOne(
            "SELECT id, code, name FROM polyclinics WHERE id = ? AND is_active = 1 LIMIT 1",
            [$polyclinicId]
        );
        if (!$polyRow) {
            throw new RuntimeException('Poliklinik yang dipilih tidak aktif.');
        }

        $dateObj = DateTime::createFromFormat('Y-m-d', $appointmentDate);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $appointmentDate) {
            throw new RuntimeException('Format tanggal kunjungan tidak valid.');
        }
        $todayObj = new DateTime(date('Y-m-d'));
        if ($dateObj < $todayObj) {
            throw new RuntimeException('Tanggal kunjungan tidak boleh di masa lalu.');
        }

        $dayOfWeek = strtolower($dateObj->format('l'));

        $patientModel = new PatientModel();
        Database::beginTransaction();

        try {
            $scheduleRow = Database::fetchOne(
                "SELECT id, start_time, end_time, quota, booking_available
                 FROM doctor_schedules
                 WHERE doctor_id = ? AND polyclinic_id = ? AND day_of_week = ? AND is_active = 1
                   AND (effective_from IS NULL OR effective_from <= ?)
                   AND (effective_to IS NULL OR effective_to >= ?)
                 LIMIT 1 FOR UPDATE",
                [$doctorId, $polyclinicId, $dayOfWeek, $appointmentDate, $appointmentDate]
            );

            if (!$scheduleRow) {
                throw new RuntimeException('Dokter tidak memiliki jadwal praktik aktif di poliklinik pada hari yang dipilih.');
            }
            if (!(bool) $scheduleRow['booking_available']) {
                throw new RuntimeException('Pendaftaran online sedang ditutup untuk jadwal dokter pada hari tersebut.');
            }

            $exceptionRow = Database::fetchOne(
                "SELECT id, reason FROM schedule_exceptions
                 WHERE doctor_id = ? AND exception_date = ? AND exception_type IN ('leave', 'holiday', 'cancelled')
                 LIMIT 1",
                [$doctorId, $appointmentDate]
            );
            if ($exceptionRow) {
                throw new RuntimeException('Dokter berhalangan praktik pada tanggal tersebut' . (!empty($exceptionRow['reason']) ? ' (' . $exceptionRow['reason'] . ')' : '') . '.');
            }

            $appointmentTime = $scheduleRow['start_time'] ?? trim((string) ($input['preferred_time'] ?? '09:00:00'));
            $bookedCount = (int) (Database::fetchOne(
                "SELECT COUNT(*) AS total FROM appointments
                 WHERE doctor_id = ? AND polyclinic_id = ? AND appointment_date = ?
                   AND status NOT IN ('cancelled', 'no_show')",
                [$doctorId, $polyclinicId, $appointmentDate]
            )['total'] ?? 0);
            if ((int) $scheduleRow['quota'] > 0 && $bookedCount >= (int) $scheduleRow['quota']) {
                throw new RuntimeException('Kuota pasien untuk jadwal dokter pada tanggal tersebut sudah penuh.');
            }

            $patientId = null;
            $mrn = '';
            $maskedNik = '-';

            if ($patientMode === 'existing') {
                $mrnInput = strtoupper(trim((string) ($input['medical_record_number'] ?? '')));
                $birthInput = trim((string) ($input['existing_birth_date'] ?? ''));

                if ($mrnInput === '' || $birthInput === '') {
                    throw new RuntimeException('Nomor Rekam Medis dan tanggal lahir wajib diisi untuk pasien lama.');
                }

                $existing = $patientModel->getByMRN($mrnInput);
                if (!$existing || ($existing['birth_date'] ?? '') !== $birthInput) {
                    throw new RuntimeException('Data pasien lama tidak cocok dengan Nomor Rekam Medis dan tanggal lahir yang dimasukkan.');
                }

                $patientId = (int) $existing['id'];
                $mrn = (string) $existing['medical_record_number'];
                $maskedNik = mask_sensitive($existing['nik'] ?? '');
            } else {
                $nik = preg_replace('/\D/', '', (string) ($input['nik'] ?? ''));
                $fullName = trim((string) ($input['full_name'] ?? ''));
                $birthDate = trim((string) ($input['birth_date'] ?? ''));
                $gender = ($input['gender'] ?? '') === 'female' ? 'female' : 'male';
                $phone = trim((string) ($input['phone'] ?? ''));
                $address = trim((string) ($input['address'] ?? ''));
                $insuranceType = in_array($input['insurance_type'] ?? 'umum', ['umum', 'bpjs', 'asuransi_swasta'], true)
                    ? $input['insurance_type']
                    : 'umum';
                $insuranceNumber = trim((string) ($input['insurance_number'] ?? ''));

                if (strlen($nik) !== 16) {
                    throw new RuntimeException('NIK wajib terdiri dari 16 digit angka.');
                }
                if ($fullName === '' || $birthDate === '' || $phone === '') {
                    throw new RuntimeException('Nama lengkap, tanggal lahir, dan nomor telepon wajib diisi.');
                }
                $birthObj = DateTime::createFromFormat('Y-m-d', $birthDate);
                if (!$birthObj || $birthObj->format('Y-m-d') !== $birthDate || $birthObj > $todayObj) {
                    throw new RuntimeException('Tanggal lahir tidak valid.');
                }
                if (!preg_match('/^(\+62|62|0)[0-9]{9,12}$/', $phone)) {
                    throw new RuntimeException('Format nomor HP/WhatsApp tidak valid.');
                }

                $existingByNik = $patientModel->findOne(['nik' => $nik]);
                if ($existingByNik) {
                    if (($existingByNik['birth_date'] ?? '') === $birthDate) {
                        $patientId = (int) $existingByNik['id'];
                        $mrn = (string) $existingByNik['medical_record_number'];
                    } else {
                        throw new RuntimeException('NIK sudah terdaftar dengan data berbeda. Gunakan opsi Pasien Lama dengan Nomor Rekam Medis Anda.');
                    }
                } else {
                    $mrn = generateMRN();
                    $newPatientData = [
                        'medical_record_number' => $mrn,
                        'nik' => $nik,
                        'title' => $gender === 'female' ? 'Ny.' : 'Tn.',
                        'full_name' => $fullName,
                        'birth_date' => $birthDate,
                        'gender' => $gender,
                        'phone' => $phone,
                        'mobile' => $phone,
                        'address' => $address !== '' ? $address : '-',
                        'insurance_type' => $insuranceType,
                        'insurance_number' => $insuranceNumber !== '' ? $insuranceNumber : null,
                        'is_active' => 1,
                        'registration_date' => date('Y-m-d H:i:s'),
                    ];
                    $patientId = (int) $patientModel->create($newPatientData);
                }

                $maskedNik = mask_sensitive($nik);
            }

            $duplicateApt = Database::fetchOne(
                "SELECT id FROM appointments
                 WHERE patient_id = ? AND doctor_id = ? AND appointment_date = ?
                   AND status NOT IN ('cancelled', 'no_show')
                 LIMIT 1",
                [$patientId, $doctorId, $appointmentDate]
            );
            if ($duplicateApt) {
                throw new RuntimeException('Pasien sudah memiliki pendaftaran aktif untuk dokter dan tanggal tersebut.');
            }

            $dateStamp = $dateObj->format('Ymd');
            $seq = getNextSequence("apt_{$dateStamp}");
            $appointmentNumber = sprintf('APT-%s-%04d', $dateStamp, $seq);

            $appointmentId = (int) Database::insert('appointments', [
                'appointment_number' => $appointmentNumber,
                'patient_id' => $patientId,
                'doctor_id' => $doctorId,
                'polyclinic_id' => $polyclinicId,
                'appointment_date' => $appointmentDate,
                'appointment_time' => $appointmentTime,
                'estimated_duration' => 15,
                'appointment_type' => $patientMode === 'existing' ? 'follow_up' : 'new',
                'booking_method' => 'online',
                'status' => 'scheduled',
                'chief_complaint' => trim((string) ($input['chief_complaint'] ?? '')),
                'notes' => 'Pendaftaran online mandiri melalui portal publik rumah sakit.',
                'is_confirmed' => 0,
            ]);

            $queueNumber = null;
            if ($appointmentDate === date('Y-m-d')) {
                $queueNumber = getNextSequence("queue_{$appointmentDate}_poly_{$polyclinicId}");
                $maxQueue = Database::fetchOne(
                    "SELECT COALESCE(MAX(queue_number), 0) AS max_num
                     FROM queues WHERE queue_date = ? AND polyclinic_id = ?",
                    [$appointmentDate, $polyclinicId]
                );
                if ($queueNumber <= (int) ($maxQueue['max_num'] ?? 0)) {
                    $queueNumber = ((int) ($maxQueue['max_num'] ?? 0)) + 1;
                }

                Database::insert('queues', [
                    'queue_date' => $appointmentDate,
                    'queue_number' => $queueNumber,
                    'patient_id' => $patientId,
                    'polyclinic_id' => $polyclinicId,
                    'doctor_id' => $doctorId,
                    'appointment_id' => $appointmentId,
                    'queue_type' => 'appointment',
                    'priority' => 'normal',
                    'status' => 'waiting',
                    'registration_time' => date('Y-m-d H:i:s'),
                    'notes' => 'Antrean dari pendaftaran online ' . $appointmentNumber,
                ]);
            }

            Database::commit();

            return [
                'appointment_number' => $appointmentNumber,
                'medical_record_number' => $mrn,
                'queue_number' => $queueNumber,
                'polyclinic_name' => $polyRow['name'],
                'polyclinic_code' => $polyRow['code'],
                'doctor_name' => $doctorRow['doctor_name'],
                'specialization' => $doctorRow['specialization'],
                'appointment_date' => $appointmentDate,
                'appointment_time' => substr((string) $appointmentTime, 0, 5),
                'masked_nik' => $maskedNik,
            ];
        } catch (Throwable $e) {
            Database::rollback();
            throw $e;
        }
    }
}
