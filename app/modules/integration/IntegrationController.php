<?php

/**
 * IntegrationController
 * Monitors SATUSEHAT (Kemenkes FHIR) and BPJS Kesehatan (VClaim / Antrean Online)
 * configuration status, token cache, and masked diagnostic logs.
 */
class IntegrationController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $this->requirePermission('settings.view');

        $satusehatConfig = [
            'enabled' => (bool) config('satusehat.enabled', false),
            'base_url' => (string) config('satusehat.base_url', ''),
            'org_id' => mask_sensitive((string) config('satusehat.org_id', ''), 3, 3),
            'client_id' => mask_sensitive((string) config('satusehat.client_id', ''), 4, 4),
            'client_secret' => !empty(config('satusehat.client_secret', '')) ? '******** (Terset)' : 'Belum diisi',
        ];

        $bpjsConfig = [
            'enabled' => (bool) config('bpjs.enabled', false),
            'base_url' => (string) config('bpjs.base_url', ''),
            'cons_id' => mask_sensitive((string) config('bpjs.cons_id', ''), 3, 2),
            'secret_key' => !empty(config('bpjs.secret_key', '')) ? '******** (Terset)' : 'Belum diisi',
            'user_key_vclaim' => mask_sensitive((string) config('bpjs.user_key_vclaim', ''), 4, 4),
            'user_key_antrean' => mask_sensitive((string) config('bpjs.user_key_antrean', ''), 4, 4),
        ];

        $tokenSetting = Database::fetchOne(
            "SELECT setting_value FROM system_settings WHERE setting_key = 'satusehat_token_expires' LIMIT 1"
        );
        $tokenExpiresAt = !empty($tokenSetting['setting_value']) && is_numeric($tokenSetting['setting_value'])
            ? date('d-m-Y H:i:s', (int) $tokenSetting['setting_value'])
            : 'Belum ada token tersimpan';

        $syncCounts = [
            'patients_with_ihs' => (int) (Database::fetchOne(
                "SELECT COUNT(*) AS total FROM patients WHERE satusehat_id IS NOT NULL AND satusehat_id != ''"
            )['total'] ?? 0),
            'total_patients' => (int) (Database::fetchOne(
                "SELECT COUNT(*) AS total FROM patients WHERE is_active = 1"
            )['total'] ?? 0),
            'bpjs_patients' => (int) (Database::fetchOne(
                "SELECT COUNT(*) AS total FROM patients WHERE insurance_type = 'bpjs' AND is_active = 1"
            )['total'] ?? 0),
            'online_appointments' => (int) (Database::fetchOne(
                "SELECT COUNT(*) AS total FROM appointments WHERE booking_method = 'online'"
            )['total'] ?? 0),
        ];

        $logs = $this->readMaskedIntegrationLogs();

        $this->view('integration/views/index', [
            'title' => 'Integrasi SATUSEHAT & BPJS - SIMRS',
            'satusehat' => $satusehatConfig,
            'bpjs' => $bpjsConfig,
            'tokenExpiresAt' => $tokenExpiresAt,
            'syncCounts' => $syncCounts,
            'logs' => $logs,
        ]);
    }

    public function testConnection(): void
    {
        $this->requireAuth();
        $this->requirePermission('settings.view');

        if (!isPost()) {
            $this->redirect('integrasi');
            return;
        }

        $this->requireCsrf();
        $target = strtolower(trim((string) $this->post('target', '')));

        try {
            if ($target === 'satusehat') {
                $service = new SatuSehatService();
                $token = $service->getAccessToken();
                if ($token) {
                    $mode = config('satusehat.enabled', false) ? 'Produksi/API' : 'Mode Simulasi (Sandbox Lokal)';
                    $this->setFlash('success', 'Tes koneksi SATUSEHAT berhasil (' . $mode . '). Token tersedia: ' . mask_sensitive((string) $token, 6, 4));
                } else {
                    $this->setFlash('error', 'Tes koneksi SATUSEHAT gagal memperoleh token OAuth2. Periksa kredensial di .env.');
                }
            } elseif ($target === 'bpjs') {
                $service = new BpjsService();
                $resp = $service->checkKepesertaan('0000000000000');
                $code = $resp['metaData']['code'] ?? '500';
                $message = $resp['metaData']['message'] ?? 'Tidak ada respons';
                if ($code === '200') {
                    $this->setFlash('success', 'Tes koneksi BPJS VClaim berhasil: ' . $code . ' - ' . $message);
                } else {
                    $this->setFlash('warning', 'Respons BPJS VClaim: ' . $code . ' - ' . $message);
                }
            } else {
                $this->setFlash('error', 'Target pengujian integrasi tidak dikenal.');
            }
        } catch (Throwable $e) {
            error_log('Integration test failed: ' . $e->getMessage());
            $this->setFlash('error', 'Pengujian integrasi gagal: ' . $e->getMessage());
        }

        $this->redirect('integrasi');
    }

    private function readMaskedIntegrationLogs(): array
    {
        $candidates = [
            'BPJS' => STORAGE_PATH . '/logs/bpjs.log',
            'SatuSehat' => STORAGE_PATH . '/logs/satusehat.log',
        ];

        $entries = [];
        foreach ($candidates as $source => $filePath) {
            if (!is_file($filePath)) {
                continue;
            }
            $lines = @file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!is_array($lines)) {
                continue;
            }
            $slice = array_slice($lines, -12);
            foreach (array_reverse($slice) as $line) {
                if (trim($line, "= \t") === '') {
                    continue;
                }
                // Mask 13-16 digit numbers (NIK/BPJS cards) or tokens before rendering
                $masked = preg_replace('/\b(\d{4})\d{5,9}(\d{3,4})\b/', '$1*****$2', $line);
                $entries[] = [
                    'source' => $source,
                    'line' => $masked,
                ];
            }
        }

        return array_slice($entries, 0, 15);
    }
}
