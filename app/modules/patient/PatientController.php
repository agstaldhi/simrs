<?php

/**
 * Patient Controller
 * 
 * Handles patient management (CRUD operations)
 */

class PatientController extends Controller
{
    protected $patientModel;

    public function __construct()
    {
        $this->patientModel = $this->model('Patient');
    }

    public function index()
    {
        $this->requireAuth();
        $this->requirePermission('patients.view');

        $search = $this->get('search', '');
        $page = $this->get('page', 1);
        $perPage = 20;

        if (!empty($search)) {
            $patients = $this->patientModel->search($search, $page, $perPage);
        } else {
            $patients = $this->patientModel->paginate($page, $perPage, ['is_active' => 1], 'created_at DESC');
        }

        $data = [
            'title' => 'Daftar Pasien - SIMRS',
            'patients' => $patients,
            'search' => $search
        ];

        $this->view('patient/views/index', $data);
    }

    public function create()
    {
        $this->requireAuth();
        $this->requirePermission('patients.create');

        $data = [
            'title' => 'Daftar Pasien Baru - SIMRS'
        ];

        $this->view('patient/views/create', $data);
    }

    public function store()
    {
        $this->requireAuth();
        $this->requirePermission('patients.create');

        if (!isPost()) {
            $this->redirect('patient/create');
        }

        $this->requireCsrf();

        $input = [
            'nik' => $this->post('nik'),
            'title' => $this->post('title'),
            'full_name' => $this->post('full_name'),
            'birth_place' => $this->post('birth_place'),
            'birth_date' => $this->post('birth_date'),
            'gender' => $this->post('gender'),
            'blood_type' => $this->post('blood_type', 'unknown'),
            'religion' => $this->post('religion', 'islam'),
            'education' => $this->post('education', 'sma'),
            'marital_status' => $this->post('marital_status', 'belum_kawin'),
            'occupation' => $this->post('occupation'),
            'address' => $this->post('address'),
            'rt' => $this->post('rt'),
            'rw' => $this->post('rw'),
            'kelurahan' => $this->post('kelurahan'),
            'kecamatan' => $this->post('kecamatan'),
            'city' => $this->post('city'),
            'province' => $this->post('province'),
            'postal_code' => $this->post('postal_code'),
            'phone' => $this->post('phone'),
            'mobile' => $this->post('mobile'),
            'email' => $this->post('email'),
            'emergency_contact_name' => $this->post('emergency_contact_name'),
            'emergency_contact_relation' => $this->post('emergency_contact_relation'),
            'emergency_contact_phone' => $this->post('emergency_contact_phone'),
            'insurance_type' => $this->post('insurance_type', 'umum'),
            'insurance_number' => $this->post('insurance_number')
        ];

        $errors = $this->validate($input, [
            'title' => 'required|in:Tn.,Ny.,An.,Nn.',
            'full_name' => 'required|min:3',
            'birth_date' => 'required|date',
            'gender' => 'required|in:male,female',
            'education' => 'in:tidak_sekolah,sd,smp,sma,diploma,sarjana,magister,doktor',
            'insurance_type' => 'in:bpjs,asuransi_swasta,umum',
            'mobile' => 'required|phone',
        ]);

        if (!empty($input['email']) && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid';
        }

        if (!empty($input['nik'])) {
            if (!Validator::validateNik($input['nik'])) {
                $errors['nik'] = 'NIK harus terdiri dari 16 digit angka';
            } elseif ($this->patientModel->exists(['nik' => $input['nik']])) {
                $errors['nik'] = 'NIK sudah terdaftar';
            }
        }

        if (!empty($errors)) {
            flashOld($input);
            $this->setFlash('error', 'Data tidak valid: ' . implode(', ', $errors));
            $this->redirect('patient/create');
        }

        $input['medical_record_number'] = generateMRN();
        $input['registration_date'] = date('Y-m-d H:i:s');
        $input['created_by'] = Auth::id();

        try {
            $patientId = $this->patientModel->create($input);

            // SatuSehat Bridging Trigger (Non-blocking: will not fail patient registration if disabled or fails)
            if (!empty($input['nik'])) {
                try {
                    $satuSehat = new SatuSehatService();
                    $satusehatId = $satuSehat->getPatientIdByNik($input['nik']);
                    if ($satusehatId) {
                        try {
                            // Update patient record with SatuSehat ID (fails gracefully if DB migration is not run yet)
                            $this->patientModel->update($patientId, ['satusehat_id' => $satusehatId]);
                            
                            $this->logAudit(
                                'bridge_satusehat',
                                'patient',
                                'patients',
                                $patientId,
                                'SatuSehat ID bridged: ' . $satusehatId
                            );
                        } catch (Exception $dbEx) {
                            // Column might not exist yet, log and proceed
                            error_log("SatuSehat DB update ignored (column 'satusehat_id' may not exist yet): " . $dbEx->getMessage());
                        }
                    }
                } catch (Exception $sse) {
                    error_log("SatuSehat Bridging Exception for Patient ID " . $patientId . ": " . $sse->getMessage());
                }
            }

            $this->logAudit(
                'create',
                'patient',
                'patients',
                $patientId,
                'Daftar pasien baru: ' . $input['full_name']
            );

            clearOld();
            $this->setFlash('success', 'Pasien berhasil didaftarkan dengan No. RM: ' . $input['medical_record_number']);
            $this->redirect('patient/detail/' . $patientId);
        } catch (Exception $e) {
            error_log("Patient create error: " . $e->getMessage());
            flashOld($input);
            $this->setFlash('error', 'Gagal menyimpan data pasien');
            $this->redirect('patient/create');
        }
    }

    public function detail($id)
    {
        $this->requireAuth();
        $this->requirePermission('patients.view_detail');

        $patient = $this->patientModel->find($id);

        if (!$patient) {
            $this->setFlash('error', 'Pasien tidak ditemukan');
            $this->redirect('patient');
        }

        $visits = Database::fetchAll(
            "SELECT pv.*, d.employee_number, u.full_name as doctor_name, p.name as polyclinic_name
             FROM patient_visits pv
             LEFT JOIN doctors d ON pv.doctor_id = d.id
             LEFT JOIN users u ON d.user_id = u.id
             LEFT JOIN polyclinics p ON pv.polyclinic_id = p.id
             WHERE pv.patient_id = ?
             ORDER BY pv.visit_date DESC
             LIMIT 10",
            [$id]
        );

        $allergies = Database::fetchAll(
            "SELECT * FROM allergies WHERE patient_id = ? AND is_active = 1",
            [$id]
        );

        $data = [
            'title' => 'Detail Pasien - SIMRS',
            'patient' => $patient,
            'visits' => $visits,
            'allergies' => $allergies,
            'age' => calculateAge($patient['birth_date'])
        ];

        $this->view('patient/views/detail', $data);
    }

    public function edit($id)
    {
        $this->requireAuth();
        $this->requirePermission('patients.edit');

        $patient = $this->patientModel->find($id);

        if (!$patient) {
            $this->setFlash('error', 'Pasien tidak ditemukan');
            $this->redirect('patient');
        }

        $data = [
            'title' => 'Edit Data Pasien - SIMRS',
            'patient' => $patient
        ];

        $this->view('patient/views/edit', $data);
    }

    public function update($id)
    {
        $this->requireAuth();
        $this->requirePermission('patients.edit');

        if (!isPost()) {
            $this->redirect('patient/edit/' . $id);
        }

        $this->requireCsrf();

        $patient = $this->patientModel->find($id);

        if (!$patient) {
            $this->setFlash('error', 'Pasien tidak ditemukan');
            $this->redirect('patient');
        }

        $input = [
            'nik' => $this->post('nik'),
            'title' => $this->post('title'),
            'full_name' => $this->post('full_name'),
            'birth_place' => $this->post('birth_place'),
            'birth_date' => $this->post('birth_date'),
            'gender' => $this->post('gender'),
            'blood_type' => $this->post('blood_type'),
            'religion' => $this->post('religion'),
            'education' => $this->post('education'),
            'marital_status' => $this->post('marital_status'),
            'occupation' => $this->post('occupation'),
            'address' => $this->post('address'),
            'rt' => $this->post('rt'),
            'rw' => $this->post('rw'),
            'kelurahan' => $this->post('kelurahan'),
            'kecamatan' => $this->post('kecamatan'),
            'city' => $this->post('city'),
            'province' => $this->post('province'),
            'postal_code' => $this->post('postal_code'),
            'phone' => $this->post('phone'),
            'mobile' => $this->post('mobile'),
            'email' => $this->post('email'),
            'emergency_contact_name' => $this->post('emergency_contact_name'),
            'emergency_contact_relation' => $this->post('emergency_contact_relation'),
            'emergency_contact_phone' => $this->post('emergency_contact_phone'),
            'insurance_type' => $this->post('insurance_type'),
            'insurance_number' => $this->post('insurance_number')
        ];

        $errors = $this->validate($input, [
            'title' => 'required|in:Tn.,Ny.,An.,Nn.',
            'full_name' => 'required|min:3',
            'birth_date' => 'required|date',
            'gender' => 'required|in:male,female',
            'education' => 'in:tidak_sekolah,sd,smp,sma,diploma,sarjana,magister,doktor',
            'insurance_type' => 'in:bpjs,asuransi_swasta,umum',
            'mobile' => 'required|phone'
        ]);

        if (!empty($input['email']) && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid';
        }

        if (!empty($input['nik'])) {
            if (!Validator::validateNik($input['nik'])) {
                $errors['nik'] = 'NIK harus terdiri dari 16 digit angka';
            } elseif ($input['nik'] !== ($patient['nik'] ?? '') && $this->patientModel->exists(['nik' => $input['nik']])) {
                $errors['nik'] = 'NIK sudah digunakan';
            }
        }

        if (!empty($errors)) {
            flashOld($input);
            $this->setFlash('error', 'Data tidak valid: ' . implode(', ', $errors));
            $this->redirect('patient/edit/' . $id);
        }

        $input['updated_by'] = Auth::id();

        try {
            $this->patientModel->update($id, $input);

            $this->logAudit(
                'update',
                'patient',
                'patients',
                $id,
                'Update data pasien: ' . $input['full_name']
            );

            clearOld();
            $this->setFlash('success', 'Data pasien berhasil diupdate');
            $this->redirect('patient/detail/' . $id);
        } catch (Exception $e) {
            error_log("Patient update error: " . $e->getMessage());
            flashOld($input);
            $this->setFlash('error', 'Gagal mengupdate data pasien');
            $this->redirect('patient/edit/' . $id);
        }
    }

    public function delete($id)
    {
        $this->requireAuth();
        $this->requirePermission('patients.delete');

        if (!isPost()) {
            $this->json(['success' => false, 'message' => 'Invalid request'], 400);
        }

        $this->requireCsrf();

        $patient = $this->patientModel->find($id);

        if (!$patient) {
            $this->json(['success' => false, 'message' => 'Pasien tidak ditemukan'], 404);
        }

        try {
            $this->patientModel->softDelete($id);

            $this->logAudit(
                'delete',
                'patient',
                'patients',
                $id,
                'Hapus pasien: ' . $patient['full_name']
            );

            $this->json(['success' => true, 'message' => 'Pasien berhasil dihapus']);
        } catch (Exception $e) {
            error_log("Patient delete error: " . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Gagal menghapus pasien'], 500);
        }
    }

    public function search()
    {
        $this->requireAuth();
        $this->requirePermission('patients.view');

        $query = $this->get('q', '');

        if (empty($query)) {
            $this->json(['success' => false, 'data' => []]);
        }

        $results = $this->patientModel->search($query, 1, 10);

        $this->json([
            'success' => true,
            'data' => $results['data']
        ]);
    }

    public function storeAllergy($patientId)
    {
        $this->requireAuth();
        if (!$this->hasPermission('patients.edit') && !$this->hasPermission('medical_records.create')) {
            $this->denyForbidden();
        }
        if (!isPost()) {
            $this->redirect('patient/detail/' . (int) $patientId);
        }
        $this->requireCsrf();

        $patientId = (int) $patientId;
        $allergen = trim((string) $this->post('allergen', ''));
        $type = (string) $this->post('allergy_type', 'drug');
        $severity = (string) $this->post('severity', 'mild');
        $reaction = trim((string) $this->post('reaction', ''));

        if ($allergen === '' || !in_array($type, ['drug', 'food', 'environmental', 'other'], true)) {
            $this->setFlash('error', 'Nama zat alergen dan tipe alergi wajib valid.');
            $this->redirect('patient/detail/' . $patientId);
        }
        if (!in_array($severity, ['mild', 'moderate', 'severe'], true)) {
            $severity = 'mild';
        }

        Database::insert('allergies', [
            'patient_id' => $patientId,
            'allergen' => $allergen,
            'allergy_type' => $type,
            'severity' => $severity,
            'reaction' => $reaction !== '' ? $reaction : null,
            'noted_date' => date('Y-m-d'),
            'is_active' => 1,
            'created_by' => Auth::id(),
        ]);

        $this->logAudit('create', 'patient', 'allergies', $patientId, "Menambahkan alergi '{$allergen}' ({$type}/{$severity}) untuk pasien #{$patientId}");
        $this->setFlash('success', 'Data alergi pasien berhasil ditambahkan.');
        $this->redirect('patient/detail/' . $patientId);
    }

    public function deactivateAllergy($id)
    {
        $this->requireAuth();
        if (!$this->hasPermission('patients.edit') && !$this->hasPermission('medical_records.create')) {
            $this->denyForbidden();
        }
        if (!isPost()) {
            $this->redirect('patient');
        }
        $this->requireCsrf();

        $patientId = (int) $this->post('patient_id', 0);
        Database::update('allergies', ['is_active' => 0], ['id' => (int) $id]);
        $this->logAudit('update', 'patient', 'allergies', (int) $id, 'Menonaktifkan riwayat alergi pasien');
        $this->setFlash('success', 'Data alergi dinonaktifkan.');
        $this->redirect($patientId > 0 ? 'patient/detail/' . $patientId : 'patient');
    }
}
