<?php

/**
 * Inpatient Controller
 * Handles Rawat Inap (inpatient admission), Bed Management, and Nursing Notes
 */
class InpatientController extends Controller
{
    private $inpatientModel;

    public function __construct()
    {
        $this->inpatientModel = $this->model('Inpatient');
    }

    public function index()
    {
        $this->requireAuth();
        $this->requirePermission('patients.view');

        $admissions = $this->inpatientModel->getActiveAdmissions();
        $stats = $this->inpatientModel->getInpatientStats();

        $data = [
            'title' => 'Rawat Inap - SIMRS',
            'admissions' => $admissions,
            'stats' => $stats
        ];

        $this->view('inpatient/views/index', $data);
    }

    public function beds()
    {
        $this->requireAuth();
        $this->requirePermission('patients.view');
        
        $beds = $this->inpatientModel->getBedStatus();
        $stats = $this->inpatientModel->getInpatientStats();

        $data = [
            'title' => 'Status Tempat Tidur - SIMRS',
            'beds' => $beds,
            'stats' => $stats
        ];

        $this->view('inpatient/views/beds', $data);
    }

    public function create()
    {
        $this->requireAuth();
        $this->requirePermission('patients.create');

        $patientModel = $this->model('Patient');
        $patients = $patientModel->findAll(['is_active' => 1], 'full_name ASC');

        // Exclude patients who already have an active inpatient admission
        $activeVisits = $this->inpatientModel->getActiveAdmissions();
        $hospitalizedPatientIds = array_column($activeVisits, 'patient_id');
        $availablePatients = [];
        foreach ($patients as $p) {
            if (!in_array($p['id'], $hospitalizedPatientIds)) {
                $availablePatients[] = $p;
            }
        }

        $rooms = Database::fetchAll(
            "SELECT * FROM rooms 
             WHERE type IN ('inpatient', 'icu', 'emergency') 
             AND available_beds > 0 
             AND is_active = 1
             ORDER BY building ASC, floor ASC, name ASC"
        );

        $doctors = Database::fetchAll(
            "SELECT d.id, u.full_name as doctor_name, d.specialization 
             FROM doctors d
             JOIN users u ON d.user_id = u.id
             WHERE d.is_active = 1
             ORDER BY u.full_name ASC"
        );

        $data = [
            'title' => 'Admisi Pasien Rawat Inap Baru - SIMRS',
            'patients' => $availablePatients,
            'rooms' => $rooms,
            'doctors' => $doctors
        ];

        $this->view('inpatient/views/create', $data);
    }

    public function store()
    {
        $this->requireAuth();
        $this->requirePermission('patients.create');

        if (!isPost()) {
            $this->redirect('inpatient/create');
        }

        $this->requireCsrf();

        $input = [
            'patient_id' => $this->post('patient_id'),
            'room_id' => $this->post('room_id'),
            'doctor_id' => $this->post('doctor_id'),
            'chief_complaint' => $this->post('chief_complaint'),
            'notes' => $this->post('notes')
        ];

        $errors = $this->validate($input, [
            'patient_id' => 'required',
            'room_id' => 'required',
            'doctor_id' => 'required',
            'chief_complaint' => 'required'
        ]);

        if (!empty($errors)) {
            flashOld($input);
            $this->setFlash('error', 'Data tidak valid: ' . implode(', ', $errors));
            $this->redirect('inpatient/create');
        }

        $input['created_by'] = Auth::id();

        try {
            $visitId = $this->inpatientModel->admitPatient($input);

            $this->logAudit(
                'admit',
                'inpatient',
                'patient_visits',
                $visitId,
                'Pasien didaftarkan rawat inap, Visit ID: ' . $visitId
            );

            clearOld();
            $this->setFlash('success', 'Pasien berhasil didaftarkan masuk rawat inap');
            $this->redirect('inpatient/detail/' . $visitId);
        } catch (Exception $e) {
            error_log("Inpatient store error: " . $e->getMessage());
            flashOld($input);
            $this->setFlash('error', 'Gagal menyimpan data rawat inap: ' . $e->getMessage());
            $this->redirect('inpatient/create');
        }
    }

    public function detail($id)
    {
        $this->requireAuth();
        $this->requirePermission('patients.view_detail');
        if (!$this->hasPermission('medical_records.view') && !$this->hasPermission('medical_records.create')) {
            $this->denyForbidden();
        }

        $admission = $this->inpatientModel->getAdmissionDetail($id);

        if (!$admission) {
            $this->setFlash('error', 'Data rawat inap tidak ditemukan');
            $this->redirect('inpatient');
        }

        $medicalRecords = Database::fetchAll(
            "SELECT mr.*, COALESCE(ud.full_name, u.full_name, 'Dokter') as doctor_name
             FROM medical_records mr
             LEFT JOIN doctors d ON mr.doctor_id = d.id
             LEFT JOIN users ud ON d.user_id = ud.id
             LEFT JOIN users u ON mr.created_by = u.id
             WHERE mr.visit_id = ?
             ORDER BY mr.created_at DESC",
            [$id]
        );

        $vitalSigns = Database::fetchAll(
            "SELECT vs.*, u.full_name as nurse_name
             FROM vital_signs vs
             LEFT JOIN users u ON vs.measured_by = u.id
             WHERE vs.visit_id = ?
             ORDER BY vs.measured_at DESC",
            [$id]
        );

        $nursingNotes = $this->inpatientModel->getNursingNotes($id);
        $availableRooms = Database::fetchAll(
            "SELECT id, code, name, type, available_beds, capacity
             FROM rooms
             WHERE is_active = 1 AND type IN ('inpatient', 'icu', 'emergency') AND available_beds > 0 AND id != ?
             ORDER BY name ASC",
            [(int) ($admission['room_id'] ?? 0)]
        );
        $bedTransfers = Database::fetchAll(
            "SELECT bt.*, rf.name AS from_room_name, rt.name AS to_room_name, u.full_name AS transferred_by_name
             FROM bed_transfers bt
             LEFT JOIN rooms rf ON bt.from_room_id = rf.id
             JOIN rooms rt ON bt.to_room_id = rt.id
             LEFT JOIN users u ON bt.transferred_by = u.id
             WHERE bt.visit_id = ?
             ORDER BY bt.transferred_at DESC",
            [$id]
        );
        $dischargeSummary = Database::fetchOne(
            "SELECT ds.*, u.full_name AS created_by_name
             FROM discharge_summaries ds
             LEFT JOIN users u ON ds.created_by = u.id
             WHERE ds.visit_id = ? LIMIT 1",
            [$id]
        );

        $data = [
            'title' => 'Detail Rawat Inap - SIMRS',
            'admission' => $admission,
            'medicalRecords' => $medicalRecords,
            'vitalSigns' => $vitalSigns,
            'nursingNotes' => $nursingNotes,
            'availableRooms' => $availableRooms,
            'bedTransfers' => $bedTransfers,
            'dischargeSummary' => $dischargeSummary
        ];

        $this->view('inpatient/views/detail', $data);
    }

    public function storeNursingNote()
    {
        $this->requireAuth();
        $this->requirePermission('medical_records.create');

        if (!isPost()) {
            $this->redirect('inpatient');
        }

        $this->requireCsrf();

        $visitId = (int) $this->post('visit_id');
        $visit = Database::fetchOne(
            "SELECT id, patient_id, visit_type, visit_status FROM patient_visits WHERE id = ?",
            [$visitId]
        );
        if (!$visit || $visit['visit_type'] !== 'inpatient') {
            $this->setFlash('error', 'Kunjungan rawat inap tidak ditemukan.');
            $this->redirect('inpatient');
        }
        $patientId = (int) $visit['patient_id'];

        $input = [
            'visit_id' => $visitId,
            'patient_id' => $patientId,
            'nurse_id' => Auth::id(),
            'subjective' => $this->post('subjective'),
            'objective' => $this->post('objective'),
            'assessment' => $this->post('assessment'),
            'plan' => $this->post('plan'),
            'intervention' => $this->post('intervention'),
            'evaluation' => $this->post('evaluation'),
            'note_date' => date('Y-m-d H:i:s')
        ];

        try {
            $this->inpatientModel->saveNursingNote($input);

            $this->logAudit(
                'create_nursing_note',
                'inpatient',
                'nursing_notes',
                $visitId,
                'Catatan asuhan keperawatan baru ditambahkan untuk Visit ID: ' . $visitId
            );

            $bp_sys = $this->post('bp_systolic');
            $bp_dia = $this->post('bp_diastolic');
            $temp = $this->post('temperature');
            $pulse = $this->post('pulse');

            if (!empty($bp_sys) || !empty($temp) || !empty($pulse)) {
                Database::insert('vital_signs', [
                    'patient_id' => $patientId,
                    'visit_id' => $visitId,
                    'measured_at' => date('Y-m-d H:i:s'),
                    'measured_by' => Auth::id(),
                    'blood_pressure_systolic' => $bp_sys ? intval($bp_sys) : null,
                    'blood_pressure_diastolic' => $bp_dia ? intval($bp_dia) : null,
                    'temperature' => $temp ? floatval($temp) : null,
                    'heart_rate' => $pulse ? intval($pulse) : null
                ]);
            }

            $this->setFlash('success', 'Catatan keperawatan berhasil disimpan');
        } catch (Exception $e) {
            error_log("Save nursing note error: " . $e->getMessage());
            $this->setFlash('error', 'Gagal menyimpan catatan keperawatan');
        }

        $this->redirect('inpatient/detail/' . $visitId);
    }

    public function discharge($id)
    {
        $this->requireAuth();
        if (!$this->hasPermission('patients.edit') && !Auth::hasRole('doctor')) {
            $this->denyForbidden();
        }

        if (!isPost()) {
            $this->redirect('inpatient/detail/' . $id);
        }

        $this->requireCsrf();

        $notes = $this->post('discharge_notes', 'Pulang atas instruksi dokter');

        try {
            $this->inpatientModel->dischargePatient($id, $notes);

            $this->logAudit(
                'discharge',
                'inpatient',
                'patient_visits',
                $id,
                'Pasien rawat inap dipulangkan (Discharged), Visit ID: ' . $id
            );

            $this->setFlash('success', 'Pasien berhasil dipulangkan dan tempat tidur dikosongkan.');
        } catch (Exception $e) {
            error_log("Inpatient discharge error: " . $e->getMessage());
            $this->setFlash('error', 'Gagal memulangkan pasien: ' . $e->getMessage());
        }

        $this->redirect('inpatient');
    }

    public function transferBed($id)
    {
        $this->requireAuth();
        if (!$this->hasPermission('inpatient.admit') && !$this->hasPermission('patients.edit') && !Auth::hasRole('nurse')) {
            $this->denyForbidden();
        }
        if (!isPost()) {
            $this->redirect('inpatient/detail/' . (int) $id);
        }
        $this->requireCsrf();

        $toRoomId = (int) $this->post('to_room_id', 0);
        $reason = trim((string) $this->post('transfer_reason', ''));
        if ($toRoomId <= 0 || $reason === '') {
            $this->setFlash('error', 'Kamar tujuan dan alasan pindah kamar wajib diisi.');
            $this->redirect('inpatient/detail/' . (int) $id);
        }

        try {
            $this->inpatientModel->transferBed((int) $id, $toRoomId, $reason, Auth::id());
            $this->logAudit('transfer_bed', 'inpatient', 'bed_transfers', (int) $id, "Pindah kamar ke Room ID {$toRoomId}: {$reason}");
            $this->setFlash('success', 'Pasien berhasil dipindahkan ke kamar baru.');
        } catch (Exception $e) {
            $this->setFlash('error', 'Gagal memindahkan kamar: ' . $e->getMessage());
        }

        $this->redirect('inpatient/detail/' . (int) $id);
    }

    public function storeDischargeSummary($id)
    {
        $this->requireAuth();
        if (!$this->hasPermission('inpatient.discharge') && !$this->hasPermission('medical_records.edit') && !Auth::hasRole('doctor')) {
            $this->denyForbidden();
        }
        if (!isPost()) {
            $this->redirect('inpatient/detail/' . (int) $id);
        }
        $this->requireCsrf();

        $id = (int) $id;
        $admission = Database::fetchOne("SELECT id, patient_id, doctor_id FROM patient_visits WHERE id = ? AND visit_type = 'inpatient'", [$id]);
        if (!$admission) {
            $this->setFlash('error', 'Admisi rawat inap tidak ditemukan.');
            $this->redirect('inpatient');
        }

        $admDiag = trim((string) $this->post('admission_diagnosis', ''));
        $disDiag = trim((string) $this->post('discharge_diagnosis', ''));
        $icdCode = trim((string) $this->post('icd10_discharge_code', ''));
        $condition = (string) $this->post('discharge_condition', 'membaik');
        if ($admDiag === '' || $disDiag === '') {
            $this->setFlash('error', 'Diagnosa masuk dan diagnosa pulang wajib diisi pada Resume Medis.');
            $this->redirect('inpatient/detail/' . $id);
        }
        if (!in_array($condition, ['sembuh', 'membaik', 'belum_sembuh', 'aps', 'dirujuk', 'meninggal'], true)) {
            $condition = 'membaik';
        }

        $payload = [
            'visit_id' => $id,
            'patient_id' => $admission['patient_id'],
            'admission_diagnosis' => $admDiag,
            'discharge_diagnosis' => $disDiag,
            'icd10_discharge_code' => $icdCode !== '' ? $icdCode : null,
            'procedures_performed' => trim((string) $this->post('procedures_performed', '')) ?: null,
            'hospital_course' => trim((string) $this->post('hospital_course', '')) ?: null,
            'discharge_condition' => $condition,
            'take_home_medications' => trim((string) $this->post('take_home_medications', '')) ?: null,
            'follow_up_instructions' => trim((string) $this->post('follow_up_instructions', '')) ?: null,
            'follow_up_date' => $this->post('follow_up_date') ?: null,
            'doctor_id' => $admission['doctor_id'],
            'created_by' => Auth::id(),
        ];

        try {
            $existing = Database::fetchOne("SELECT id FROM discharge_summaries WHERE visit_id = ?", [$id]);
            if ($existing) {
                Database::update('discharge_summaries', $payload, ['id' => $existing['id']]);
            } else {
                Database::insert('discharge_summaries', $payload);
            }
            $this->logAudit('save_discharge_summary', 'inpatient', 'discharge_summaries', $id, "Menyimpan Resume Medis rawat inap Visit #{$id}");
            $this->setFlash('success', 'Resume Medis pasien berhasil disimpan.');
        } catch (Exception $e) {
            $this->setFlash('error', 'Gagal menyimpan Resume Medis: ' . $e->getMessage());
        }

        $this->redirect('inpatient/detail/' . $id);
    }
}
