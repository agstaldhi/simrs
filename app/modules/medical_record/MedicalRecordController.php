<?php

/**
 * Medical Record Controller
 * 
 * Handles patient clinical records, vital signs, diagnoses (ICD-10), and SOAP assessments.
 */
class MedicalRecordController extends Controller
{
    public function __construct()
    {
        $this->requireAuth();
    }

    public function index()
    {
        $this->requirePermission('medical_records.view');

        $search = $this->get('search', '');
        $date = $this->get('date', '');

        $query = "SELECT mr.*, p.medical_record_number, p.full_name AS patient_name, p.gender, p.birth_date,
                         u.full_name AS doctor_name, pv.visit_number
                  FROM medical_records mr
                  JOIN patients p ON mr.patient_id = p.id
                  JOIN doctors d ON mr.doctor_id = d.id
                  JOIN users u ON d.user_id = u.id
                  LEFT JOIN patient_visits pv ON mr.visit_id = pv.id
                  WHERE 1=1";
        
        $params = [];

        if ($this->isPatientOnlyUser()) {
            $patientIds = $this->getLinkedPatientIds();
            $placeholders = implode(',', array_fill(0, count($patientIds), '?'));
            $query .= " AND mr.patient_id IN ({$placeholders})";
            $params = array_merge($params, $patientIds);
        }

        if (!empty($search)) {
            $query .= " AND (p.full_name LIKE ? OR p.medical_record_number LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        if (!empty($date)) {
            $query .= " AND DATE(mr.created_at) = ?";
            $params[] = $date;
        }

        $query .= " ORDER BY mr.created_at DESC";

        $records = Database::fetchAll($query, $params);

        $data = [
            'title' => 'Rekam Medis Pasien - SIMRS',
            'records' => $records,
            'filters' => [
                'search' => $search,
                'date' => $date
            ]
        ];

        $this->view('medical_record/views/index', $data);
    }

    public function detail($id)
    {
        $this->requirePermission('medical_records.view');

        $record = Database::fetchOne(
            "SELECT mr.*, p.medical_record_number, p.full_name AS patient_name, p.gender, p.birth_date, 
                     p.blood_type, p.insurance_type, u.full_name AS doctor_name, d.specialization,
                     pv.visit_number, pv.visit_date, uv.full_name AS verifier_name
             FROM medical_records mr
             JOIN patients p ON mr.patient_id = p.id
             JOIN doctors d ON mr.doctor_id = d.id
             JOIN users u ON d.user_id = u.id
             LEFT JOIN users uv ON mr.verified_by = uv.id
             LEFT JOIN patient_visits pv ON mr.visit_id = pv.id
             WHERE mr.id = ?",
            [$id]
        );

        if (!$record) {
            $this->setFlash('error', 'Rekam medis tidak ditemukan.');
            $this->redirect('medical-record');
        }

        $this->assertCanAccessPatient($record['patient_id']);

        $vitalSigns = Database::fetchOne(
            "SELECT * FROM vital_signs WHERE medical_record_id = ? ORDER BY id DESC LIMIT 1",
            [$id]
        );

        $diagnoses = Database::fetchAll(
            "SELECT * FROM diagnoses WHERE medical_record_id = ? ORDER BY diagnosis_type ASC",
            [$id]
        );

        $allergies = Database::fetchAll(
            "SELECT * FROM allergies WHERE patient_id = ? AND is_active = 1",
            [$record['patient_id']]
        );

        $prescriptions = [];
        if ($record['visit_id']) {
            $prescriptions = Database::fetchAll(
                "SELECT p.*, u.full_name AS pharmacist_name 
                 FROM prescriptions p 
                 LEFT JOIN users u ON p.dispensed_by = u.id
                 WHERE p.visit_id = ?",
                [$record['visit_id']]
            );

            foreach ($prescriptions as $key => $prescription) {
                $prescriptions[$key]['items'] = Database::fetchAll(
                    "SELECT pi.*, m.name AS medicine_name, m.code AS medicine_code, m.unit 
                     FROM prescription_items pi 
                     JOIN medicines m ON pi.medicine_id = m.id 
                     WHERE pi.prescription_id = ?",
                    [$prescription['id']]
                );
            }
        }

        $labOrders = [];
        if ($record['visit_id']) {
            $labOrders = Database::fetchAll(
                "SELECT lo.*, u.full_name AS verified_by_name 
                 FROM lab_orders lo 
                 LEFT JOIN users u ON lo.verified_by = u.id
                 WHERE lo.visit_id = ?",
                [$record['visit_id']]
            );

            foreach ($labOrders as $key => $order) {
                $labOrders[$key]['items'] = Database::fetchAll(
                    "SELECT loi.*, lt.name AS test_name, lt.category, lr.result_value, lr.result_unit, lr.reference_range, lr.result_flag, lr.result_interpretation
                     FROM lab_order_items loi 
                     JOIN lab_templates lt ON loi.lab_template_id = lt.id 
                     LEFT JOIN lab_results lr ON lr.lab_order_item_id = loi.id
                     WHERE loi.lab_order_id = ?",
                    [$order['id']]
                );
            }
        }

        $medicines = Database::fetchAll(
            "SELECT id, code, name, generic_name, unit, selling_price FROM medicines WHERE is_active = 1 ORDER BY name ASC"
        );
        $labTemplates = Database::fetchAll(
            "SELECT id, code, name, category, price FROM lab_templates WHERE is_active = 1 ORDER BY category ASC, name ASC"
        );

        $data = [
            'title' => 'Detail Rekam Medis - SIMRS',
            'record' => $record,
            'vitalSigns' => $vitalSigns,
            'diagnoses' => $diagnoses,
            'allergies' => $allergies,
            'prescriptions' => $prescriptions,
            'labOrders' => $labOrders,
            'medicines' => $medicines,
            'labTemplates' => $labTemplates
        ];

        $this->view('medical_record/views/detail', $data);
    }

    public function create()
    {
        $this->requirePermission('medical_records.create');

        $visitId = $this->get('visit_id', '');

        $visitsQuery = "SELECT pv.*, p.medical_record_number, p.full_name AS patient_name, p.gender, p.birth_date,
                              u.full_name AS doctor_name, poly.name AS polyclinic_name
                       FROM patient_visits pv
                       JOIN patients p ON pv.patient_id = p.id
                       LEFT JOIN doctors d ON pv.doctor_id = d.id
                       LEFT JOIN users u ON d.user_id = u.id
                       LEFT JOIN polyclinics poly ON pv.polyclinic_id = poly.id
                       LEFT JOIN medical_records mr ON pv.id = mr.visit_id
                       WHERE mr.id IS NULL AND pv.visit_status IN ('registered', 'waiting', 'ongoing')
                       ORDER BY pv.visit_date DESC";
        
        $visits = Database::fetchAll($visitsQuery);
        $selectedVisit = null;
        $allergies = [];

        if (!empty($visitId)) {
            $selectedVisit = Database::fetchOne(
                "SELECT pv.*, p.medical_record_number, p.full_name AS patient_name, p.gender, p.birth_date, p.blood_type,
                        u.full_name AS doctor_name, poly.name AS polyclinic_name
                 FROM patient_visits pv
                 JOIN patients p ON pv.patient_id = p.id
                 LEFT JOIN doctors d ON pv.doctor_id = d.id
                 LEFT JOIN users u ON d.user_id = u.id
                 LEFT JOIN polyclinics poly ON pv.polyclinic_id = poly.id
                 WHERE pv.id = ?",
                [$visitId]
            );

            if ($selectedVisit) {
                $allergies = Database::fetchAll("SELECT * FROM allergies WHERE patient_id = ? AND is_active = 1", [$selectedVisit['patient_id']]);
            }
        }

        $icd10 = Database::fetchAll("SELECT code AS icd10_code, COALESCE(name_id, name_en) AS diagnosis_name FROM icds LIMIT 50");

        $data = [
            'title' => 'Input Pemeriksaan Rekam Medis (SOAP) - SIMRS',
            'visits' => $visits,
            'selectedVisit' => $selectedVisit,
            'allergies' => $allergies,
            'icd10' => $icd10
        ];

        $this->view('medical_record/views/create', $data);
    }

    public function store()
    {
        $this->requirePermission('medical_records.create');

        if (!isPost()) {
            $this->redirect('medical-record');
        }

        $this->requireCsrf();

        $visitId = $this->post('visit_id');
        $subjective = $this->post('subjective');
        $objective = $this->post('objective');
        $assessment = $this->post('assessment');
        $plan = $this->post('plan');
        
        $generalCondition = $this->post('general_condition');
        $consciousnessLevel = $this->post('consciousness_level');
        $physicalExamNotes = $this->post('physical_exam_notes');
        $doctorInstructions = $this->post('doctor_instructions');
        $followUpPlan = $this->post('follow_up_plan');
        $followUpDate = $this->post('follow_up_date') ?: null;

        $systolic = $this->post('systolic');
        $diastolic = $this->post('diastolic');
        $heartRate = $this->post('heart_rate');
        $respRate = $this->post('respiratory_rate');
        $temperature = $this->post('temperature');
        $oxygenSat = $this->post('oxygen_saturation');
        $weight = $this->post('weight');
        $height = $this->post('height');
        $painScale = $this->post('pain_scale');
        $vitalNotes = $this->post('vital_notes');

        $icdCode = $this->post('icd10_code');
        $diagName = $this->post('diagnosis_name');

        $visit = Database::fetchOne("SELECT * FROM patient_visits WHERE id = ?", [$visitId]);
        if (!$visit) {
            $this->setFlash('error', 'Kunjungan pasien tidak valid.');
            $this->redirect('medical-record/create');
        }

        try {
            Database::beginTransaction();

            $mrId = Database::insert('medical_records', [
                'patient_id' => $visit['patient_id'],
                'visit_id' => $visitId,
                'doctor_id' => $visit['doctor_id'],
                'subjective' => $subjective,
                'objective' => $objective,
                'assessment' => $assessment,
                'plan' => $plan,
                'general_condition' => $generalCondition,
                'consciousness_level' => $consciousnessLevel,
                'physical_exam_notes' => $physicalExamNotes,
                'doctor_instructions' => $doctorInstructions,
                'follow_up_plan' => $followUpPlan,
                'follow_up_date' => $followUpDate,
                'record_status' => 'completed',
                'created_by' => Session::getUserId(),
                'created_at' => date('Y-m-d H:i:s')
            ]);

            $bmi = null;
            if (is_numeric($weight) && is_numeric($height) && (float) $weight > 0 && (float) $height > 0) {
                $heightMeters = (float) $height / 100;
                $bmi = round((float) $weight / ($heightMeters * $heightMeters), 2);
            }

            Database::insert('vital_signs', [
                'patient_id' => $visit['patient_id'],
                'visit_id' => $visitId,
                'medical_record_id' => $mrId,
                'measured_by' => Session::getUserId(),
                'blood_pressure_systolic' => $systolic ?: null,
                'blood_pressure_diastolic' => $diastolic ?: null,
                'heart_rate' => $heartRate ?: null,
                'respiratory_rate' => $respRate ?: null,
                'temperature' => $temperature ?: null,
                'oxygen_saturation' => $oxygenSat ?: null,
                'weight' => $weight ?: null,
                'height' => $height ?: null,
                'bmi' => $bmi,
                'pain_scale' => $painScale !== '' ? $painScale : null,
                'notes' => $vitalNotes,
                'measured_at' => date('Y-m-d H:i:s')
            ]);

            if (!empty($diagName)) {
                Database::insert('diagnoses', [
                    'medical_record_id' => $mrId,
                    'icd10_code' => $icdCode ?: 'R50.9',
                    'diagnosis_name' => $diagName,
                    'diagnosis_type' => 'primary',
                    'notes' => 'Diinput pasca pemeriksaan umum',
                    'created_by' => Session::getUserId()
                ]);
            }

            if (($visit['visit_type'] ?? '') !== 'inpatient') {
                Database::update('patient_visits', [
                    'visit_status' => 'completed',
                    'discharge_date' => date('Y-m-d H:i:s')
                ], ['id' => $visitId]);
            }

            // Pastikan invoice kunjungan tersedia untuk penagihan konsultasi/tindakan
            BillingService::getOrCreateVisitInvoice($visitId, Session::getUserId());

            Database::commit();

            // Non-blocking SatuSehat FHIR R4 Encounter/Observation/Condition bridge when enabled
            if (config('satusehat.enabled', false)) {
                try {
                    $patientRow = Database::fetchOne("SELECT satusehat_id FROM patients WHERE id = ?", [$visit['patient_id']]);
                    if (!empty($patientRow['satusehat_id'])) {
                        $ss = new SatuSehatService();
                        $docRow = Database::fetchOne("SELECT d.id, u.full_name FROM doctors d LEFT JOIN users u ON d.user_id = u.id WHERE d.id = ?", [$visit['doctor_id']]);
                        $polyRow = Database::fetchOne("SELECT name FROM polyclinics WHERE id = ?", [$visit['polyclinic_id']]);
                        $enc = $ss->createEncounter($patientRow['satusehat_id'], (string) $visit['doctor_id'], (string) ($visit['polyclinic_id'] ?? '1'), $docRow['full_name'] ?? 'Dokter', $polyRow['name'] ?? 'Poliklinik');
                        if (!empty($enc['id'])) {
                            $ss->createObservation($enc['id'], $patientRow['satusehat_id'], $systolic ?: 120, $diastolic ?: 80, $temperature ?: 36.5, $heartRate ?: 80);
                            if (!empty($diagName)) {
                                $ss->createCondition($enc['id'], $patientRow['satusehat_id'], $icdCode ?: 'R50.9', $diagName);
                            }
                        }
                    }
                } catch (Throwable $ssEx) {
                    error_log("SatuSehat clinical sync warning: " . $ssEx->getMessage());
                }
            }

            $this->logAudit('create', 'medical_record', 'medical_records', $mrId, "Mengisi rekam medis dan asesmen SOAP untuk visit {$visit['visit_number']}");
            $this->setFlash('success', 'Rekam medis SOAP berhasil disimpan.');
            $this->redirect('medical-record/detail/' . $mrId);

        } catch (Exception $e) {
            Database::rollback();
            error_log("Error store medical record: " . $e->getMessage());
            $this->setFlash('error', 'Gagal menyimpan rekam medis. Error: ' . $e->getMessage());
            $this->redirect('medical-record/create?visit_id=' . $visitId);
        }
    }

    public function icd10Autocomplete()
    {
        $this->requirePermission('medical_records.view');
        $q = trim($this->get('q', ''));
        
        if (strlen($q) < 2) {
            $this->json([]);
        }
        
        $query = "SELECT code, name_en, name_id 
                  FROM icds 
                  WHERE code LIKE ? OR name_id LIKE ? OR name_en LIKE ? 
                  LIMIT 15";
        $params = ["%$q%", "%$q%", "%$q%"];
        
        $results = Database::fetchAll($query, $params);
        $this->json($results);
    }

    /**
     * Verify and lock a medical record (Permenkes 24/2022 compliance)
     */
    public function verify($id)
    {
        $this->requirePermission('medical_records.edit');
        if (!Auth::hasRole('admin') && !Auth::hasRole('doctor')) {
            $this->denyForbidden('Hanya dokter atau administrator yang dapat memverifikasi dan mengunci rekam medis.');
        }
        $this->requireCsrf();

        $id = (int)$id;
        $record = Database::fetchOne("SELECT id, record_status, patient_id FROM medical_records WHERE id = ?", [$id]);
        if (!$record) {
            $this->setFlash('error', 'Rekam medis tidak ditemukan.');
            $this->redirect('medical-record');
        }

        $this->assertCanAccessPatient($record['patient_id']);

        if ($record['record_status'] === 'verified') {
            $this->setFlash('warning', 'Rekam medis sudah terverifikasi sebelumnya.');
            $this->redirect('medical-record/detail/' . $id);
        }

        $user = $this->getCurrentUser();
        $userId = $user['id'] ?? null;

        try {
            Database::update('medical_records', [
                'record_status' => 'verified',
                'verified_by' => $userId,
                'verified_at' => date('Y-m-d H:i:s')
            ], ['id' => $id]);

            $this->logAudit('verify', 'medical_record', 'medical_records', $id, "Memverifikasi dan mengunci rekam medis ID: {$id}");
            $this->setFlash('success', 'Rekam medis berhasil diverifikasi dan dikunci secara sah.');
        } catch (Exception $e) {
            $this->setFlash('error', 'Gagal memverifikasi rekam medis: ' . $e->getMessage());
        }

        $this->redirect('medical-record/detail/' . $id);
    }

    /**
     * Create a pharmacy prescription from a medical record with Drug-Allergy CDS check.
     */
    public function storePrescription($mrId)
    {
        $this->requirePermission('pharmacy.create_prescription');
        if (!isPost()) {
            $this->redirect('medical-record/detail/' . (int) $mrId);
        }
        $this->requireCsrf();

        $mrId = (int) $mrId;
        $record = Database::fetchOne("SELECT * FROM medical_records WHERE id = ?", [$mrId]);
        if (!$record) {
            $this->setFlash('error', 'Rekam medis tidak ditemukan.');
            $this->redirect('medical-record');
        }

        $medicineId = (int) $this->post('medicine_id', 0);
        $quantity = max(1, (int) $this->post('quantity', 1));
        $dosage = trim((string) $this->post('dosage', '3x1'));
        $frequency = trim((string) $this->post('frequency', 'Sesudah makan'));
        $duration = trim((string) $this->post('duration', '5 hari'));
        $overrideAllergy = (int) $this->post('confirm_allergy_override', 0) === 1;

        $medicine = Database::fetchOne("SELECT * FROM medicines WHERE id = ? AND is_active = 1", [$medicineId]);
        if (!$medicine) {
            $this->setFlash('error', 'Obat yang dipilih tidak ditemukan.');
            $this->redirect('medical-record/detail/' . $mrId);
        }

        // Clinical Decision Support (CDS): check patient drug allergies
        if (!$overrideAllergy) {
            $drugAllergies = Database::fetchAll(
                "SELECT allergen, severity, reaction FROM allergies WHERE patient_id = ? AND is_active = 1 AND allergy_type = 'drug'",
                [$record['patient_id']]
            );
            $medText = strtolower(($medicine['name'] ?? '') . ' ' . ($medicine['generic_name'] ?? '') . ' ' . ($medicine['category'] ?? ''));
            foreach ($drugAllergies as $al) {
                $needle = strtolower(trim((string) ($al['allergen'] ?? '')));
                if ($needle !== '' && str_contains($medText, $needle)) {
                    $this->setFlash('error', "PERINGATAN CDS ALERGI OBAT: Pasien memiliki alergi '{$al['allergen']}' ({$al['severity']}). Centang konfirmasi dokter jika tetap ingin meresepkan {$medicine['name']}.");
                    $this->redirect('medical-record/detail/' . $mrId);
                }
            }
        }

        $visit = Database::fetchOne("SELECT visit_type FROM patient_visits WHERE id = ?", [$record['visit_id']]);
        $presType = in_array($visit['visit_type'] ?? '', ['outpatient', 'inpatient', 'emergency'], true)
            ? $visit['visit_type']
            : 'outpatient';

        try {
            Database::beginTransaction();
            $presNumber = generateDocumentNumber('RX', 'prescriptions', 'prescription_number');
            $unitPrice = (float) ($medicine['selling_price'] ?? 0);
            $lineTotal = $unitPrice * $quantity;

            $presId = (int) Database::insert('prescriptions', [
                'prescription_number' => $presNumber,
                'patient_id' => $record['patient_id'],
                'visit_id' => $record['visit_id'],
                'doctor_id' => $record['doctor_id'],
                'prescription_date' => date('Y-m-d H:i:s'),
                'prescription_type' => $presType,
                'status' => 'pending',
                'total_amount' => $lineTotal,
                'notes' => trim((string) $this->post('notes', '')),
                'created_by' => Auth::id(),
            ]);

            Database::insert('prescription_items', [
                'prescription_id' => $presId,
                'medicine_id' => $medicineId,
                'quantity' => $quantity,
                'dosage' => $dosage,
                'frequency' => $frequency,
                'duration' => $duration,
                'route' => 'oral',
                'unit_price' => $unitPrice,
                'total_price' => $lineTotal,
                'status' => 'pending',
            ]);

            Database::commit();
            $this->logAudit('create', 'pharmacy', 'prescriptions', $presId, "Membuat resep {$presNumber} dari RME #{$mrId}");
            $this->setFlash('success', "Resep {$presNumber} berhasil dikirim ke Farmasi.");
        } catch (Exception $e) {
            if (Database::getConnection()->inTransaction()) {
                Database::rollback();
            }
            $this->setFlash('error', 'Gagal membuat resep: ' . $e->getMessage());
        }

        $this->redirect('medical-record/detail/' . $mrId);
    }

    /**
     * Create a laboratory order directly from a medical record.
     */
    public function storeLabOrder($mrId)
    {
        $this->requirePermission('lab.create_order');
        if (!isPost()) {
            $this->redirect('medical-record/detail/' . (int) $mrId);
        }
        $this->requireCsrf();

        $mrId = (int) $mrId;
        $record = Database::fetchOne("SELECT * FROM medical_records WHERE id = ?", [$mrId]);
        if (!$record) {
            $this->setFlash('error', 'Rekam medis tidak ditemukan.');
            $this->redirect('medical-record');
        }

        $templateIds = $this->post('lab_template_ids', []);
        if (!is_array($templateIds) || empty($templateIds)) {
            $this->setFlash('error', 'Pilih minimal satu jenis pemeriksaan laboratorium.');
            $this->redirect('medical-record/detail/' . $mrId);
        }

        $priority = (string) $this->post('priority', 'routine');
        if (!in_array($priority, ['routine', 'urgent', 'stat'], true)) {
            $priority = 'routine';
        }
        $clinicalInfo = trim((string) $this->post('clinical_info', ''));

        try {
            Database::beginTransaction();
            $orderNumber = generateDocumentNumber('LAB', 'lab_orders', 'order_number');
            $orderId = (int) Database::insert('lab_orders', [
                'order_number' => $orderNumber,
                'patient_id' => $record['patient_id'],
                'visit_id' => $record['visit_id'],
                'doctor_id' => $record['doctor_id'],
                'order_date' => date('Y-m-d H:i:s'),
                'priority' => $priority,
                'order_status' => 'ordered',
                'clinical_info' => $clinicalInfo !== '' ? $clinicalInfo : ($record['assessment'] ?? null),
                'created_by' => Auth::id(),
            ]);

            foreach ($templateIds as $tplId) {
                $tpl = Database::fetchOne("SELECT id, price FROM lab_templates WHERE id = ? AND is_active = 1", [(int) $tplId]);
                if ($tpl) {
                    Database::insert('lab_order_items', [
                        'lab_order_id' => $orderId,
                        'lab_template_id' => $tpl['id'],
                        'status' => 'pending',
                        'price' => (float) ($tpl['price'] ?? 0),
                    ]);
                }
            }

            Database::commit();
            $this->logAudit('create', 'laboratory', 'lab_orders', $orderId, "Membuat order lab {$orderNumber} dari RME #{$mrId}");
            $this->setFlash('success', "Order laboratorium {$orderNumber} berhasil dikirim.");
        } catch (Exception $e) {
            if (Database::getConnection()->inTransaction()) {
                Database::rollback();
            }
            $this->setFlash('error', 'Gagal membuat order laboratorium: ' . $e->getMessage());
        }

        $this->redirect('medical-record/detail/' . $mrId);
    }
}
