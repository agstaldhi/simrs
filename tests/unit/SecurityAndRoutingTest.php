<?php

use PHPUnit\Framework\TestCase;

class SecurityAndRoutingTest extends TestCase
{
    public function testRouterParameterizedRoutesOnPhp85()
    {
        $router = new Router();
        $captured = null;

        $router->get('/patient/detail/{id}', function ($patientId) use (&$captured) {
            $captured = $patientId;
        });

        $router->dispatch('GET', '/patient/detail/123');
        $this->assertSame('123', $captured);
    }

    public function testRouterNestedGroupAndPerRouteMiddleware()
    {
        $router = new Router();
        $captured = null;

        $router->group(['prefix' => '/api'], function ($r) use (&$captured) {
            $r->group(['prefix' => '/v1'], function ($r2) use (&$captured) {
                $r2->get('/items/{code}', function ($code) use (&$captured) {
                    $captured = $code;
                });
            });
        });

        $router->dispatch('GET', '/api/v1/items/OBT-01');
        $this->assertSame('OBT-01', $captured);
    }

    public function testEnvHelperReadsDotenvPopulatedVariables()
    {
        $this->assertNotEmpty(env('DB_ENCRYPTION_KEY'));
        $this->assertNotEmpty(env('DB_BACKUP_KEY'));
    }

    public function testCryptV2AuthenticatedGcmAndLegacyCbcCompatibility()
    {
        $plain = '3201012345670001';
        $encryptedV2 = Crypt::encrypt($plain);

        $this->assertStringStartsWith('v2:', $encryptedV2);
        $this->assertSame($plain, Crypt::decrypt($encryptedV2));

        // Tampered v2 ciphertext must fail authentication and return null
        $tampered = substr($encryptedV2, 0, -2) . 'AA';
        $this->assertNull(Crypt::decrypt($tampered));

        // Legacy AES-256-CBC ciphertext must still decrypt seamlessly
        $legacyKey = hash('sha256', env('DB_ENCRYPTION_KEY'), true);
        $iv = random_bytes(openssl_cipher_iv_length('AES-256-CBC'));
        $legacyRaw = openssl_encrypt($plain, 'AES-256-CBC', $legacyKey, OPENSSL_RAW_DATA, $iv);
        $legacyCiphertext = base64_encode($iv . $legacyRaw);
        $this->assertSame($plain, Crypt::decrypt($legacyCiphertext));
    }

    public function testCsrfAcceptsHeaderAndRejectsQueryParam()
    {
        $token = CSRF::generate();
        $_POST = [];
        $_GET['_token'] = $token;
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);

        $this->assertFalse(CSRF::verify());

        $_SERVER['HTTP_X_CSRF_TOKEN'] = $token;
        $this->assertTrue(CSRF::verify());

        unset($_GET['_token'], $_SERVER['HTTP_X_CSRF_TOKEN']);
    }

    public function testValidatorHandlesZeroStringsAndMatchesMessage()
    {
        $errors = Validator::validate(
            ['status' => '0', 'password' => 'Secret123', 'confirm_password' => 'Mismatch'],
            ['status' => 'in:1,2', 'confirm_password' => 'matches:password']
        );

        $this->assertArrayHasKey('status', $errors);
        $this->assertArrayHasKey('confirm_password', $errors);
        $this->assertStringContainsString('Password', $errors['confirm_password']);
        $this->assertStringNotContainsString('Confirm Password harus sama dengan Confirm Password', $errors['confirm_password']);
    }

    public function testVisitAndBillingServiceLifecycleInTransaction()
    {
        Database::beginTransaction();
        try {
            $rmNumber = 'RM-TEST-' . random_int(10000, 99999);
            $patientId = (int) Database::insert('patients', [
                'medical_record_number' => $rmNumber,
                'full_name' => 'Billing Flow Test Patient',
                'gender' => 'male',
                'birth_date' => '1991-03-10',
                'insurance_type' => 'umum',
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $poly = Database::fetchOne("SELECT id FROM polyclinics WHERE is_active = 1 LIMIT 1");
            $doctor = Database::fetchOne("SELECT id FROM doctors WHERE is_active = 1 LIMIT 1");
            $this->assertNotEmpty($poly);
            $this->assertNotEmpty($doctor);

            $visitId = VisitService::ensureOutpatientVisit([
                'patient_id' => $patientId,
                'polyclinic_id' => $poly['id'],
                'doctor_id' => $doctor['id'],
                'chief_complaint' => 'Demam 2 hari',
            ]);
            $this->assertGreaterThan(0, $visitId);

            $invoice = BillingService::addItemAndRecalculate($visitId, [
                'item_type' => 'laboratory',
                'item_code' => 'LAB-TEST',
                'item_name' => 'Darah Lengkap',
                'quantity' => 1,
                'unit_price' => 150000,
                'reference_id' => 999999,
            ]);

            $this->assertGreaterThanOrEqual(150000, (float) $invoice['total_amount']);
            $this->assertSame('unpaid', $invoice['payment_status']);
        } finally {
            if (Database::getConnection()->inTransaction()) {
                Database::rollback();
            }
        }
    }
}
