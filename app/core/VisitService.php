<?php

/**
 * Shared patient visit provisioning helper for outpatient check-ins and queue service.
 */
class VisitService
{
    /**
     * Ensure an outpatient patient_visits record and visit invoice exist for an appointment or queue.
     */
    public static function ensureOutpatientVisit(array $source, $userId = null)
    {
        if (!empty($source['visit_id'])) {
            $visitId = (int) $source['visit_id'];
            BillingService::getOrCreateVisitInvoice($visitId, $userId);
            return $visitId;
        }

        $patientId = (int) ($source['patient_id'] ?? 0);
        $polyclinicId = !empty($source['polyclinic_id']) ? (int) $source['polyclinic_id'] : null;
        $doctorId = !empty($source['doctor_id']) ? (int) $source['doctor_id'] : null;

        if ($patientId <= 0) {
            throw new Exception('Patient ID wajib ada untuk membuat kunjungan.');
        }

        $existing = Database::fetchOne(
            "SELECT id FROM patient_visits
             WHERE patient_id = ?
               AND DATE(visit_date) = CURDATE()
               AND visit_type = 'outpatient'
               AND visit_status IN ('registered', 'waiting', 'ongoing')
               AND (polyclinic_id <=> ?)
             ORDER BY id DESC LIMIT 1 FOR UPDATE",
            [$patientId, $polyclinicId]
        );

        if ($existing) {
            $visitId = (int) $existing['id'];
            BillingService::getOrCreateVisitInvoice($visitId, $userId);
            return $visitId;
        }

        $patient = Database::fetchOne("SELECT insurance_type FROM patients WHERE id = ?", [$patientId]);
        $insuranceType = $patient['insurance_type'] ?? 'umum';
        $paymentMethod = 'cash';
        if ($insuranceType === 'bpjs') {
            $paymentMethod = 'bpjs';
        } elseif ($insuranceType === 'asuransi_swasta') {
            $paymentMethod = 'insurance';
        }

        $visitNumber = generateDocumentNumber('REG', 'patient_visits', 'visit_number');
        $visitId = (int) Database::insert('patient_visits', [
            'visit_number' => $visitNumber,
            'patient_id' => $patientId,
            'visit_type' => 'outpatient',
            'visit_date' => date('Y-m-d H:i:s'),
            'polyclinic_id' => $polyclinicId,
            'doctor_id' => $doctorId,
            'chief_complaint' => $source['chief_complaint'] ?? ($source['notes'] ?? null),
            'payment_method' => $paymentMethod,
            'visit_status' => 'waiting',
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        BillingService::getOrCreateVisitInvoice($visitId, $userId);

        return $visitId;
    }
}
