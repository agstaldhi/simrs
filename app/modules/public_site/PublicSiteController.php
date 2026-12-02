<?php

require_once __DIR__ . '/PublicSiteModel.php';

/**
 * PublicSiteController
 * Public-facing hospital website integrated directly with SIMRS database.
 */
class PublicSiteController extends Controller
{
    private PublicSiteModel $publicModel;

    public function __construct()
    {
        $this->publicModel = new PublicSiteModel();
    }

    /**
     * Beranda rumah sakit (/)
     */
    public function index(): void
    {
        $hospital = $this->publicModel->getHospitalInfo();
        $summary = $this->publicModel->getLiveSummary();
        $polyclinics = $this->publicModel->getActivePolyclinicsWithStats();
        $beds = $this->publicModel->getBedAvailabilitySummary();
        $todayDoctors = $this->publicModel->getTodayDoctorHighlights(6);

        $this->renderPublic('public_site/views/index', [
            'title' => ($hospital['name'] ?? 'Rumah Sakit') . ' - Layanan Kesehatan Terpadu',
            'activePublicNav' => 'home',
            'hospital' => $hospital,
            'summary' => $summary,
            'polyclinics' => $polyclinics,
            'beds' => $beds,
            'todayDoctors' => $todayDoctors,
        ]);
    }

    /**
     * Layanan Medis (/layanan)
     */
    public function services(): void
    {
        $hospital = $this->publicModel->getHospitalInfo();
        $polyclinics = $this->publicModel->getActivePolyclinicsWithStats();
        $beds = $this->publicModel->getBedAvailabilitySummary();

        $this->renderPublic('public_site/views/services', [
            'title' => 'Layanan Medis & Ketersediaan Tempat Tidur - ' . ($hospital['name'] ?? 'SIMRS'),
            'activePublicNav' => 'services',
            'hospital' => $hospital,
            'polyclinics' => $polyclinics,
            'beds' => $beds,
        ]);
    }

    /**
     * Jadwal Dokter (/jadwal-dokter)
     */
    public function doctors(): void
    {
        $hospital = $this->publicModel->getHospitalInfo();
        $polyclinics = $this->publicModel->getActivePolyclinicsWithStats();

        $polyclinicId = isset($_GET['polyclinic_id']) && $_GET['polyclinic_id'] !== '' ? (int) $_GET['polyclinic_id'] : null;
        $day = isset($_GET['day']) && $_GET['day'] !== '' ? trim((string) $_GET['day']) : null;
        $search = isset($_GET['search']) ? trim((string) $_GET['search']) : null;

        $doctors = $this->publicModel->getDoctorsWithSchedules($polyclinicId, $day, $search);

        $this->renderPublic('public_site/views/doctors', [
            'title' => 'Jadwal Praktik Dokter - ' . ($hospital['name'] ?? 'SIMRS'),
            'activePublicNav' => 'doctors',
            'hospital' => $hospital,
            'polyclinics' => $polyclinics,
            'doctors' => $doctors,
            'filters' => [
                'polyclinic_id' => $polyclinicId,
                'day' => $day,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Form Pendaftaran Online (/daftar-online)
     */
    public function booking(): void
    {
        $hospital = $this->publicModel->getHospitalInfo();
        $polyclinics = $this->publicModel->getActivePolyclinicsWithStats();
        $doctors = $this->publicModel->getDoctorsWithSchedules();

        $preselectDoctorId = isset($_GET['doctor_id']) ? (int) $_GET['doctor_id'] : 0;
        $preselectPolyId = isset($_GET['polyclinic_id']) ? (int) $_GET['polyclinic_id'] : 0;
        $bookingResult = Session::get('public_booking_receipt');
        if ($bookingResult !== null) {
            Session::remove('public_booking_receipt');
        }

        $this->renderPublic('public_site/views/booking', [
            'title' => 'Pendaftaran Pasien & Janji Temu Online - ' . ($hospital['name'] ?? 'SIMRS'),
            'activePublicNav' => 'booking',
            'hospital' => $hospital,
            'polyclinics' => $polyclinics,
            'doctors' => $doctors,
            'preselectDoctorId' => $preselectDoctorId,
            'preselectPolyId' => $preselectPolyId,
            'bookingResult' => $bookingResult,
        ]);
    }

    /**
     * Proses Submit Pendaftaran Online (POST /daftar-online/submit)
     */
    public function submitBooking(): void
    {
        if (!isPost()) {
            $this->redirect('daftar-online');
            return;
        }

        $this->requireCsrf();

        if (empty($_POST['consent_pdp'])) {
            $this->setFlash('error', 'Harap centang persetujuan pemrosesan data medis sesuai UU PDP No. 27 Tahun 2022.');
            $this->redirect('daftar-online');
            return;
        }

        try {
            $receipt = $this->publicModel->createOnlineBooking($_POST);
            Session::set('public_booking_receipt', $receipt);
            $this->setFlash('success', 'Pendaftaran online berhasil dicatat ke sistem rumah sakit. Kode booking Anda: ' . $receipt['appointment_number']);
        } catch (Throwable $e) {
            $this->setFlash('error', $e->getMessage());
        }

        $this->redirect('daftar-online');
    }

    /**
     * Cek Status Booking & Monitor Antrean Poliklinik (/cek-antrean)
     */
    public function queueStatus(): void
    {
        $hospital = $this->publicModel->getHospitalInfo();
        $queueBoard = $this->publicModel->getPublicQueueBoard();
        $bookingCode = isset($_GET['code']) ? trim((string) $_GET['code']) : '';
        $lookupResult = $bookingCode !== '' ? $this->publicModel->lookupAppointment($bookingCode) : null;

        $this->renderPublic('public_site/views/queue_status', [
            'title' => 'Cek Kode Booking & Monitor Antrean - ' . ($hospital['name'] ?? 'SIMRS'),
            'activePublicNav' => 'queue',
            'hospital' => $hospital,
            'queueBoard' => $queueBoard,
            'bookingCode' => $bookingCode,
            'lookupResult' => $lookupResult,
        ]);
    }

    /**
     * Kebijakan Privasi UU PDP (/privasi)
     */
    public function privacy(): void
    {
        $hospital = $this->publicModel->getHospitalInfo();

        $this->renderPublic('public_site/views/privacy', [
            'title' => 'Kebijakan Privasi & Pelindungan Data Pribadi - ' . ($hospital['name'] ?? 'SIMRS'),
            'activePublicNav' => '',
            'hospital' => $hospital,
        ]);
    }

    /**
     * Syarat & Ketentuan Layanan (/syarat)
     */
    public function terms(): void
    {
        $hospital = $this->publicModel->getHospitalInfo();

        $this->renderPublic('public_site/views/terms', [
            'title' => 'Syarat & Ketentuan Layanan Pasien - ' . ($hospital['name'] ?? 'SIMRS'),
            'activePublicNav' => '',
            'hospital' => $hospital,
        ]);
    }

    /**
     * Render public view inside public_layout template.
     */
    private function renderPublic(string $viewPath, array $data = []): void
    {
        extract($data);
        $viewFile = APP_PATH . '/modules/' . $viewPath . '.php';
        if (!file_exists($viewFile)) {
            throw new RuntimeException("Public view not found: {$viewFile}");
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        require APP_PATH . '/templates/public_layout.php';
    }
}
