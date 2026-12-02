<?php

/**
 * Emergency (IGD) & Triage Controller
 * Handles ATS/ESI triage, unknown "Mr. X" emergency intake, and IGD disposition.
 */
class EmergencyController extends Controller
{
    public function __construct()
    {
        $this->requireAuth();
    }

    private function requireEmergencyAccess()
    {
        if (
            $this->isPatientOnlyUser()
            || (!$this->hasPermission('emergency.triage') && !$this->hasPermission('patients.view'))
        ) {
            $this->denyForbidden();
        }
    }

    public function index()
    {
        $this->requireEmergencyAccess();

        $triages = Database::fetchAll(
            "SELECT et.*, pv.visit_number, pv.visit_status,
                    p.medical_record_number, p.full_name AS patient_name, p.gender, p.birth_date,
                    u.full_name AS triaged_by_name, ud.full_name AS doctor_name
             FROM emergency_triages et
             JOIN patient_visits pv ON et.visit_id = pv.id
             JOIN patients p ON et.patient_id = p.id
             LEFT JOIN users u ON et.triaged_by = u.id
             LEFT JOIN doctors d ON pv.doctor_id = d.id
             LEFT JOIN users ud ON d.user_id = ud.id
             ORDER BY (et.disposition = 'in_igd') DESC,
                      FIELD(et.triage_level, 'red', 'yellow', 'green', 'black'),
                      et.triaged_at DESC
             LIMIT 100"
        );

        $counts = ['red' => 0, 'yellow' => 0, 'green' => 0, 'black' => 0];
        foreach ($triages as $row) {
            if (($row['disposition'] ?? '') === 'in_igd' && isset($counts[$row['triage_level']])) {
                $counts[$row['triage_level']]++;
            }
        }

        $this->view('emergency/views/index', [
            'title' => 'IGD & Triase Gawat Darurat - SIMRS',
            'triages' => $triages,
            'counts' => $counts,
        ]);
    }

    public function triage()
    {
        if (
            $this->isPatientOnlyUser()
            || (!$this->hasPermission('emergency.triage') && !$this->hasPermission('patients.create'))
        ) {
            $this->denyForbidden();
        }

        $patients = Database::fetchAll(
            "SELECT id, medical_record_number, full_name, gender, birth_date
             FROM patients WHERE is_active = 1 ORDER BY full_name ASC LIMIT 200"
        );

        $doctors = Database::fetchAll(
            "SELECT d.id, u.full_name AS doctor_name, d.specialization
             FROM doctors d
             LEFT JOIN users u ON d.user_id = u.id
             WHERE d.is_active = 1
             ORDER BY u.full_name ASC"
        );

        $this->view('emergency/views/triage', [
            'title' => 'Registrasi Triase IGD - SIMRS',
            'patients' => $patients,
            'doctors' => $doctors,
        ]);
    }

    public function storeTriage()
    {
        if (
            $this->isPatientOnlyUser()
            || (!$this->hasPermission('emergency.triage') && !$this->hasPermission('patients.create'))
        ) {
            $this->denyForbidden();
        }

        if (!isPost()) {
            $this->redirect('emergency/triage');
        }
        $this->requireCsrf();

        $isUnknown = (int) $this->post('is_unknown_patient', 0) === 1;
        $patientId = (int) $this->post('patient_id', 0);
        $doctorId = $this->post('doctor_id') ? (int) $this->post('doctor_id') : null;
        $triageLevel = (string) $this->post('triage_level', 'yellow');
        $arrivalMode = (string) $this->post('arrival_mode', 'walk_in');
        $chiefComplaint = trim((string) $this->post('chief_complaint', ''));

        if (!in_array($triageLevel, ['red', 'yellow', 'green', 'black'], true)) {
            $triageLevel = 'yellow';
        }
        if (!in_array($arrivalMode, ['walk_in', 'ambulance', 'police', 'referral'], true)) {
            $arrivalMode = 'walk_in';
        }
        if ($chiefComplaint === '') {
            $this->setFlash('error', 'Keluhan utama IGD wajib diisi.');
            $this->redirect('emergency/triage');
        }
        if (!$isUnknown && $patientId <= 0) {
            $this->setFlash('error', 'Pilih pasien terdaftar atau centang Mode Pasien Tidak Dikenal (Mr./Mrs. X).');
            $this->redirect('emergency/triage');
        }

        $gcsE = max(1, min(4, (int) $this->post('gcs_eye', 4)));
        $gcsV = max(1, min(5, (int) $this->post('gcs_verbal', 5)));
        $gcsM = max(1, min(6, (int) $this->post('gcs_motor', 6)));
        $gcsTotal = $gcsE + $gcsV + $gcsM;

        $systolic = $this->post('systolic') !== '' ? (int) $this->post('systolic') : null;
        $diastolic = $this->post('diastolic') !== '' ? (int) $this->post('diastolic') : null;
        $heartRate = $this->post('heart_rate') !== '' ? (int) $this->post('heart_rate') : null;
        $respRate = $this->post('respiratory_rate') !== '' ? (int) $this->post('respiratory_rate') : null;
        $temperature = $this->post('temperature') !== '' ? (float) $this->post('temperature') : null;
        $spo2 = $this->post('oxygen_saturation') !== '' ? (int) $this->post('oxygen_saturation') : null;
        $painScale = $this->post('pain_scale') !== '' ? (int) $this->post('pain_scale') : null;

        try {
            Database::beginTransaction();

            if ($isUnknown) {
                $mrn = generateMRN();
                $unknownGender = $this->post('unknown_gender') === 'female' ? 'female' : 'male';
                $unknownLabel = trim((string) $this->post('unknown_name', ''));
                if ($unknownLabel === '') {
                    $unknownLabel = ($unknownGender === 'female' ? 'Mrs. X' : 'Mr. X') . ' (' . date('d/m H:i') . ')';
                }

                $patientId = (int) Database::insert('patients', [
                    'medical_record_number' => $mrn,
                    'title' => $unknownGender === 'female' ? 'Ny.' : 'Tn.',
                    'full_name' => $unknownLabel,
                    'birth_date' => '1990-01-01',
                    'gender' => $unknownGender,
                    'address' => 'Identitas belum diketahui (Masuk via IGD)',
                    'insurance_type' => 'umum',
                    'is_active' => 1,
                    'registration_date' => date('Y-m-d H:i:s'),
                    'created_by' => Auth::id(),
                ]);
            }

            $visitNumber = generateDocumentNumber('IGD', 'patient_visits', 'visit_number');
            $visitId = (int) Database::insert('patient_visits', [
                'visit_number' => $visitNumber,
                'patient_id' => $patientId,
                'visit_type' => 'emergency',
                'visit_date' => date('Y-m-d H:i:s'),
                'doctor_id' => $doctorId,
                'chief_complaint' => $chiefComplaint,
                'payment_method' => 'cash',
                'visit_status' => 'ongoing',
                'created_by' => Auth::id(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $triageNumber = generateDocumentNumber('TRI', 'emergency_triages', 'triage_number');
            $triageId = (int) Database::insert('emergency_triages', [
                'triage_number' => $triageNumber,
                'visit_id' => $visitId,
                'patient_id' => $patientId,
                'triage_level' => $triageLevel,
                'arrival_mode' => $arrivalMode,
                'is_unknown_patient' => $isUnknown ? 1 : 0,
                'chief_complaint' => $chiefComplaint,
                'airway_status' => trim((string) $this->post('airway_status', 'Clear')),
                'breathing_status' => trim((string) $this->post('breathing_status', 'Spontan')),
                'circulation_status' => trim((string) $this->post('circulation_status', 'Stabil')),
                'gcs_eye' => $gcsE,
                'gcs_verbal' => $gcsV,
                'gcs_motor' => $gcsM,
                'gcs_total' => $gcsTotal,
                'systolic' => $systolic,
                'diastolic' => $diastolic,
                'heart_rate' => $heartRate,
                'respiratory_rate' => $respRate,
                'temperature' => $temperature,
                'oxygen_saturation' => $spo2,
                'pain_scale' => $painScale,
                'disposition' => 'in_igd',
                'triage_notes' => trim((string) $this->post('triage_notes', '')),
                'triaged_by' => Auth::id(),
                'triaged_at' => date('Y-m-d H:i:s'),
            ]);

            Database::insert('vital_signs', [
                'patient_id' => $patientId,
                'visit_id' => $visitId,
                'measured_by' => Auth::id(),
                'blood_pressure_systolic' => $systolic,
                'blood_pressure_diastolic' => $diastolic,
                'heart_rate' => $heartRate,
                'respiratory_rate' => $respRate,
                'temperature' => $temperature,
                'oxygen_saturation' => $spo2,
                'pain_scale' => $painScale,
                'notes' => "Triase IGD {$triageNumber} (GCS {$gcsTotal}, Level " . strtoupper($triageLevel) . ')',
                'measured_at' => date('Y-m-d H:i:s'),
            ]);

            BillingService::getOrCreateVisitInvoice($visitId, Auth::id());

            Database::commit();
            $this->logAudit('create', 'emergency', 'emergency_triages', $triageId, "Triase IGD {$triageNumber} level " . strtoupper($triageLevel));
            $this->setFlash('success', "Pasien berhasil masuk IGD ({$triageNumber}). Siap diperiksa dokter / RME.");
            $this->redirect('emergency');
        } catch (Exception $e) {
            if (Database::getConnection()->inTransaction()) {
                Database::rollback();
            }
            error_log("Emergency storeTriage error: " . $e->getMessage());
            $this->setFlash('error', 'Gagal menyimpan triase IGD: ' . $e->getMessage());
            $this->redirect('emergency/triage');
        }
    }

    public function updateDisposition($id)
    {
        $this->requireEmergencyAccess();
        if (!isPost()) {
            $this->redirect('emergency');
        }
        $this->requireCsrf();

        $disposition = (string) $this->post('disposition', '');
        $allowed = ['in_igd', 'admitted_inpatient', 'discharged', 'referred', 'deceased'];
        if (!in_array($disposition, $allowed, true)) {
            $this->setFlash('error', 'Disposisi IGD tidak valid.');
            $this->redirect('emergency');
        }

        $triage = Database::fetchOne("SELECT * FROM emergency_triages WHERE id = ?", [(int) $id]);
        if (!$triage) {
            $this->setFlash('error', 'Data triase tidak ditemukan.');
            $this->redirect('emergency');
        }

        try {
            Database::beginTransaction();
            Database::update('emergency_triages', ['disposition' => $disposition], ['id' => (int) $id]);

            if (in_array($disposition, ['discharged', 'referred', 'deceased'], true)) {
                Database::update('patient_visits', [
                    'visit_status' => 'completed',
                    'discharge_date' => date('Y-m-d H:i:s'),
                ], ['id' => $triage['visit_id']]);
            }

            Database::commit();
            $this->logAudit('update', 'emergency', 'emergency_triages', (int) $id, "Update disposisi IGD menjadi: {$disposition}");
            $this->setFlash('success', 'Disposisi pasien IGD berhasil diperbarui.');

            if ($disposition === 'admitted_inpatient') {
                $this->redirect('inpatient/create?patient_id=' . (int) $triage['patient_id']);
            }
        } catch (Exception $e) {
            if (Database::getConnection()->inTransaction()) {
                Database::rollback();
            }
            $this->setFlash('error', 'Gagal memperbarui disposisi IGD.');
        }

        $this->redirect('emergency');
    }
}
