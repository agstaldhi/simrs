<?php
$user = $data['user'] ?? [];
$stats = $data['stats'] ?? [];
$overview = $data['overview'] ?? [];
$beds = $overview['beds'] ?? ['total' => 0, 'available' => 0, 'occupied' => 0, 'occupancy_pct' => 0, 'rooms' => []];
$visitTrend = $overview['visit_trend'] ?? [];
$payerMix = $overview['payer_mix'] ?? ['umum' => 0, 'bpjs' => 0, 'asuransi_swasta' => 0];
$recentQueues = $overview['recent_queues'] ?? [];
$lowStock = $overview['low_stock'] ?? [];
$todaySchedules = $overview['today_schedules'] ?? [];
$onlineBookingsToday = (int) ($overview['online_bookings_today'] ?? 0);

$primaryKpis = [];
if (in_array('admin', $user['roles'] ?? [])) {
    $primaryKpis = [
        ['label' => 'Total Pasien Aktif', 'value' => number_format((int) ($stats['total_patients'] ?? 0), 0, ',', '.'), 'foot' => 'Rekam medis terdaftar', 'icon' => 'users', 'tone' => ''],
        ['label' => 'Kunjungan & Antrean Hari Ini', 'value' => (string) ((int) ($stats['today_visits'] ?? 0) . ' / ' . (int) ($stats['today_queue'] ?? 0)), 'foot' => $onlineBookingsToday . ' booking online hari ini', 'icon' => 'calendar-check', 'tone' => 'info'],
        ['label' => 'Tempat Tidur Tersedia', 'value' => $beds['available'] . ' / ' . $beds['total'], 'foot' => 'BOR/Okupansi ' . $beds['occupancy_pct'] . '%', 'icon' => 'bed', 'tone' => ''],
        ['label' => 'Pendapatan Hari Ini', 'value' => formatRupiah((float) ($stats['today_revenue'] ?? 0)), 'foot' => (int) ($stats['unpaid_invoices'] ?? 0) . ' tagihan belum lunas', 'icon' => 'receipt', 'tone' => 'warning'],
    ];
} elseif (in_array('doctor', $user['roles'] ?? [])) {
    $primaryKpis = [
        ['label' => 'Pasien Saya Hari Ini', 'value' => (string) (int) ($stats['my_patients_today'] ?? 0), 'foot' => 'Kunjungan poliklinik', 'icon' => 'users', 'tone' => ''],
        ['label' => 'Antrean Poli Menunggu', 'value' => (string) (int) ($stats['my_queue_today'] ?? 0), 'foot' => 'Jadwal hari ini', 'icon' => 'clock', 'tone' => 'info'],
        ['label' => 'Janji Temu Terjadwal', 'value' => (string) (int) ($stats['my_appointments_today'] ?? 0), 'foot' => $onlineBookingsToday . ' booking online poli', 'icon' => 'calendar', 'tone' => ''],
        ['label' => 'Rekam Medis Draft', 'value' => (string) (int) ($stats['pending_medical_records'] ?? 0), 'foot' => 'Menunggu finalisasi SOAP', 'icon' => 'clipboard-list', 'tone' => 'warning'],
    ];
} elseif (in_array('lab_staff', $user['roles'] ?? [])) {
    $primaryKpis = [
        ['label' => 'Order Lab Menunggu', 'value' => (string) (int) ($stats['pending_lab_orders'] ?? 0), 'foot' => 'Perlu pengambilan sampel', 'icon' => 'flask-conical', 'tone' => 'warning'],
        ['label' => 'Sedang Diproses', 'value' => (string) (int) ($stats['in_progress_orders'] ?? 0), 'foot' => 'Analisis laboratorium', 'icon' => 'activity', 'tone' => 'info'],
        ['label' => 'Selesai Hari Ini', 'value' => (string) (int) ($stats['completed_today'] ?? 0), 'foot' => 'Hasil terverifikasi', 'icon' => 'check-circle-2', 'tone' => ''],
        ['label' => 'Antrean Poli Hari Ini', 'value' => (string) (int) ($stats['today_queue'] ?? 0), 'foot' => 'Total antrean rumah sakit', 'icon' => 'users', 'tone' => ''],
    ];
} elseif (in_array('pharmacist', $user['roles'] ?? [])) {
    $primaryKpis = [
        ['label' => 'Resep Menunggu', 'value' => (string) (int) ($stats['pending_prescriptions'] ?? 0), 'foot' => 'Siap diracik / diserahkan', 'icon' => 'pill', 'tone' => 'warning'],
        ['label' => 'Diserahkan Hari Ini', 'value' => (string) (int) ($stats['dispensed_today'] ?? 0), 'foot' => 'Resep selesai', 'icon' => 'check-circle-2', 'tone' => ''],
        ['label' => 'Stok Obat Kritis', 'value' => (string) (int) ($stats['low_stock_medicines'] ?? 0), 'foot' => 'Di bawah stok minimum', 'icon' => 'alert-triangle', 'tone' => 'danger'],
        ['label' => 'Kunjungan Hari Ini', 'value' => (string) (int) ($stats['today_visits'] ?? 0), 'foot' => 'Total kunjungan aktif', 'icon' => 'activity', 'tone' => 'info'],
    ];
} elseif (in_array('cashier', $user['roles'] ?? [])) {
    $primaryKpis = [
        ['label' => 'Pendapatan Hari Ini', 'value' => formatRupiah((float) ($stats['today_revenue'] ?? 0)), 'foot' => (int) ($stats['today_payments'] ?? 0) . ' transaksi masuk', 'icon' => 'receipt', 'tone' => ''],
        ['label' => 'Tagihan Belum Lunas', 'value' => (string) (int) ($stats['unpaid_invoices'] ?? 0), 'foot' => 'Perlu penyelesaian kasir', 'icon' => 'alert-circle', 'tone' => 'warning'],
        ['label' => 'Kunjungan Hari Ini', 'value' => (string) (int) ($stats['today_visits'] ?? 0), 'foot' => 'Total kunjungan rumah sakit', 'icon' => 'users', 'tone' => 'info'],
        ['label' => 'Tempat Tidur Tersedia', 'value' => $beds['available'] . ' / ' . $beds['total'], 'foot' => 'Rawat inap & ICU', 'icon' => 'bed', 'tone' => ''],
    ];
} else {
    $primaryKpis = [
        ['label' => 'Kunjungan Hari Ini', 'value' => (string) (int) ($stats['today_visits'] ?? 0), 'foot' => 'Semua unit layanan', 'icon' => 'users', 'tone' => ''],
        ['label' => 'Antrean Menunggu', 'value' => (string) (int) ($stats['today_queue'] ?? 0), 'foot' => $onlineBookingsToday . ' booking online', 'icon' => 'clock', 'tone' => 'info'],
        ['label' => 'Tempat Tidur Tersedia', 'value' => $beds['available'] . ' / ' . $beds['total'], 'foot' => 'BOR ' . $beds['occupancy_pct'] . '%', 'icon' => 'bed', 'tone' => ''],
        ['label' => 'Dokter Praktik Hari Ini', 'value' => (string) count($todaySchedules), 'foot' => 'Jadwal poliklinik aktif', 'icon' => 'stethoscope', 'tone' => ''],
    ];
}

$trendLabels = array_column($visitTrend, 'label');
$trendValues = array_column($visitTrend, 'count');
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Ringkasan Operasional SIMRS</h1>
        <p class="page-subtitle">
            Selamat bertugas, <strong><?= e($user['full_name'] ?? 'Pengguna') ?></strong>.
            Pembaruan data tanggal <?= e(formatDate(date('Y-m-d'))) ?> pukul <span class="font-monospace"><?= e(date('H:i')) ?> WIB</span>.
        </p>
    </div>
    <div class="page-actions">
        <?php if (Auth::can('patients.create')): ?>
            <a href="<?= url('patient/create') ?>" class="btn btn-primary btn-sm">
                <?= lucide_icon('user-plus', '', 16) ?>
                <span>Registrasi Pasien</span>
            </a>
        <?php endif; ?>
        <?php if (Auth::can('appointments.view')): ?>
            <a href="<?= url('queue') ?>" class="btn btn-secondary btn-sm">
                <?= lucide_icon('list-ordered', '', 16) ?>
                <span>Antrean Poli</span>
            </a>
        <?php endif; ?>
        <a href="<?= url('integrasi') ?>" class="btn btn-outline-primary btn-sm">
            <?= lucide_icon('link-2', '', 16) ?>
            <span>Integrasi SATUSEHAT/BPJS</span>
        </a>
    </div>
</div>

<div class="kpi-grid">
    <?php foreach ($primaryKpis as $kpi): ?>
        <article class="kpi-card">
            <div class="kpi-header">
                <span class="kpi-label"><?= e($kpi['label']) ?></span>
                <span class="kpi-icon <?= e($kpi['tone']) ?>">
                    <?= lucide_icon($kpi['icon'], '', 18) ?>
                </span>
            </div>
            <div class="kpi-value"><?= e($kpi['value']) ?></div>
            <div class="kpi-foot"><?= e($kpi['foot']) ?></div>
        </article>
    <?php endforeach; ?>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Tren Kunjungan Pasien (7 Hari Terakhir)</h2>
                <span class="small text-muted tabular-nums">Total 7 hari: <?= array_sum($trendValues) ?> kunjungan</span>
            </div>
            <div class="card-body">
                <div style="height: 240px; position: relative;">
                    <canvas id="visitTrendChart" aria-label="Grafik tren kunjungan pasien 7 hari terakhir"></canvas>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Antrean Poliklinik Hari Ini</h2>
                <?php if (Auth::can('appointments.view')): ?>
                    <a href="<?= url('queue') ?>" class="btn btn-outline-secondary btn-sm">Kelola Antrean</a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No. Antrean</th>
                            <th>No. RM</th>
                            <th>Nama Pasien</th>
                            <th>Poliklinik</th>
                            <th>Dokter</th>
                            <th>Tipe</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentQueues)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    Belum ada nomor antrean tercatat untuk hari ini.
                                    <?php if (Auth::can('appointments.view')): ?>
                                        <a href="<?= url('appointment/create') ?>" class="ms-2">Buat janji temu baru</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentQueues as $q): ?>
                                <tr>
                                    <td class="font-monospace fw-bold text-primary">
                                        <?= e($q['polyclinic_code'] . '-' . str_pad((string) $q['queue_number'], 3, '0', STR_PAD_LEFT)) ?>
                                    </td>
                                    <td class="font-monospace"><?= e($q['medical_record_number']) ?></td>
                                    <td class="fw-semibold text-dark"><?= e($q['patient_name']) ?></td>
                                    <td><?= e($q['polyclinic_name']) ?></td>
                                    <td><?= e($q['doctor_name'] ?? '-') ?></td>
                                    <td>
                                        <span class="badge badge-muted">
                                            <?= e($q['queue_type'] === 'appointment' ? 'Online/Janji' : ucfirst((string) $q['queue_type'])) ?>
                                        </span>
                                    </td>
                                    <td><?= status_badge((string) $q['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (Auth::can('audit.view')): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Log Aktivitas Terbaru</h2>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="reloadActivitiesBtn">
                        <?= lucide_icon('refresh-cw', '', 14) ?>
                        <span>Muat Ulang</span>
                    </button>
                </div>
                <div class="card-body" id="recentActivitiesBody">
                    <div class="d-flex flex-column gap-2" aria-busy="true" aria-label="Memuat aktivitas terbaru">
                        <div class="skeleton" style="height: 18px; width: 85%;"></div>
                        <div class="skeleton" style="height: 18px; width: 70%;"></div>
                        <div class="skeleton" style="height: 18px; width: 60%;"></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Komposisi Penjamin Pasien</h2>
            </div>
            <div class="card-body">
                <div style="height: 180px; position: relative;">
                    <canvas id="payerMixChart" aria-label="Grafik komposisi penjamin pasien"></canvas>
                </div>
                <div class="d-flex justify-content-between small pt-3 mt-3 border-top tabular-nums">
                    <span>Umum: <strong><?= (int) $payerMix['umum'] ?></strong></span>
                    <span>BPJS: <strong><?= (int) $payerMix['bpjs'] ?></strong></span>
                    <span>Asuransi: <strong><?= (int) $payerMix['asuransi_swasta'] ?></strong></span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Status Tempat Tidur</h2>
                <?php if (Auth::can('patients.view')): ?>
                    <a href="<?= url('inpatient/beds') ?>" class="small fw-semibold">Lihat Semua</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($beds['rooms'])): ?>
                    <p class="small text-muted mb-0">Belum ada kamar terdaftar.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($beds['rooms'] as $r):
                            $cap = (int) $r['capacity'];
                            $avail = (int) $r['available_beds'];
                            $pct = $cap > 0 ? (int) round((($cap - $avail) / $cap) * 100) : 0;
                        ?>
                            <div>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-semibold text-dark"><?= e($r['code'] . ' - ' . $r['name']) ?></span>
                                    <span class="font-monospace tabular-nums"><?= $avail ?> / <?= $cap ?> kosong</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar" style="width: <?= $pct ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Peringatan Stok &amp; Kedaluwarsa</h2>
                <?php if (Auth::can('pharmacy.view_prescriptions')): ?>
                    <a href="<?= url('pharmacy/stock') ?>" class="small fw-semibold">Stok Farmasi</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($lowStock)): ?>
                    <div class="small text-muted">Tidak ada obat berstatus stok kritis atau mendekati kedaluwarsa saat ini.</div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($lowStock as $item): ?>
                            <div class="d-flex justify-content-between align-items-center p-2 bg-light border rounded small">
                                <div>
                                    <div class="fw-semibold text-dark"><?= e($item['name']) ?></div>
                                    <div class="font-monospace text-muted"><?= e($item['code']) ?></div>
                                </div>
                                <div class="text-end">
                                    <span class="badge <?= $item['stock_status'] === 'out_of_stock' ? 'badge-danger' : 'badge-warning' ?>">
                                        Stok: <?= (int) $item['total_stock'] ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Jadwal Dokter Hari Ini</h2>
                <a href="<?= url('schedule') ?>" class="small fw-semibold">Jadwal Lengkap</a>
            </div>
            <div class="card-body">
                <?php if (empty($todaySchedules)): ?>
                    <div class="small text-muted">Tidak ada jadwal praktik reguler pada hari <?= e(dayNameId(date('l'))) ?>.</div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($todaySchedules as $sch): ?>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                                <div>
                                    <div class="fw-semibold text-dark"><?= e($sch['doctor_name']) ?></div>
                                    <div class="text-muted"><?= e($sch['polyclinic_name']) ?></div>
                                </div>
                                <div class="font-monospace text-end">
                                    <?= e(substr((string) $sch['start_time'], 0, 5)) ?>-<?= e(substr((string) $sch['end_time'], 0, 5)) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$trendLabelsJson = json_encode($trendLabels);
$trendValuesJson = json_encode($trendValues);
$payerDataJson = json_encode([(int) $payerMix['umum'], (int) $payerMix['bpjs'], (int) $payerMix['asuransi_swasta']]);
?>
<script src="<?= asset('js/chart.umd.min.js') ?>"></script>
<script>
(function () {
    if (typeof Chart !== "undefined") {
        var trendCanvas = document.getElementById("visitTrendChart");
        if (trendCanvas) {
            new Chart(trendCanvas, {
                type: "line",
                data: {
                    labels: <?= $trendLabelsJson ?>,
                    datasets: [{
                        label: "Jumlah Kunjungan",
                        data: <?= $trendValuesJson ?>,
                        borderColor: "#059669",
                        backgroundColor: "rgba(5, 150, 105, 0.12)",
                        fill: true,
                        tension: 0.3,
                        borderWidth: 2,
                        pointBackgroundColor: "#047857",
                        pointRadius: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: "#E5E7EB" }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        var payerCanvas = document.getElementById("payerMixChart");
        if (payerCanvas) {
            new Chart(payerCanvas, {
                type: "doughnut",
                data: {
                    labels: ["Umum", "BPJS Kesehatan", "Asuransi Swasta"],
                    datasets: [{
                        data: <?= $payerDataJson ?>,
                        backgroundColor: ["#059669", "#2563EB", "#D97706"],
                        borderWidth: 2,
                        borderColor: "#FFFFFF"
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: "bottom",
                            labels: { boxWidth: 12, font: { size: 12 } }
                        }
                    }
                }
            });
        }
    }

    var activitiesBody = document.getElementById("recentActivitiesBody");
    var reloadBtn = document.getElementById("reloadActivitiesBtn");
    function loadRecentActivities() {
        if (!activitiesBody || !window.SIMRS || !window.SIMRS.Ajax) return;
        window.SIMRS.Ajax.get("<?= url('dashboard/recent-activities') ?>")
            .then(function (resp) {
                var items = resp && resp.data ? resp.data : [];
                if (!items.length) {
                    activitiesBody.innerHTML = '<div class="small text-muted">Belum ada catatan aktivitas sistem terbaru.</div>';
                    return;
                }
                var html = '<div class="d-flex flex-column gap-2">';
                items.slice(0, 6).forEach(function (act) {
                    var title = act.description || act.action || "Aktivitas Sistem";
                    var meta = (act.username || act.user_name || "Sistem") + " | " + (act.created_at || "");
                    html += '<div class="p-2 border rounded bg-light small"><div class="fw-semibold text-dark">' +
                        String(title).replace(/[&<>"']/g, function (c) { return {"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#039;"}[c]; }) +
                        '</div><div class="text-muted font-monospace" style="font-size:0.75rem;">' +
                        String(meta).replace(/[&<>"']/g, function (c) { return {"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#039;"}[c]; }) +
                        '</div></div>';
                });
                html += '</div>';
                activitiesBody.innerHTML = html;
            })
            .catch(function () {
                activitiesBody.innerHTML = '<div class="small text-muted">Aktivitas terbaru tidak dapat dimuat saat ini.</div>';
            });
    }

    if (activitiesBody) {
        loadRecentActivities();
    }
    if (reloadBtn) {
        reloadBtn.addEventListener("click", loadRecentActivities);
    }
})();
</script>
