<?php
/**
 * View Laporan Pendapatan Harian
 */
$revenue = $data['revenue'] ?? [];
$totals = $data['totals'] ?? [];
$filters = $data['filters'] ?? [];
?>

<div class="dashboard-container">
    <div class="page-header">
        <div class="page-title-box">
            <h1 class="page-title font-xl">Laporan Pendapatan Harian</h1>
            <p class="page-subtitle text-muted font-md">Rekapitulasi total penerimaan transaksi kasir harian berdasarkan kategori pembayaran.</p>
        </div>
        <div class="page-action" style="display: flex; gap: 8px;">
            <a href="<?= url('report/daily?export=pdf&start_date=' . urlencode($filters['start_date']) . '&end_date=' . urlencode($filters['end_date'])) ?>" class="btn btn-danger font-bold font-md" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px; background-color: #dc3545; border: none; color: #fff; padding: 10px 15px; border-radius: 4px;">
                <i class="fa fa-file-pdf"></i> Unduh PDF
            </a>
            <a href="<?= url('report/daily?export=excel&start_date=' . urlencode($filters['start_date']) . '&end_date=' . urlencode($filters['end_date'])) ?>" class="btn btn-success font-bold font-md" style="text-decoration: none; display: inline-flex; align-items: center; gap: 6px; background-color: #28a745; border: none; color: #fff; padding: 10px 15px; border-radius: 4px;">
                <i class="fa fa-file-excel"></i> Unduh Excel
            </a>
            <button onclick="window.print();" class="btn btn-secondary font-bold font-md" style="padding: 10px 15px; border-radius: 4px; border: 1px solid #ccc; background-color: #f8f9fa; color: #333; cursor: pointer;">
                <i class="fa fa-print"></i> Cetak Laporan
            </button>
        </div>
    </div>

    <div class="stats-grid mt-4">
        <div class="stat-card">
            <div class="stat-icon bg-soft-primary text-primary"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>
            <div class="stat-details">
                <span class="stat-label font-md text-muted">Hari Aktif</span>
                <span class="stat-number font-xl font-bold"><?= number_format((float) ($totals['active_days'] ?? 0)) ?> Hari</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-soft-success text-success"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></div>
            <div class="stat-details">
                <span class="stat-label font-md text-muted">Total Transaksi</span>
                <span class="stat-number font-xl font-bold"><?= number_format((float) ($totals['total_tx'] ?? 0)) ?> Trx</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-soft-warning text-warning"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg></div>
            <div class="stat-details">
                <span class="stat-label font-md text-muted">Total Pendapatan</span>
                <span class="stat-number font-xl font-bold"><?= formatRupiah($totals['total_rev'] ?? 0) ?></span>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card accessible-card mt-4 mb-4">
        <div class="card-body">
            <form action="<?= url('report/daily') ?>" method="GET" class="row align-items-end">
                <div class="col-md-4 mb-3 mb-md-0">
                    <label for="start_date" class="form-label font-md font-bold">Tanggal Mulai</label>
                    <input 
                        type="date" 
                        id="start_date" 
                        name="start_date" 
                        value="<?= e($filters['start_date'] ?? '') ?>" 
                        class="form-control form-control-accessible">
                </div>
                <div class="col-md-4 mb-3 mb-md-0">
                    <label for="end_date" class="form-label font-md font-bold">Tanggal Akhir</label>
                    <input 
                        type="date" 
                        id="end_date" 
                        name="end_date" 
                        value="<?= e($filters['end_date'] ?? '') ?>" 
                        class="form-control form-control-accessible">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary btn-block font-bold font-md py-2">
                        <i class="fa fa-filter"></i> Saring Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Daily Revenue Table -->
    <div class="card accessible-card">
        <div class="card-header bg-light">
            <h2 class="card-title font-lg text-primary mb-0">Rincian Pendapatan Harian</h2>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="font-md">Tanggal</th>
                            <th scope="col" class="font-md">Metode Pembayaran</th>
                            <th scope="col" class="font-md text-center">Jumlah Transaksi</th>
                            <th scope="col" class="font-md text-right">Total Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($revenue)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">Tidak ditemukan data transaksi untuk rentang tanggal yang dipilih.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($revenue as $row): ?>
                                <tr>
                                    <td class="font-bold"><?= e(formatDate($row['payment_date'] ?? null, 'd F Y')) ?></td>
                                    <td>
                                        <span class="badge bg-soft-primary text-primary font-bold">
                                            <?= strtoupper(e($row['payment_method'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-center font-bold"><?= number_format((float) ($row['transaction_count'] ?? 0)) ?></td>
                                    <td class="text-right font-bold text-success"><?= formatRupiah($row['total_revenue']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
