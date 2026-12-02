<?php

/**
 * Dashboard Controller
 * 
 * Handles main dashboard and statistics
 */

class DashboardController extends Controller
{

    public function index()
    {
        $this->requireAuth();

        $user = $this->getCurrentUser();
        $stats = $this->getStatistics($user);
        $overview = $this->isPatientOnlyUser() ? [] : $this->getOperationalOverview();

        $data = [
            'title' => 'Dashboard - SIMRS',
            'user' => $user,
            'stats' => $stats,
            'overview' => $overview
        ];

        $this->view('dashboard/views/index', $data);
    }

    protected function getOperationalOverview(): array
    {
        $bedSummary = Database::fetchOne(
            "SELECT COALESCE(SUM(capacity), 0) AS total_beds,
                    COALESCE(SUM(available_beds), 0) AS available_beds
             FROM rooms
             WHERE is_active = 1 AND type IN ('inpatient', 'icu')"
        ) ?: ['total_beds' => 0, 'available_beds' => 0];

        $totalBeds = (int) ($bedSummary['total_beds'] ?? 0);
        $availBeds = (int) ($bedSummary['available_beds'] ?? 0);
        $occupiedBeds = max(0, $totalBeds - $availBeds);
        $occupancyPct = $totalBeds > 0 ? (int) round(($occupiedBeds / $totalBeds) * 100) : 0;

        $rooms = Database::fetchAll(
            "SELECT code, name, type, capacity, available_beds
             FROM rooms
             WHERE is_active = 1 AND type IN ('inpatient', 'icu', 'emergency')
             ORDER BY FIELD(type, 'icu', 'emergency', 'inpatient'), available_beds ASC
             LIMIT 6"
        );

        // 7-day patient visit trend
        $trendRows = Database::fetchAll(
            "SELECT DATE(visit_date) AS visit_day, COUNT(*) AS total
             FROM patient_visits
             WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(visit_date)
             ORDER BY visit_day ASC"
        );
        $trendMap = [];
        foreach ($trendRows as $r) {
            $trendMap[$r['visit_day']] = (int) $r['total'];
        }
        $visitTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $visitTrend[] = [
                'date' => $d,
                'label' => date('d/m', strtotime($d)),
                'count' => $trendMap[$d] ?? 0,
            ];
        }

        // Patient insurance / payer mix
        $payerRows = Database::fetchAll(
            "SELECT insurance_type, COUNT(*) AS total
             FROM patients
             WHERE is_active = 1
             GROUP BY insurance_type"
        );
        $payerMap = ['umum' => 0, 'bpjs' => 0, 'asuransi_swasta' => 0];
        foreach ($payerRows as $p) {
            $key = (string) ($p['insurance_type'] ?? 'umum');
            $payerMap[$key] = (int) $p['total'];
        }

        // Latest queues today (or latest registered)
        $recentQueues = Database::fetchAll(
            "SELECT q.id, q.queue_date, q.queue_number, q.queue_type, q.status,
                    pt.medical_record_number, pt.full_name AS patient_name,
                    pl.code AS polyclinic_code, pl.name AS polyclinic_name,
                    u.full_name AS doctor_name
             FROM queues q
             INNER JOIN patients pt ON q.patient_id = pt.id
             INNER JOIN polyclinics pl ON q.polyclinic_id = pl.id
             LEFT JOIN doctors d ON q.doctor_id = d.id
             LEFT JOIN users u ON d.user_id = u.id
             WHERE q.queue_date = CURDATE()
             ORDER BY q.id DESC
             LIMIT 8"
        );

        $lowStock = [];
        try {
            $lowStock = Database::fetchAll(
                "SELECT code, name, total_stock, minimum_stock, stock_status, days_to_expire
                 FROM v_medicine_stock_current
                 WHERE stock_status IN ('low_stock', 'out_of_stock') OR (days_to_expire IS NOT NULL AND days_to_expire <= 60)
                 ORDER BY total_stock ASC
                 LIMIT 5"
            );
        } catch (Throwable $e) {
            $lowStock = [];
        }

        $todayDay = strtolower(date('l'));
        $todaySchedules = Database::fetchAll(
            "SELECT ds.start_time, ds.end_time, ds.quota,
                    u.full_name AS doctor_name, pl.name AS polyclinic_name
             FROM doctor_schedules ds
             INNER JOIN doctors d ON ds.doctor_id = d.id AND d.is_active = 1
             INNER JOIN users u ON d.user_id = u.id
             INNER JOIN polyclinics pl ON ds.polyclinic_id = pl.id
             WHERE ds.is_active = 1 AND ds.day_of_week = ?
             ORDER BY ds.start_time ASC
             LIMIT 6",
            [$todayDay]
        );

        $onlineBookingsToday = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS total FROM appointments
             WHERE booking_method = 'online' AND appointment_date = CURDATE() AND status NOT IN ('cancelled')"
        )['total'] ?? 0);

        return [
            'beds' => [
                'total' => $totalBeds,
                'available' => $availBeds,
                'occupied' => $occupiedBeds,
                'occupancy_pct' => $occupancyPct,
                'rooms' => $rooms,
            ],
            'visit_trend' => $visitTrend,
            'payer_mix' => $payerMap,
            'recent_queues' => $recentQueues,
            'low_stock' => $lowStock,
            'today_schedules' => $todaySchedules,
            'online_bookings_today' => $onlineBookingsToday,
            'satusehat_enabled' => (bool) config('satusehat.enabled', false),
            'bpjs_enabled' => (bool) config('bpjs.enabled', false),
        ];
    }

    protected function getStatistics($user)
    {
        $stats = [];

        $stats['today'] = date('d F Y');
        $stats['current_time'] = date('H:i');

        $stats['today_visits'] = Database::fetchOne(
            "SELECT COUNT(*) as count FROM patient_visits WHERE DATE(visit_date) = CURDATE()"
        )['count'] ?? 0;

        $stats['today_queue'] = Database::fetchOne(
            "SELECT COUNT(*) as count FROM queues WHERE queue_date = CURDATE() AND status = 'waiting'"
        )['count'] ?? 0;

        if (in_array('admin', $user['roles'])) {
            $stats = array_merge($stats, $this->getAdminStats());
        } elseif (in_array('doctor', $user['roles'])) {
            $stats = array_merge($stats, $this->getDoctorStats($user['id']));
        } elseif (in_array('nurse', $user['roles'])) {
            $stats = array_merge($stats, $this->getNurseStats());
        } elseif (in_array('receptionist', $user['roles'])) {
            $stats = array_merge($stats, $this->getReceptionistStats());
        } elseif (in_array('lab_staff', $user['roles'])) {
            $stats = array_merge($stats, $this->getLabStats());
        } elseif (in_array('pharmacist', $user['roles'])) {
            $stats = array_merge($stats, $this->getPharmacyStats());
        } elseif (in_array('cashier', $user['roles'])) {
            $stats = array_merge($stats, $this->getCashierStats());
        }

        return $stats;
    }

    protected function getAdminStats()
    {
        return [
            'total_patients' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM patients WHERE is_active = 1"
            )['count'] ?? 0,

            'active_employees' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM employees WHERE employment_status = 'active'"
            )['count'] ?? 0,

            'unpaid_invoices' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM invoices WHERE payment_status = 'unpaid'"
            )['count'] ?? 0,

            'outstanding_amount' => Database::fetchOne(
                "SELECT SUM(outstanding_amount) as total FROM invoices WHERE payment_status = 'unpaid'"
            )['total'] ?? 0,

            'today_revenue' => Database::fetchOne(
                "SELECT SUM(amount) as total FROM payments 
                 WHERE DATE(payment_date) = CURDATE() AND payment_status = 'approved'"
            )['total'] ?? 0,

            'pending_appointments' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM appointments 
                 WHERE appointment_date = CURDATE() AND status IN ('scheduled', 'confirmed')"
            )['count'] ?? 0
        ];
    }

    protected function getDoctorStats($userId)
    {
        $doctor = Database::fetchOne("SELECT id FROM doctors WHERE user_id = ?", [$userId]);

        if (!$doctor) {
            return [];
        }

        return [
            'my_appointments_today' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM appointments 
                 WHERE doctor_id = ? AND appointment_date = CURDATE() 
                 AND status IN ('scheduled', 'confirmed')",
                [$doctor['id']]
            )['count'] ?? 0,

            'my_queue_today' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM queues 
                 WHERE doctor_id = ? AND queue_date = CURDATE() AND status = 'waiting'",
                [$doctor['id']]
            )['count'] ?? 0,

            'pending_medical_records' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM medical_records 
                 WHERE doctor_id = ? AND record_status = 'draft'",
                [$doctor['id']]
            )['count'] ?? 0,

            'my_patients_today' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM patient_visits 
                 WHERE doctor_id = ? AND DATE(visit_date) = CURDATE()",
                [$doctor['id']]
            )['count'] ?? 0
        ];
    }

    protected function getNurseStats()
    {
        return [
            'inpatients' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM patient_visits 
                 WHERE visit_type = 'inpatient' AND visit_status IN ('ongoing', 'waiting')"
            )['count'] ?? 0,

            'emergency_patients' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM patient_visits 
                 WHERE visit_type = 'emergency' AND DATE(visit_date) = CURDATE()"
            )['count'] ?? 0
        ];
    }

    protected function getReceptionistStats()
    {
        return [
            'today_registrations' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM patient_visits WHERE DATE(visit_date) = CURDATE()"
            )['count'] ?? 0,

            'new_patients_today' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM patients WHERE DATE(registration_date) = CURDATE()"
            )['count'] ?? 0
        ];
    }

    protected function getLabStats()
    {
        return [
            'pending_lab_orders' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM lab_orders WHERE order_status = 'pending'"
            )['count'] ?? 0,

            'in_progress_orders' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM lab_orders WHERE order_status = 'in_progress'"
            )['count'] ?? 0,

            'completed_today' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM lab_orders 
                 WHERE order_status = 'completed' AND DATE(completed_at) = CURDATE()"
            )['count'] ?? 0
        ];
    }

    protected function getPharmacyStats()
    {
        return [
            'pending_prescriptions' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM prescriptions WHERE status = 'pending'"
            )['count'] ?? 0,

            'low_stock_medicines' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM v_medicine_stock_current 
                 WHERE stock_status IN ('low_stock', 'out_of_stock')"
            )['count'] ?? 0,

            'dispensed_today' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM prescriptions 
                 WHERE status = 'dispensed' AND DATE(dispensed_at) = CURDATE()"
            )['count'] ?? 0
        ];
    }

    protected function getCashierStats()
    {
        return [
            'unpaid_invoices' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM invoices WHERE payment_status = 'unpaid'"
            )['count'] ?? 0,

            'today_payments' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM payments 
                 WHERE DATE(payment_date) = CURDATE() AND payment_status = 'approved'"
            )['count'] ?? 0,

            'today_revenue' => Database::fetchOne(
                "SELECT SUM(amount) as total FROM payments 
                 WHERE DATE(payment_date) = CURDATE() AND payment_status = 'approved'"
            )['total'] ?? 0
        ];
    }

    public function recentActivities()
    {
        $this->requireAuth();
        $this->requirePermission('audit.view');

        $activities = Database::fetchAll(
            "SELECT * FROM v_recent_activities LIMIT 50"
        );

        $this->json([
            'success' => true,
            'data' => $activities
        ]);
    }

    public function profile()
    {
        $this->requireAuth();
        $user = $this->getCurrentUser();
        $userData = Database::fetchOne("SELECT * FROM users WHERE id = ?", [$user['id']]);

        $data = [
            'title' => 'Profil Saya - SIMRS',
            'user' => $userData
        ];

        $this->view('dashboard/views/profile', $data);
    }

    public function updateProfile()
    {
        $this->requireAuth();

        if (!isPost()) {
            $this->redirect('profile');
        }

        $this->requireCsrf();

        $userId = Auth::id();
        $fullName = $this->post('full_name');
        $email = $this->post('email');
        $phone = $this->post('phone');

        $errors = $this->validate([
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone
        ], [
            'full_name' => 'required|min:3',
            'email' => 'required|email',
            'phone' => 'required'
        ]);

        if (!empty($errors)) {
            $this->setFlash('error', 'Validasi gagal: ' . implode(', ', $errors));
            $this->redirect('profile');
        }

        $existingEmail = Database::fetchOne(
            "SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1",
            [$email, $userId]
        );
        if ($existingEmail) {
            $this->setFlash('error', 'Email sudah digunakan oleh akun lain.');
            $this->redirect('profile');
        }

        try {
            Database::update('users', [
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'updated_at' => date('Y-m-d H:i:s')
            ], ['id' => $userId]);

            $_SESSION['full_name'] = $fullName;
            $_SESSION['email'] = $email;

            $this->logAudit('update', 'auth', 'users', $userId, 'Update profil pribadi');

            $this->setFlash('success', 'Profil berhasil diperbarui');
            $this->redirect('profile');
        } catch (Exception $e) {
            error_log("Failed to update profile: " . $e->getMessage());
            $this->setFlash('error', 'Gagal memperbarui profil');
            $this->redirect('profile');
        }
    }
}
