-- =====================================================
-- SIMRS Migration 0006
-- Production Hardening, Performance Indexes, Fixed Views,
-- and Core Hospital Operational Tables (IGD, Consent, Transfer, Resume)
-- =====================================================

-- 1. Lindungi data klinis & finansial dari penghapusan kaskade (Permenkes 24/2022)
ALTER TABLE patient_visits DROP FOREIGN KEY patient_visits_ibfk_1;
ALTER TABLE patient_visits ADD CONSTRAINT patient_visits_ibfk_1 FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT;

ALTER TABLE medical_records DROP FOREIGN KEY medical_records_ibfk_1;
ALTER TABLE medical_records DROP FOREIGN KEY medical_records_ibfk_2;
ALTER TABLE medical_records ADD CONSTRAINT medical_records_ibfk_1 FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT;
ALTER TABLE medical_records ADD CONSTRAINT medical_records_ibfk_2 FOREIGN KEY (visit_id) REFERENCES patient_visits(id) ON DELETE RESTRICT;

ALTER TABLE vital_signs DROP FOREIGN KEY vital_signs_ibfk_1;
ALTER TABLE vital_signs DROP FOREIGN KEY vital_signs_ibfk_2;
ALTER TABLE vital_signs ADD CONSTRAINT vital_signs_ibfk_1 FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT;
ALTER TABLE vital_signs ADD CONSTRAINT vital_signs_ibfk_2 FOREIGN KEY (visit_id) REFERENCES patient_visits(id) ON DELETE RESTRICT;

ALTER TABLE diagnoses DROP FOREIGN KEY diagnoses_ibfk_1;
ALTER TABLE diagnoses ADD CONSTRAINT diagnoses_ibfk_1 FOREIGN KEY (medical_record_id) REFERENCES medical_records(id) ON DELETE RESTRICT;

ALTER TABLE nursing_notes DROP FOREIGN KEY nursing_notes_ibfk_1;
ALTER TABLE nursing_notes DROP FOREIGN KEY nursing_notes_ibfk_2;
ALTER TABLE nursing_notes ADD CONSTRAINT nursing_notes_ibfk_1 FOREIGN KEY (visit_id) REFERENCES patient_visits(id) ON DELETE RESTRICT;
ALTER TABLE nursing_notes ADD CONSTRAINT nursing_notes_ibfk_2 FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT;

ALTER TABLE lab_orders DROP FOREIGN KEY lab_orders_ibfk_1;
ALTER TABLE lab_orders DROP FOREIGN KEY lab_orders_ibfk_2;
ALTER TABLE lab_orders ADD CONSTRAINT lab_orders_ibfk_1 FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT;
ALTER TABLE lab_orders ADD CONSTRAINT lab_orders_ibfk_2 FOREIGN KEY (visit_id) REFERENCES patient_visits(id) ON DELETE RESTRICT;

ALTER TABLE lab_results DROP FOREIGN KEY lab_results_ibfk_1;
ALTER TABLE lab_results DROP FOREIGN KEY lab_results_ibfk_2;
ALTER TABLE lab_results DROP FOREIGN KEY lab_results_ibfk_3;
ALTER TABLE lab_results ADD CONSTRAINT lab_results_ibfk_1 FOREIGN KEY (lab_order_item_id) REFERENCES lab_order_items(id) ON DELETE RESTRICT;
ALTER TABLE lab_results ADD CONSTRAINT lab_results_ibfk_2 FOREIGN KEY (lab_order_id) REFERENCES lab_orders(id) ON DELETE RESTRICT;
ALTER TABLE lab_results ADD CONSTRAINT lab_results_ibfk_3 FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT;

ALTER TABLE prescriptions DROP FOREIGN KEY prescriptions_ibfk_1;
ALTER TABLE prescriptions DROP FOREIGN KEY prescriptions_ibfk_2;
ALTER TABLE prescriptions ADD CONSTRAINT prescriptions_ibfk_1 FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT;
ALTER TABLE prescriptions ADD CONSTRAINT prescriptions_ibfk_2 FOREIGN KEY (visit_id) REFERENCES patient_visits(id) ON DELETE RESTRICT;

ALTER TABLE invoices DROP FOREIGN KEY invoices_ibfk_1;
ALTER TABLE invoices DROP FOREIGN KEY invoices_ibfk_2;
ALTER TABLE invoices ADD CONSTRAINT invoices_ibfk_1 FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT;
ALTER TABLE invoices ADD CONSTRAINT invoices_ibfk_2 FOREIGN KEY (visit_id) REFERENCES patient_visits(id) ON DELETE RESTRICT;

ALTER TABLE payments DROP FOREIGN KEY payments_ibfk_1;
ALTER TABLE payments DROP FOREIGN KEY payments_ibfk_2;
ALTER TABLE payments ADD CONSTRAINT payments_ibfk_1 FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT;
ALTER TABLE payments ADD CONSTRAINT payments_ibfk_2 FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT;

ALTER TABLE payment_refunds DROP FOREIGN KEY payment_refunds_ibfk_1;
ALTER TABLE payment_refunds DROP FOREIGN KEY payment_refunds_ibfk_2;
ALTER TABLE payment_refunds DROP FOREIGN KEY payment_refunds_ibfk_3;
ALTER TABLE payment_refunds ADD CONSTRAINT payment_refunds_ibfk_1 FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE RESTRICT;
ALTER TABLE payment_refunds ADD CONSTRAINT payment_refunds_ibfk_2 FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT;
ALTER TABLE payment_refunds ADD CONSTRAINT payment_refunds_ibfk_3 FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT;

-- 2. Relasi akun portal pasien ke tabel patients
ALTER TABLE patients ADD COLUMN IF NOT EXISTS user_id INT UNSIGNED NULL AFTER id;
ALTER TABLE patients ADD INDEX IF NOT EXISTS idx_patients_user_id (user_id);
ALTER TABLE patients ADD INDEX IF NOT EXISTS idx_patients_reg_date (registration_date);

-- 3. Index performa operasional RS
ALTER TABLE patient_visits ADD INDEX IF NOT EXISTS idx_visits_type_status_date (visit_type, visit_status, visit_date);
ALTER TABLE patient_visits ADD INDEX IF NOT EXISTS idx_visits_room_id (room_id);
ALTER TABLE appointments ADD INDEX IF NOT EXISTS idx_apt_doc_poly_date_status (doctor_id, polyclinic_id, appointment_date, status);
ALTER TABLE queues ADD INDEX IF NOT EXISTS idx_queue_date_status_poly (queue_date, status, polyclinic_id);
ALTER TABLE doctor_schedules ADD INDEX IF NOT EXISTS idx_sched_lookup (doctor_id, polyclinic_id, day_of_week, is_active);
ALTER TABLE nursing_notes ADD INDEX IF NOT EXISTS idx_nursing_visit_date (visit_id, note_date);

-- 4. Perbaikan SQL Views (LEFT JOIN untuk doctor.user_id nullable & ONLY_FULL_GROUP_BY safe)
CREATE OR REPLACE VIEW v_lab_orders AS
SELECT 
    lo.id,
    lo.order_number,
    lo.order_date,
    lo.order_status,
    lo.priority,
    p.medical_record_number,
    p.full_name AS patient_name,
    p.birth_date,
    TIMESTAMPDIFF(YEAR, p.birth_date, CURDATE()) AS age,
    p.gender,
    d.employee_number AS doctor_employee_number,
    u.full_name AS doctor_name,
    pv.visit_number,
    lo.clinical_info,
    lo.sample_collected_at,
    lo.completed_at,
    lo.created_at
FROM lab_orders lo
JOIN patients p ON lo.patient_id = p.id
JOIN patient_visits pv ON lo.visit_id = pv.id
LEFT JOIN doctors d ON lo.doctor_id = d.id
LEFT JOIN users u ON d.user_id = u.id
ORDER BY lo.order_date DESC;

CREATE OR REPLACE VIEW v_lab_results_summary AS
SELECT 
    lr.id,
    lo.order_number,
    p.medical_record_number,
    p.full_name AS patient_name,
    lt.code AS test_code,
    lt.name AS test_name,
    lt.category,
    lr.result_value,
    lr.result_unit,
    lr.reference_range,
    lr.result_flag,
    lr.result_interpretation,
    lr.result_date,
    u.full_name AS doctor_name
FROM lab_results lr
JOIN lab_order_items loi ON lr.lab_order_item_id = loi.id
JOIN lab_templates lt ON loi.lab_template_id = lt.id
JOIN lab_orders lo ON lr.lab_order_id = lo.id
JOIN patients p ON lr.patient_id = p.id
LEFT JOIN doctors d ON lo.doctor_id = d.id
LEFT JOIN users u ON d.user_id = u.id
ORDER BY lr.result_date DESC;

CREATE OR REPLACE VIEW v_medicine_stock_current AS
SELECT 
    m.id AS medicine_id,
    m.code,
    m.name,
    m.generic_name,
    m.category,
    m.strength,
    m.unit,
    COALESCE(SUM(ms.quantity), 0) AS total_stock,
    m.minimum_stock,
    m.reorder_level,
    CASE 
        WHEN COALESCE(SUM(ms.quantity), 0) = 0 THEN 'out_of_stock'
        WHEN COALESCE(SUM(ms.quantity), 0) <= m.minimum_stock THEN 'low_stock'
        WHEN COALESCE(SUM(ms.quantity), 0) <= m.reorder_level THEN 'reorder_needed'
        ELSE 'normal'
    END AS stock_status,
    m.selling_price,
    MIN(ms.expiry_date) AS nearest_expiry_date,
    DATEDIFF(MIN(ms.expiry_date), CURDATE()) AS days_to_expire
FROM medicines m
LEFT JOIN medicine_stock ms ON m.id = ms.medicine_id
WHERE m.is_active = 1
GROUP BY m.id, m.code, m.name, m.generic_name, m.category, m.strength, m.unit, m.minimum_stock, m.reorder_level, m.selling_price
ORDER BY stock_status DESC, days_to_expire ASC;

CREATE OR REPLACE VIEW v_prescriptions_summary AS
SELECT 
    p.id,
    p.prescription_number,
    p.prescription_date,
    p.prescription_type,
    p.status,
    pt.medical_record_number,
    pt.full_name AS patient_name,
    d.employee_number AS doctor_employee_number,
    u.full_name AS doctor_name,
    pv.visit_number,
    p.total_amount,
    p.is_paid,
    p.dispensed_at,
    COUNT(pi.id) AS total_items,
    SUM(CASE WHEN pi.status = 'dispensed' THEN 1 ELSE 0 END) AS dispensed_items
FROM prescriptions p
JOIN patients pt ON p.patient_id = pt.id
JOIN patient_visits pv ON p.visit_id = pv.id
LEFT JOIN doctors d ON p.doctor_id = d.id
LEFT JOIN users u ON d.user_id = u.id
LEFT JOIN prescription_items pi ON p.id = pi.prescription_id
GROUP BY p.id, p.prescription_number, p.prescription_date, p.prescription_type, p.status,
         pt.medical_record_number, pt.full_name, d.employee_number, u.full_name,
         pv.visit_number, p.total_amount, p.is_paid, p.dispensed_at
ORDER BY p.prescription_date DESC;

CREATE OR REPLACE VIEW v_invoices_summary AS
SELECT 
    i.id,
    i.invoice_number,
    i.patient_id,
    i.invoice_date,
    i.invoice_type,
    i.payment_status,
    p.medical_record_number,
    p.full_name AS patient_name,
    p.phone,
    pv.visit_number,
    i.total_amount,
    i.paid_amount,
    i.outstanding_amount,
    COUNT(ii.id) AS total_items,
    i.created_at
FROM invoices i
JOIN patients p ON i.patient_id = p.id
JOIN patient_visits pv ON i.visit_id = pv.id
LEFT JOIN invoice_items ii ON i.id = ii.invoice_id
GROUP BY i.id, i.invoice_number, i.patient_id, i.invoice_date, i.invoice_type, i.payment_status,
         p.medical_record_number, p.full_name, p.phone, pv.visit_number,
         i.total_amount, i.paid_amount, i.outstanding_amount, i.created_at
ORDER BY i.invoice_date DESC;

CREATE OR REPLACE VIEW v_purchase_orders_summary AS
SELECT 
    po.id,
    po.po_number,
    po.po_date,
    po.expected_delivery_date,
    po.po_type,
    po.po_status,
    s.code AS supplier_code,
    s.name AS supplier_name,
    s.phone AS supplier_phone,
    po.total_amount,
    po.payment_status,
    COUNT(poi.id) AS total_items,
    po.created_at
FROM purchase_orders po
JOIN suppliers s ON po.supplier_id = s.id
LEFT JOIN purchase_order_items poi ON po.id = poi.purchase_order_id
GROUP BY po.id, po.po_number, po.po_date, po.expected_delivery_date, po.po_type, po.po_status,
         s.code, s.name, s.phone, po.total_amount, po.payment_status, po.created_at
ORDER BY po.po_date DESC;

-- 5. Tabel Operasional Rumah Sakit Lanjutan (IGD, Consent, Transfer Bed, Resume Medis)
CREATE TABLE IF NOT EXISTS emergency_triages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    triage_number VARCHAR(25) NOT NULL UNIQUE,
    visit_id INT UNSIGNED NOT NULL,
    patient_id INT UNSIGNED NOT NULL,
    triage_level ENUM('red', 'yellow', 'green', 'black') NOT NULL COMMENT 'Merah=Resusitasi/Gawat Darurat, Kuning=Urgent, Hijau=Non-Urgent, Hitam=DOA',
    arrival_mode ENUM('walk_in', 'ambulance', 'police', 'referral') DEFAULT 'walk_in',
    is_unknown_patient TINYINT(1) DEFAULT 0,
    chief_complaint TEXT NOT NULL,
    airway_status VARCHAR(100) DEFAULT 'Clear',
    breathing_status VARCHAR(100) DEFAULT 'Spontan',
    circulation_status VARCHAR(100) DEFAULT 'Stabil',
    gcs_eye TINYINT UNSIGNED DEFAULT 4,
    gcs_verbal TINYINT UNSIGNED DEFAULT 5,
    gcs_motor TINYINT UNSIGNED DEFAULT 6,
    gcs_total TINYINT UNSIGNED DEFAULT 15,
    systolic INT UNSIGNED NULL,
    diastolic INT UNSIGNED NULL,
    heart_rate INT UNSIGNED NULL,
    respiratory_rate INT UNSIGNED NULL,
    temperature DECIMAL(4,1) NULL,
    oxygen_saturation TINYINT UNSIGNED NULL,
    pain_scale TINYINT UNSIGNED NULL,
    disposition ENUM('in_igd', 'admitted_inpatient', 'discharged', 'referred', 'deceased') DEFAULT 'in_igd',
    triage_notes TEXT,
    triaged_by INT UNSIGNED NULL,
    triaged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (visit_id) REFERENCES patient_visits(id) ON DELETE RESTRICT,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT,
    INDEX idx_triage_level_date (triage_level, triaged_at),
    INDEX idx_triage_disposition (disposition)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS patient_consents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consent_number VARCHAR(25) NOT NULL UNIQUE,
    patient_id INT UNSIGNED NOT NULL,
    visit_id INT UNSIGNED NULL,
    consent_type ENUM('general_consent', 'informed_consent', 'refusal_aps', 'privacy_pdp') NOT NULL,
    procedure_name VARCHAR(200) NULL,
    explanation_summary TEXT NULL,
    decision ENUM('agreed', 'refused') NOT NULL DEFAULT 'agreed',
    signer_name VARCHAR(150) NOT NULL,
    signer_relation VARCHAR(60) NOT NULL DEFAULT 'Pasien Sendiri',
    witness_name VARCHAR(150) NULL,
    doctor_id INT UNSIGNED NULL,
    signed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by INT UNSIGNED NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT,
    FOREIGN KEY (visit_id) REFERENCES patient_visits(id) ON DELETE RESTRICT,
    INDEX idx_consent_patient (patient_id, consent_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bed_transfers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visit_id INT UNSIGNED NOT NULL,
    patient_id INT UNSIGNED NOT NULL,
    from_room_id INT UNSIGNED NULL,
    to_room_id INT UNSIGNED NOT NULL,
    transfer_reason VARCHAR(255) NOT NULL,
    transferred_by INT UNSIGNED NULL,
    transferred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (visit_id) REFERENCES patient_visits(id) ON DELETE RESTRICT,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT,
    FOREIGN KEY (from_room_id) REFERENCES rooms(id) ON DELETE RESTRICT,
    FOREIGN KEY (to_room_id) REFERENCES rooms(id) ON DELETE RESTRICT,
    INDEX idx_transfer_visit (visit_id, transferred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS discharge_summaries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visit_id INT UNSIGNED NOT NULL UNIQUE,
    patient_id INT UNSIGNED NOT NULL,
    admission_diagnosis VARCHAR(255) NOT NULL,
    discharge_diagnosis VARCHAR(255) NOT NULL,
    icd10_discharge_code VARCHAR(20) NULL,
    procedures_performed TEXT NULL,
    hospital_course TEXT NULL,
    discharge_condition ENUM('sembuh', 'membaik', 'belum_sembuh', 'aps', 'dirujuk', 'meninggal') NOT NULL DEFAULT 'membaik',
    take_home_medications TEXT NULL,
    follow_up_instructions TEXT NULL,
    follow_up_date DATE NULL,
    doctor_id INT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (visit_id) REFERENCES patient_visits(id) ON DELETE RESTRICT,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Permission tambahan untuk IGD, Rawat Inap & Consent
INSERT IGNORE INTO permissions (name, display_name, module) VALUES
('inpatient.view', 'Lihat Pasien Rawat Inap', 'inpatient'),
('inpatient.admit', 'Admisi & Transfer Kamar Rawat Inap', 'inpatient'),
('inpatient.discharge', 'Discharge & Resume Medis Rawat Inap', 'inpatient'),
('inpatient.nursing_notes', 'Input Catatan Keperawatan SOAPIE', 'inpatient'),
('emergency.triage', 'Kelola Triase & Pasien IGD', 'emergency'),
('consents.manage', 'Kelola General & Informed Consent', 'consents');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'admin';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'doctor' AND p.name IN ('inpatient.view', 'inpatient.admit', 'inpatient.discharge', 'inpatient.nursing_notes', 'emergency.triage', 'consents.manage');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'nurse' AND p.name IN ('inpatient.view', 'inpatient.admit', 'inpatient.nursing_notes', 'emergency.triage', 'consents.manage');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'receptionist' AND p.name IN ('inpatient.view', 'emergency.triage', 'consents.manage');
