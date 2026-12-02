<?php
$user = Auth::user();
$hospitalInfo = Database::fetchOne("SELECT name, city FROM hospital_info ORDER BY id ASC LIMIT 1");
$brandTitle = $hospitalInfo['name'] ?? 'SIMRS';
$brandSub = $hospitalInfo['city'] ?? 'Portal Internal';

$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$isRoute = static function (string $prefix) use ($currentUri): bool {
    $clean = '/' . ltrim($prefix, '/');
    return strpos($currentUri, $clean) !== false;
};
?>
<aside class="sidebar" id="sidebar" role="navigation" aria-label="Navigasi SIMRS">
    <div class="sidebar-header">
        <a href="<?= url('dashboard') ?>" class="sidebar-brand">
            <span class="brand-mark">
                <?= lucide_icon('heart-pulse', '', 20) ?>
            </span>
            <span class="brand-text-wrap">
                <span class="brand-title"><?= e($brandTitle) ?></span>
                <span class="brand-subtitle"><?= e($brandSub) ?></span>
            </span>
        </a>
        <button type="button" class="icon-btn mobile-menu-toggle" id="mobileMenuClose" aria-label="Tutup navigasi">
            <?= lucide_icon('x', '', 18) ?>
        </button>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">UTAMA</div>
        <ul class="nav-menu">
            <li class="nav-item <?= $isRoute('dashboard') ? 'active' : '' ?>">
                <a href="<?= url('dashboard') ?>" class="nav-link <?= $isRoute('dashboard') ? 'active' : '' ?>">
                    <?= lucide_icon('layout-dashboard', '', 18) ?>
                    <span>Dashboard</span>
                </a>
            </li>
        </ul>

        <?php if (Auth::can('patients.view') || Auth::can('appointments.view') || Auth::can('medical_records.view')): ?>
            <div class="nav-section-label">PELAYANAN</div>
            <ul class="nav-menu">
                <?php if (Auth::can('patients.view')): ?>
                    <li class="nav-item has-submenu <?= $isRoute('/patient') ? 'active open' : '' ?>">
                        <a href="<?= url('patient') ?>" class="nav-link <?= $isRoute('/patient') ? 'active' : '' ?>">
                            <?= lucide_icon('users', '', 18) ?>
                            <span>Pasien</span>
                            <button type="button" class="menu-arrow icon-btn" style="width:28px;height:28px;border:0;background:transparent;" aria-label="Submenu Pasien" aria-expanded="<?= $isRoute('/patient') ? 'true' : 'false' ?>">
                                <?= lucide_icon('chevron-right', '', 15) ?>
                            </button>
                        </a>
                        <ul class="nav-submenu">
                            <li><a href="<?= url('patient') ?>" class="nav-link"><span>Daftar Pasien</span></a></li>
                            <?php if (Auth::can('patients.create')): ?>
                                <li><a href="<?= url('patient/create') ?>" class="nav-link"><span>Registrasi Pasien</span></a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if (Auth::can('appointments.view')): ?>
                    <li class="nav-item has-submenu <?= ($isRoute('/appointment') || $isRoute('/queue') || $isRoute('/schedule')) ? 'active open' : '' ?>">
                        <a href="<?= url('appointment') ?>" class="nav-link <?= ($isRoute('/appointment') || $isRoute('/queue') || $isRoute('/schedule')) ? 'active' : '' ?>">
                            <?= lucide_icon('calendar', '', 18) ?>
                            <span>Antrean &amp; Janji Temu</span>
                            <button type="button" class="menu-arrow icon-btn" style="width:28px;height:28px;border:0;background:transparent;" aria-label="Submenu Janji Temu" aria-expanded="<?= ($isRoute('/appointment') || $isRoute('/queue') || $isRoute('/schedule')) ? 'true' : 'false' ?>">
                                <?= lucide_icon('chevron-right', '', 15) ?>
                            </button>
                        </a>
                        <ul class="nav-submenu">
                            <li><a href="<?= url('queue') ?>" class="nav-link"><span>Antrean Poliklinik</span></a></li>
                            <li><a href="<?= url('appointment') ?>" class="nav-link"><span>Daftar Janji Temu</span></a></li>
                            <li><a href="<?= url('appointment/create') ?>" class="nav-link"><span>Buat Janji Temu</span></a></li>
                            <li><a href="<?= url('schedule') ?>" class="nav-link"><span>Jadwal Dokter</span></a></li>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if (Auth::can('emergency.triage') || Auth::can('patients.view')): ?>
                    <li class="nav-item <?= $isRoute('/emergency') ? 'active' : '' ?>">
                        <a href="<?= url('emergency') ?>" class="nav-link <?= $isRoute('/emergency') ? 'active' : '' ?>">
                            <?= lucide_icon('siren', '', 18) ?>
                            <span>IGD &amp; Triase</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (Auth::can('medical_records.view')): ?>
                    <li class="nav-item <?= $isRoute('/medical-record') ? 'active' : '' ?>">
                        <a href="<?= url('medical-record') ?>" class="nav-link <?= $isRoute('/medical-record') ? 'active' : '' ?>">
                            <?= lucide_icon('clipboard-list', '', 18) ?>
                            <span>Rekam Medis (EMR)</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (Auth::can('consents.manage') || Auth::can('patients.view')): ?>
                    <li class="nav-item <?= $isRoute('/consent') ? 'active' : '' ?>">
                        <a href="<?= url('consent') ?>" class="nav-link <?= $isRoute('/consent') ? 'active' : '' ?>">
                            <?= lucide_icon('file-check', '', 18) ?>
                            <span>Persetujuan (Consent)</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (Auth::can('patients.view')): ?>
                    <li class="nav-item has-submenu <?= $isRoute('/inpatient') ? 'active open' : '' ?>">
                        <a href="<?= url('inpatient') ?>" class="nav-link <?= $isRoute('/inpatient') ? 'active' : '' ?>">
                            <?= lucide_icon('bed', '', 18) ?>
                            <span>Rawat Inap</span>
                            <button type="button" class="menu-arrow icon-btn" style="width:28px;height:28px;border:0;background:transparent;" aria-label="Submenu Rawat Inap" aria-expanded="<?= $isRoute('/inpatient') ? 'true' : 'false' ?>">
                                <?= lucide_icon('chevron-right', '', 15) ?>
                            </button>
                        </a>
                        <ul class="nav-submenu">
                            <li><a href="<?= url('inpatient') ?>" class="nav-link"><span>Pasien Rawat Inap</span></a></li>
                            <li><a href="<?= url('inpatient/beds') ?>" class="nav-link"><span>Ketersediaan Kamar</span></a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>

        <?php if (Auth::can('lab.view_orders') || Auth::can('pharmacy.view_prescriptions')): ?>
            <div class="nav-section-label">PENUNJANG</div>
            <ul class="nav-menu">
                <?php if (Auth::can('lab.view_orders')): ?>
                    <li class="nav-item has-submenu <?= $isRoute('/laboratory') ? 'active open' : '' ?>">
                        <a href="<?= url('laboratory/orders') ?>" class="nav-link <?= $isRoute('/laboratory') ? 'active' : '' ?>">
                            <?= lucide_icon('flask-conical', '', 18) ?>
                            <span>Laboratorium</span>
                            <button type="button" class="menu-arrow icon-btn" style="width:28px;height:28px;border:0;background:transparent;" aria-label="Submenu Laboratorium" aria-expanded="<?= $isRoute('/laboratory') ? 'true' : 'false' ?>">
                                <?= lucide_icon('chevron-right', '', 15) ?>
                            </button>
                        </a>
                        <ul class="nav-submenu">
                            <li><a href="<?= url('laboratory/orders') ?>" class="nav-link"><span>Order Pemeriksaan</span></a></li>
                            <li><a href="<?= url('laboratory/results') ?>" class="nav-link"><span>Hasil Lab</span></a></li>
                            <li><a href="<?= url('laboratory/templates') ?>" class="nav-link"><span>Template Lab</span></a></li>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if (Auth::can('pharmacy.view_prescriptions')): ?>
                    <li class="nav-item has-submenu <?= $isRoute('/pharmacy') ? 'active open' : '' ?>">
                        <a href="<?= url('pharmacy/prescriptions') ?>" class="nav-link <?= $isRoute('/pharmacy') ? 'active' : '' ?>">
                            <?= lucide_icon('pill', '', 18) ?>
                            <span>Farmasi</span>
                            <button type="button" class="menu-arrow icon-btn" style="width:28px;height:28px;border:0;background:transparent;" aria-label="Submenu Farmasi" aria-expanded="<?= $isRoute('/pharmacy') ? 'true' : 'false' ?>">
                                <?= lucide_icon('chevron-right', '', 15) ?>
                            </button>
                        </a>
                        <ul class="nav-submenu">
                            <li><a href="<?= url('pharmacy/prescriptions') ?>" class="nav-link"><span>Resep Elektronik</span></a></li>
                            <li><a href="<?= url('pharmacy/medicines') ?>" class="nav-link"><span>Data Obat</span></a></li>
                            <li><a href="<?= url('pharmacy/stock') ?>" class="nav-link"><span>Stok Farmasi</span></a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>

        <?php if (Auth::can('billing.view_invoices')): ?>
            <div class="nav-section-label">KEUANGAN</div>
            <ul class="nav-menu">
                <li class="nav-item has-submenu <?= $isRoute('/billing') ? 'active open' : '' ?>">
                    <a href="<?= url('billing/invoices') ?>" class="nav-link <?= $isRoute('/billing') ? 'active' : '' ?>">
                        <?= lucide_icon('receipt', '', 18) ?>
                        <span>Billing &amp; Kasir</span>
                        <button type="button" class="menu-arrow icon-btn" style="width:28px;height:28px;border:0;background:transparent;" aria-label="Submenu Billing" aria-expanded="<?= $isRoute('/billing') ? 'true' : 'false' ?>">
                            <?= lucide_icon('chevron-right', '', 15) ?>
                        </button>
                    </a>
                    <ul class="nav-submenu">
                        <li><a href="<?= url('billing/invoices') ?>" class="nav-link"><span>Tagihan Pasien</span></a></li>
                        <li><a href="<?= url('billing/payments') ?>" class="nav-link"><span>Pembayaran</span></a></li>
                        <li><a href="<?= url('billing/outstanding') ?>" class="nav-link"><span>Piutang &amp; Tunggakan</span></a></li>
                        <li><a href="<?= url('billing/tariffs') ?>" class="nav-link"><span>Master Tarif</span></a></li>
                    </ul>
                </li>
            </ul>
        <?php endif; ?>

        <?php if (Auth::can('inventory.view') || Auth::can('hr.view_employees')): ?>
            <div class="nav-section-label">SDM DAN LOGISTIK</div>
            <ul class="nav-menu">
                <?php if (Auth::can('inventory.view')): ?>
                    <li class="nav-item has-submenu <?= $isRoute('/inventory') ? 'active open' : '' ?>">
                        <a href="<?= url('inventory/items') ?>" class="nav-link <?= $isRoute('/inventory') ? 'active' : '' ?>">
                            <?= lucide_icon('package', '', 18) ?>
                            <span>Inventori</span>
                            <button type="button" class="menu-arrow icon-btn" style="width:28px;height:28px;border:0;background:transparent;" aria-label="Submenu Inventori" aria-expanded="<?= $isRoute('/inventory') ? 'true' : 'false' ?>">
                                <?= lucide_icon('chevron-right', '', 15) ?>
                            </button>
                        </a>
                        <ul class="nav-submenu">
                            <li><a href="<?= url('inventory/items') ?>" class="nav-link"><span>Daftar Barang</span></a></li>
                            <li><a href="<?= url('inventory/purchase-orders') ?>" class="nav-link"><span>Purchase Order</span></a></li>
                            <li><a href="<?= url('inventory/suppliers') ?>" class="nav-link"><span>Supplier</span></a></li>
                            <li><a href="<?= url('inventory/stock-opname') ?>" class="nav-link"><span>Stock Opname</span></a></li>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php if (Auth::can('hr.view_employees')): ?>
                    <li class="nav-item has-submenu <?= $isRoute('/hr') ? 'active open' : '' ?>">
                        <a href="<?= url('hr/employees') ?>" class="nav-link <?= $isRoute('/hr') ? 'active' : '' ?>">
                            <?= lucide_icon('user', '', 18) ?>
                            <span>Kepegawaian (SDM)</span>
                            <button type="button" class="menu-arrow icon-btn" style="width:28px;height:28px;border:0;background:transparent;" aria-label="Submenu Kepegawaian" aria-expanded="<?= $isRoute('/hr') ? 'true' : 'false' ?>">
                                <?= lucide_icon('chevron-right', '', 15) ?>
                            </button>
                        </a>
                        <ul class="nav-submenu">
                            <li><a href="<?= url('hr/employees') ?>" class="nav-link"><span>Daftar Pegawai</span></a></li>
                            <li><a href="<?= url('hr/attendance') ?>" class="nav-link"><span>Absensi</span></a></li>
                            <li><a href="<?= url('hr/shifts') ?>" class="nav-link"><span>Jadwal Shift</span></a></li>
                            <li><a href="<?= url('hr/leaves') ?>" class="nav-link"><span>Pengajuan Cuti</span></a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>

        <?php if (Auth::can('reports.view')): ?>
            <div class="nav-section-label">LAPORAN</div>
            <ul class="nav-menu">
                <li class="nav-item has-submenu <?= $isRoute('/report') ? 'active open' : '' ?>">
                    <a href="<?= url('report/daily') ?>" class="nav-link <?= $isRoute('/report') ? 'active' : '' ?>">
                        <?= lucide_icon('bar-chart-3', '', 18) ?>
                        <span>Laporan Rumah Sakit</span>
                        <button type="button" class="menu-arrow icon-btn" style="width:28px;height:28px;border:0;background:transparent;" aria-label="Submenu Laporan" aria-expanded="<?= $isRoute('/report') ? 'true' : 'false' ?>">
                            <?= lucide_icon('chevron-right', '', 15) ?>
                        </button>
                    </a>
                    <ul class="nav-submenu">
                        <li><a href="<?= url('report/daily') ?>" class="nav-link"><span>Laporan Harian</span></a></li>
                        <li><a href="<?= url('report/monthly') ?>" class="nav-link"><span>Laporan Bulanan</span></a></li>
                        <li><a href="<?= url('report/financial') ?>" class="nav-link"><span>Laporan Keuangan</span></a></li>
                        <li><a href="<?= url('report/custom') ?>" class="nav-link"><span>Laporan Custom</span></a></li>
                    </ul>
                </li>
            </ul>
        <?php endif; ?>

        <div class="nav-section-label">INTEGRASI</div>
        <ul class="nav-menu">
            <li class="nav-item <?= $isRoute('/integrasi') ? 'active' : '' ?>">
                <a href="<?= url('integrasi') ?>" class="nav-link <?= $isRoute('/integrasi') ? 'active' : '' ?>">
                    <?= lucide_icon('link-2', '', 18) ?>
                    <span>SATUSEHAT &amp; BPJS</span>
                </a>
            </li>
        </ul>

        <?php if (Auth::hasRole('admin')): ?>
            <div class="nav-section-label">ADMIN</div>
            <ul class="nav-menu">
                <li class="nav-item has-submenu <?= $isRoute('/master') ? 'active open' : '' ?>">
                    <a href="<?= url('master/hospital') ?>" class="nav-link <?= $isRoute('/master') ? 'active' : '' ?>">
                        <?= lucide_icon('database', '', 18) ?>
                        <span>Master Data</span>
                        <button type="button" class="menu-arrow icon-btn" style="width:28px;height:28px;border:0;background:transparent;" aria-label="Submenu Master Data" aria-expanded="<?= $isRoute('/master') ? 'true' : 'false' ?>">
                            <?= lucide_icon('chevron-right', '', 15) ?>
                        </button>
                    </a>
                    <ul class="nav-submenu">
                        <li><a href="<?= url('master/hospital') ?>" class="nav-link"><span>Profil Rumah Sakit</span></a></li>
                        <li><a href="<?= url('master/department') ?>" class="nav-link"><span>Departemen</span></a></li>
                        <li><a href="<?= url('master/doctor') ?>" class="nav-link"><span>Data Dokter</span></a></li>
                        <li><a href="<?= url('master/polyclinic') ?>" class="nav-link"><span>Poliklinik</span></a></li>
                    </ul>
                </li>
                <li class="nav-item has-submenu <?= $isRoute('/settings') ? 'active open' : '' ?>">
                    <a href="<?= url('settings/general') ?>" class="nav-link <?= $isRoute('/settings') ? 'active' : '' ?>">
                        <?= lucide_icon('settings', '', 18) ?>
                        <span>Pengaturan Sistem</span>
                        <button type="button" class="menu-arrow icon-btn" style="width:28px;height:28px;border:0;background:transparent;" aria-label="Submenu Pengaturan" aria-expanded="<?= $isRoute('/settings') ? 'true' : 'false' ?>">
                            <?= lucide_icon('chevron-right', '', 15) ?>
                        </button>
                    </a>
                    <ul class="nav-submenu">
                        <li><a href="<?= url('settings/general') ?>" class="nav-link"><span>Pengaturan Umum</span></a></li>
                        <li><a href="<?= url('settings/users') ?>" class="nav-link"><span>Manajemen User</span></a></li>
                        <li><a href="<?= url('settings/roles') ?>" class="nav-link"><span>Role &amp; Permission</span></a></li>
                        <li><a href="<?= url('settings/backup') ?>" class="nav-link"><span>Backup Database</span></a></li>
                        <li><a href="<?= url('settings/audit') ?>" class="nav-link"><span>Audit Log</span></a></li>
                    </ul>
                </li>
            </ul>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="<?= url('') ?>" class="nav-link" target="_blank" rel="noopener">
            <?= lucide_icon('external-link', '', 16) ?>
            <span>Portal Publik RS</span>
        </a>
    </div>
</aside>

<div class="mobile-overlay" id="mobileMenuOverlay"></div>
