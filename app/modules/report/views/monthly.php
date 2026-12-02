<?php
/**
 * View Laporan Kunjungan Bulanan
 */
$monthlyStats = $data['monthlyStats'] ?? [];
$year = $data['year'] ?? date('Y');

// Calculate totals for summary cards
$totalVisits = 0;
$totalOutpatient = 0;
$totalInpatient = 0;
$totalEmergency = 0;

foreach ($monthlyStats as $stat) {
    $totalVisits += $stat['total_visits'];
    $totalOutpatient += $stat['outpatient'];
    $totalInpatient += $stat['inpatient'];
    $totalEmergency += $stat['emergency'];
}
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-title-box">
            <h1 class="page-title font-xl">Laporan Kunjungan Pasien</h1>
            <p class="page-subtitle text-muted font-md">Statistik kunjungan bulanan pasien berdasarkan klasifikasi pelayanan Rawat Jalan, Rawat Inap, dan IGD.</p>
        </div>
        <div class="page-action" style="display: flex; gap: 8px;">
            <a href="<?= url('report/monthly?export=pdf&year=' . urlencode($year)) ?>" class="btn btn-danger font-bold font-md" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px; background-color: #dc3545; border: none; color: #fff; padding: 10px 15px; border-radius: 4px;">
                <i class="fa fa-file-pdf"></i> Unduh PDF
            </a>
            <a href="<?= url('report/monthly?export=excel&year=' . urlencode($year)) ?>" class="btn btn-success font-bold font-md" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px; background-color: #28a745; border: none; color: #fff; padding: 10px 15px; border-radius: 4px;">
                <i class="fa fa-file-excel"></i> Unduh Excel
            </a>
            <button onclick="window.print();" class="btn btn-secondary font-bold font-md" style="padding: 10px 15px; border-radius: 4px; border: 1px solid #ccc; background-color: #f8f9fa; color: #333; cursor: pointer;">
                <i class="fa fa-print"></i> Cetak Laporan
            </button>
        </div>
    </div>

    <div class="stats-grid mt-4">
        <div class="stat-card">
            <div class="stat-icon bg-soft-primary text-primary"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
            <div class="stat-details">
                <span class="stat-label font-md text-muted">Total Kunjungan</span>
                <span class="stat-number font-xl font-bold"><?= number_format((float) ($totalVisits ?? 0)) ?> Pasien</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-soft-success text-success"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
            <div class="stat-details">
                <span class="stat-label font-md text-muted">Rawat Jalan (Poli)</span>
                <span class="stat-number font-xl font-bold"><?= number_format((float) ($totalOutpatient ?? 0)) ?> Pasien</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-soft-warning text-warning"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg></div>
            <div class="stat-details">
                <span class="stat-label font-md text-muted">Rawat Inap</span>
                <span class="stat-number font-xl font-bold"><?= number_format((float) ($totalInpatient ?? 0)) ?> Pasien</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-soft-danger text-danger"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
            <div class="stat-details">
                <span class="stat-label font-md text-muted">IGD (Gawat Darurat)</span>
                <span class="stat-number font-xl font-bold"><?= number_format((float) ($totalEmergency ?? 0)) ?> Pasien</span>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card accessible-card mt-4 mb-4">
        <div class="card-body">
            <form action="<?= url('report/monthly') ?>" method="GET" class="row align-items-end">
                <input type="hidden" name="url" value="report/monthly">
                <div class="col-md-8 mb-3 mb-md-0">
                    <label for="year" class="form-label font-md font-bold">Pilih Tahun Analisis</label>
                    <select id="year" name="year" class="form-control form-control-accessible">
                        <?php 
                        $currentYear = date('Y');
                        for ($y = $currentYear - 5; $y <= $currentYear; $y++): 
                        ?>
                            <option value="<?= $y ?>" <?= $y == $year ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary btn-block font-bold font-md py-2">
                        <i class="fa fa-filter"></i> Saring Tahun
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Monthly Statistics Table -->
    <div class="card accessible-card">
        <div class="card-header bg-light">
            <h2 class="card-title font-lg text-primary mb-0">Tabel Kunjungan Bulanan (Tahun <?= e($year) ?>)</h2>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="font-md">Bulan</th>
                            <th scope="col" class="font-md text-center text-success">Rawat Jalan</th>
                            <th scope="col" class="font-md text-center text-warning">Rawat Inap</th>
                            <th scope="col" class="font-md text-center text-danger">IGD</th>
                            <th scope="col" class="font-md text-center font-bold">Total Kunjungan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($monthlyStats as $monthNum => $stat): ?>
                            <tr>
                                <td class="font-bold"><?= e($stat['month_name']) ?></td>
                                <td class="text-center font-bold text-success"><?= number_format((float) ($stat['outpatient'] ?? 0)) ?> Pasien</td>
                                <td class="text-center font-bold text-warning"><?= number_format((float) ($stat['inpatient'] ?? 0)) ?> Pasien</td>
                                <td class="text-center font-bold text-danger"><?= number_format((float) ($stat['emergency'] ?? 0)) ?> Pasien</td>
                                <td class="text-center font-bold text-primary font-lg">
                                    <?= number_format((float) ($stat['total_visits'] ?? 0)) ?> Pasien
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
