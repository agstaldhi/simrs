<?php

use PHPUnit\Framework\TestCase;

class HospitalWorkflowsP3Test extends TestCase
{
    protected function tearDown(): void
    {
        if (Database::getConnection()->inTransaction()) {
            Database::rollback();
        }
    }

    public function testMigration0006SchemaAndPatientUserLinkExist(): void
    {
        $requiredTables = [
            'emergency_triages',
            'patient_consents',
            'bed_transfers',
            'discharge_summaries',
            'payment_refunds',
            'service_tariffs',
        ];

        foreach ($requiredTables as $table) {
            $this->assertTrue(
                Database::tableExists($table),
                "Expected table '{$table}' from migration 0006 to exist."
            );
        }

        $patientColumns = Database::getTableColumns('patients');
        $columnNames = array_column($patientColumns, 'Field');
        $this->assertContains('user_id', $columnNames);
        $this->assertContains('nik_hash', $columnNames);
        $this->assertContains('insurance_number_hash', $columnNames);
    }

    public function testInpatientAdmitTransferAndDischargeWorkflow(): void
    {
        if (Database::getConnection()->inTransaction()) {
            Database::rollback();
        }

        $uniqueSuffix = (string) mt_rand(100000, 999999);
        $patientId = null;
        $room1Id = null;
        $room2Id = null;
        $visitId = null;

        try {
            $doctor = Database::fetchOne("SELECT id FROM doctors ORDER BY id ASC LIMIT 1");
            $this->assertNotEmpty($doctor, 'Seed doctors data is required for inpatient test.');

            $patientId = (int) Database::insert('patients', [
                'medical_record_number' => 'RM-P3-' . $uniqueSuffix,
                'full_name' => 'Pasien Uji Rawat Inap P3',
                'gender' => 'male',
                'birth_date' => '1988-03-12',
                'phone' => '081299990001',
                'address' => 'Jl. Pengujian No. 1',
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $room1Id = (int) Database::insert('rooms', [
                'code' => 'P3-A-' . $uniqueSuffix,
                'name' => 'Ruang Uji A',
                'type' => 'inpatient',
                'floor' => '2',
                'capacity' => 2,
                'available_beds' => 2,
                'is_active' => 1,
            ]);

            $room2Id = (int) Database::insert('rooms', [
                'code' => 'P3-B-' . $uniqueSuffix,
                'name' => 'Ruang Uji B',
                'type' => 'inpatient',
                'floor' => '3',
                'capacity' => 2,
                'available_beds' => 2,
                'is_active' => 1,
            ]);

            $inpatientModel = new InpatientModel();

            $visitId = (int) $inpatientModel->admitPatient([
                'patient_id' => $patientId,
                'doctor_id' => (int) $doctor['id'],
                'room_id' => $room1Id,
                'visit_date' => date('Y-m-d H:i:s'),
                'payment_method' => 'cash',
                'chief_complaint' => 'Observasi rawat inap uji',
            ]);

            $this->assertGreaterThan(0, $visitId);
            $room1AfterAdmit = Database::fetchOne("SELECT available_beds FROM rooms WHERE id = ?", [$room1Id]);
            $this->assertSame(1, (int) $room1AfterAdmit['available_beds']);

            $transferred = $inpatientModel->transferBed($visitId, $room2Id, 'Pindah ruang uji');
            $this->assertTrue($transferred);

            $room1AfterTransfer = Database::fetchOne("SELECT available_beds FROM rooms WHERE id = ?", [$room1Id]);
            $room2AfterTransfer = Database::fetchOne("SELECT available_beds FROM rooms WHERE id = ?", [$room2Id]);
            $this->assertSame(2, (int) $room1AfterTransfer['available_beds']);
            $this->assertSame(1, (int) $room2AfterTransfer['available_beds']);

            $transferRow = Database::fetchOne(
                "SELECT * FROM bed_transfers WHERE visit_id = ? ORDER BY id DESC LIMIT 1",
                [$visitId]
            );
            $this->assertNotEmpty($transferRow);
            $this->assertSame($room1Id, (int) $transferRow['from_room_id']);
            $this->assertSame($room2Id, (int) $transferRow['to_room_id']);

            $discharged = $inpatientModel->dischargePatient($visitId, 'Kondisi stabil');
            $this->assertTrue($discharged);

            $room2AfterDischarge = Database::fetchOne("SELECT available_beds FROM rooms WHERE id = ?", [$room2Id]);
            $this->assertSame(2, (int) $room2AfterDischarge['available_beds']);

            $visitAfter = Database::fetchOne("SELECT visit_status, length_of_stay, room_id FROM patient_visits WHERE id = ?", [$visitId]);
            $this->assertSame('completed', $visitAfter['visit_status']);
            $this->assertGreaterThanOrEqual(1, (int) $visitAfter['length_of_stay']);
            $this->assertSame($room2Id, (int) $visitAfter['room_id']);

            $invoice = Database::fetchOne("SELECT * FROM invoices WHERE visit_id = ? LIMIT 1", [$visitId]);
            $this->assertNotEmpty($invoice);

            $activeRoomTariff = Database::fetchOne(
                "SELECT id, tariff_general, tariff_class_3 FROM service_tariffs
                 WHERE category = 'room' AND is_active = 1
                 ORDER BY (code = 'ROOM-STD') DESC, id ASC LIMIT 1"
            );
            if ($activeRoomTariff && (float) ($activeRoomTariff['tariff_general'] ?? $activeRoomTariff['tariff_class_3'] ?? 0) > 0) {
                $roomItem = Database::fetchOne(
                    "SELECT * FROM invoice_items WHERE invoice_id = ? AND item_type = 'room' LIMIT 1",
                    [$invoice['id']]
                );
                $this->assertNotEmpty($roomItem, 'Discharge should bill room accommodation when active room tariff exists.');
                $this->assertGreaterThan(0, (float) $invoice['total_amount']);
            }
        } finally {
            if (Database::getConnection()->inTransaction()) {
                Database::rollback();
            }
            if ($visitId) {
                $invIds = Database::fetchAll("SELECT id FROM invoices WHERE visit_id = ?", [$visitId]);
                foreach ($invIds as $invRow) {
                    Database::delete('invoice_items', ['invoice_id' => $invRow['id']]);
                    Database::delete('invoices', ['id' => $invRow['id']]);
                }
                Database::delete('bed_transfers', ['visit_id' => $visitId]);
                Database::delete('patient_visits', ['id' => $visitId]);
            }
            if ($patientId) {
                Database::delete('patients', ['id' => $patientId]);
            }
            if ($room1Id) {
                Database::delete('rooms', ['id' => $room1Id]);
            }
            if ($room2Id) {
                Database::delete('rooms', ['id' => $room2Id]);
            }
        }
    }

    public function testBillingAddItemPaymentAndRefundRecalculation(): void
    {
        Database::beginTransaction();

        $uniqueSuffix = (string) mt_rand(100000, 999999);
        $doctor = Database::fetchOne("SELECT id FROM doctors ORDER BY id ASC LIMIT 1");
        $user = Database::fetchOne("SELECT id FROM users ORDER BY id ASC LIMIT 1");
        $this->assertNotEmpty($doctor);
        $this->assertNotEmpty($user);

        $patientId = (int) Database::insert('patients', [
            'medical_record_number' => 'RM-BL-' . $uniqueSuffix,
            'full_name' => 'Pasien Uji Billing P3',
            'gender' => 'female',
            'birth_date' => '1992-08-20',
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $visitId = (int) Database::insert('patient_visits', [
            'patient_id' => $patientId,
            'doctor_id' => (int) $doctor['id'],
            'visit_type' => 'outpatient',
            'visit_date' => date('Y-m-d H:i:s'),
            'visit_number' => 'V-P3-' . $uniqueSuffix,
            'visit_status' => 'ongoing',
            'payment_method' => 'cash',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Start from a clean zero-amount invoice so line-item math is deterministic
        $invoiceId = (int) Database::insert('invoices', [
            'invoice_number' => 'INV-P3-' . $uniqueSuffix,
            'patient_id' => $patientId,
            'visit_id' => $visitId,
            'invoice_date' => date('Y-m-d H:i:s'),
            'due_date' => date('Y-m-d', strtotime('+7 days')),
            'invoice_type' => 'outpatient',
            'payment_status' => 'unpaid',
            'subtotal' => 0,
            'total_amount' => 0,
            'paid_amount' => 0,
            'outstanding_amount' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $updatedInvoice = BillingService::addItemAndRecalculate($visitId, [
            'item_type' => 'procedure',
            'item_code' => 'TIND-01',
            'item_name' => 'Tindakan Uji',
            'quantity' => 2,
            'unit_price' => 75000,
        ]);

        $this->assertSame($invoiceId, (int) $updatedInvoice['id']);
        $this->assertEquals(150000.0, (float) $updatedInvoice['total_amount']);
        $this->assertEquals(150000.0, (float) $updatedInvoice['outstanding_amount']);
        $this->assertSame('unpaid', $updatedInvoice['payment_status']);

        $paymentId = (int) Database::insert('payments', [
            'payment_number' => 'PAY-P3-' . $uniqueSuffix,
            'invoice_id' => $invoiceId,
            'patient_id' => $patientId,
            'payment_date' => date('Y-m-d H:i:s'),
            'payment_method' => 'cash',
            'amount' => 150000,
            'payment_status' => 'approved',
            'received_by' => (int) $user['id'],
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Database::update('invoices', ['paid_amount' => 150000], ['id' => $invoiceId]);
        $paidInvoice = BillingService::recalculateInvoice($invoiceId);
        $this->assertSame('paid', $paidInvoice['payment_status']);
        $this->assertEquals(0.0, (float) $paidInvoice['outstanding_amount']);

        // Refund payment and verify totals revert cleanly
        $refundId = (int) Database::insert('payment_refunds', [
            'refund_number' => 'RFD-P3-' . $uniqueSuffix,
            'payment_id' => $paymentId,
            'invoice_id' => $invoiceId,
            'patient_id' => $patientId,
            'refund_date' => date('Y-m-d H:i:s'),
            'refund_amount' => 150000,
            'refund_method' => 'cash',
            'reason' => 'Pembatalan uji',
            'approved_by' => (int) $user['id'],
            'approved_at' => date('Y-m-d H:i:s'),
            'created_by' => (int) $user['id'],
        ]);
        $this->assertGreaterThan(0, $refundId);

        Database::update('payments', ['payment_status' => 'cancelled'], ['id' => $paymentId]);
        Database::update('invoices', ['paid_amount' => 0], ['id' => $invoiceId]);
        $afterRefund = BillingService::recalculateInvoice($invoiceId);

        $this->assertSame('unpaid', $afterRefund['payment_status']);
        $this->assertEquals(150000.0, (float) $afterRefund['outstanding_amount']);
    }

    public function testP3RoutesAndControllerMethodsResolveProperlyOnPhp85(): void
    {
        $controllerChecks = [
            'EmergencyController' => ['index', 'triage', 'storeTriage', 'updateDisposition'],
            'ConsentController' => ['index', 'store'],
            'PatientController' => ['storeAllergy', 'deactivateAllergy'],
            'MedicalRecordController' => ['storePrescription', 'storeLabOrder'],
            'InpatientController' => ['transferBed', 'storeDischargeSummary'],
            'BillingController' => ['tariffs', 'storeTariff', 'addInvoiceItem', 'updateSplitBilling', 'refundPayment'],
            'InventoryController' => ['addPurchaseOrderItem', 'receivePurchaseOrder'],
        ];

        foreach ($controllerChecks as $className => $methods) {
            $this->assertTrue(class_exists($className), "Controller {$className} must autoload.");
            foreach ($methods as $methodName) {
                $this->assertTrue(
                    method_exists($className, $methodName),
                    "Method {$className}::{$methodName} must exist."
                );
                $ref = new ReflectionMethod($className, $methodName);
                $this->assertTrue(
                    $ref->isPublic(),
                    "Method {$className}::{$methodName} must be public for Router dispatch."
                );
            }
        }

        // Verify parameterized P3 routes dispatch without PHP 8.5 named-argument errors
        $router = new Router();
        $captured = [];
        $router->post('/emergency/disposition/{id}', function ($id) use (&$captured) {
            $captured['disposition'] = $id;
        });
        $router->post('/billing/payments/refund/{id}', function ($id) use (&$captured) {
            $captured['refund'] = $id;
        });
        $router->post('/inventory/purchase-orders/receive/{id}', function ($id) use (&$captured) {
            $captured['receive'] = $id;
        });

        $router->dispatch('POST', '/emergency/disposition/42');
        $router->dispatch('POST', '/billing/payments/refund/99');
        $router->dispatch('POST', '/inventory/purchase-orders/receive/15');

        $this->assertSame('42', $captured['disposition']);
        $this->assertSame('99', $captured['refund']);
        $this->assertSame('15', $captured['receive']);

        // Confirm routes.php registers all expected P3 route strings
        $routesSource = file_get_contents(__DIR__ . '/../../app/routes.php');
        foreach ([
            '/emergency/disposition/{id}',
            '/consent/store',
            '/patient/allergy/store/{id}',
            '/medical-record/prescription/store/{id}',
            '/inpatient/transfer/{id}',
            '/billing/tariffs/store',
            '/billing/payments/refund/{id}',
            '/inventory/purchase-orders/receive/{id}',
        ] as $routePath) {
            $this->assertStringContainsString($routePath, $routesSource);
        }
    }
}
