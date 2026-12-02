<div class="billing-tariffs-container mt-3">
    <div class="page-header mb-4" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 class="font-xl font-bold">Master Tarif Layanan Rumah Sakit</h1>
            <p class="text-muted font-md">Kelola tarif konsultasi, tindakan, laboratorium, kamar rawat inap, dan IGD per kelas perawatan.</p>
        </div>
        <a href="<?= url('billing/invoices') ?>" class="btn btn-secondary" style="text-decoration: none;">&larr; Kembali ke Tagihan</a>
    </div>

    <?php if (Auth::can('billing.create_invoice')): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h3 class="font-md font-bold mb-0">Tambah Tarif Layanan Baru</h3>
            </div>
            <div class="card-body">
                <form action="<?= url('billing/tariffs/store') ?>" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; align-items: end;">
                    <?= CSRF::getField() ?>
                    <div>
                        <label class="form-label font-sm">Kode <span style="color: red;">*</span></label>
                        <input type="text" name="code" class="form-control" required placeholder="TIN-001">
                    </div>
                    <div>
                        <label class="form-label font-sm">Nama Layanan <span style="color: red;">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="Tindakan Jahit Luka">
                    </div>
                    <div>
                        <label class="form-label font-sm">Kategori</label>
                        <select name="category" class="form-control">
                            <option value="procedure">Tindakan</option>
                            <option value="consultation">Konsultasi</option>
                            <option value="room">Kamar Rawat Inap</option>
                            <option value="emergency">IGD</option>
                            <option value="laboratory">Laboratorium</option>
                            <option value="radiology">Radiologi</option>
                            <option value="operation">Operasi</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label font-sm">Tarif Umum (Rp)</label>
                        <input type="number" name="tariff_general" class="form-control" value="50000" min="0">
                    </div>
                    <div>
                        <label class="form-label font-sm">Kelas 3 (Rp)</label>
                        <input type="number" name="tariff_class_3" class="form-control" value="50000" min="0">
                    </div>
                    <div>
                        <label class="form-label font-sm">Kelas 2 (Rp)</label>
                        <input type="number" name="tariff_class_2" class="form-control" value="75000" min="0">
                    </div>
                    <div>
                        <label class="form-label font-sm">Kelas 1 (Rp)</label>
                        <input type="number" name="tariff_class_1" class="form-control" value="100000" min="0">
                    </div>
                    <div>
                        <label class="form-label font-sm">VIP (Rp)</label>
                        <input type="number" name="tariff_class_vip" class="form-control" value="150000" min="0">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary btn-block font-bold">Simpan Tarif</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Layanan</th>
                            <th>Kategori</th>
                            <th class="text-right">Umum</th>
                            <th class="text-right">Kelas 3</th>
                            <th class="text-right">Kelas 2</th>
                            <th class="text-right">Kelas 1</th>
                            <th class="text-right">VIP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tariffs as $t): ?>
                            <tr>
                                <td class="font-monospace font-bold"><?= e($t['code']) ?></td>
                                <td><?= e($t['name']) ?></td>
                                <td><span class="badge bg-soft-info"><?= e(ucfirst($t['category'])) ?></span></td>
                                <td class="text-right"><?= formatRupiah($t['tariff_general']) ?></td>
                                <td class="text-right"><?= formatRupiah($t['tariff_class_3']) ?></td>
                                <td class="text-right"><?= formatRupiah($t['tariff_class_2']) ?></td>
                                <td class="text-right"><?= formatRupiah($t['tariff_class_1']) ?></td>
                                <td class="text-right font-bold"><?= formatRupiah($t['tariff_class_vip']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
