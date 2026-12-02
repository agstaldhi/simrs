<?php

/**
 * Consent Controller
 * Manages General Consent, Informed Consent, and Refusal (APS) records per Permenkes 24/2022.
 */
class ConsentController extends Controller
{
    public function __construct()
    {
        $this->requireAuth();
    }

    private function requireConsentAccess()
    {
        if (
            $this->isPatientOnlyUser()
            || (!$this->hasPermission('consents.manage') && !$this->hasPermission('patients.view'))
        ) {
            $this->denyForbidden();
        }
    }

    public function index()
    {
        $this->requireConsentAccess();

        $patientId = (int) $this->get('patient_id', 0);
        $params = [];
        $sql = "SELECT pc.*, p.medical_record_number, p.full_name AS patient_name,
                       pv.visit_number, u.full_name AS created_by_name
                FROM patient_consents pc
                JOIN patients p ON pc.patient_id = p.id
                LEFT JOIN patient_visits pv ON pc.visit_id = pv.id
                LEFT JOIN users u ON pc.created_by = u.id
                WHERE 1=1";
        if ($patientId > 0) {
            $sql .= " AND pc.patient_id = ?";
            $params[] = $patientId;
        }
        $sql .= " ORDER BY pc.signed_at DESC LIMIT 100";

        $consents = Database::fetchAll($sql, $params);
        $patients = Database::fetchAll(
            "SELECT id, medical_record_number, full_name FROM patients WHERE is_active = 1 ORDER BY full_name ASC LIMIT 200"
        );
        $visits = Database::fetchAll(
            "SELECT pv.id, pv.visit_number, pv.visit_type, p.full_name AS patient_name, pv.patient_id
             FROM patient_visits pv
             JOIN patients p ON pv.patient_id = p.id
             WHERE pv.visit_status IN ('registered', 'waiting', 'ongoing')
             ORDER BY pv.visit_date DESC LIMIT 100"
        );

        $this->view('consent/views/index', [
            'title' => 'Manajemen Persetujuan Tindakan (Consent) - SIMRS',
            'consents' => $consents,
            'patients' => $patients,
            'visits' => $visits,
            'selectedPatientId' => $patientId,
        ]);
    }

    public function store()
    {
        $this->requireConsentAccess();
        if (!isPost()) {
            $this->redirect('consent');
        }
        $this->requireCsrf();

        $patientId = (int) $this->post('patient_id', 0);
        $visitId = $this->post('visit_id') ? (int) $this->post('visit_id') : null;
        $consentType = (string) $this->post('consent_type', 'general_consent');
        $procedureName = trim((string) $this->post('procedure_name', ''));
        $explanation = trim((string) $this->post('explanation_summary', ''));
        $decision = $this->post('decision') === 'refused' ? 'refused' : 'agreed';
        $signerName = trim((string) $this->post('signer_name', ''));
        $signerRelation = trim((string) $this->post('signer_relation', 'Pasien Sendiri'));
        $witnessName = trim((string) $this->post('witness_name', ''));

        $allowedTypes = ['general_consent', 'informed_consent', 'refusal_aps', 'privacy_pdp'];
        if ($patientId <= 0 || !in_array($consentType, $allowedTypes, true) || $signerName === '') {
            $this->setFlash('error', 'Pasien, jenis persetujuan, dan nama penanda tangan wajib diisi.');
            $this->redirect('consent');
        }

        try {
            $consentNumber = generateDocumentNumber('CNS', 'patient_consents', 'consent_number');
            $consentId = (int) Database::insert('patient_consents', [
                'consent_number' => $consentNumber,
                'patient_id' => $patientId,
                'visit_id' => $visitId,
                'consent_type' => $consentType,
                'procedure_name' => $procedureName !== '' ? $procedureName : null,
                'explanation_summary' => $explanation !== '' ? $explanation : null,
                'decision' => $decision,
                'signer_name' => $signerName,
                'signer_relation' => $signerRelation !== '' ? $signerRelation : 'Pasien Sendiri',
                'witness_name' => $witnessName !== '' ? $witnessName : null,
                'signed_at' => date('Y-m-d H:i:s'),
                'created_by' => Auth::id(),
            ]);

            $this->logAudit('create', 'consent', 'patient_consents', $consentId, "Mencatat {$consentType} ({$consentNumber}) keputusan: {$decision}");
            $this->setFlash('success', "Persetujuan ({$consentNumber}) berhasil dicatat.");
        } catch (Exception $e) {
            error_log("Consent store error: " . $e->getMessage());
            $this->setFlash('error', 'Gagal menyimpan dokumen persetujuan.');
        }

        $this->redirect('consent' . ($patientId > 0 ? '?patient_id=' . $patientId : ''));
    }
}
