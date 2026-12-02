<?php

/**
 * Billing Controller
 * 
 * Handles patient billing invoices, payment processing, transaction records, and outstanding accounts.
 */
class BillingController extends Controller
{
    public function __construct()
    {
        $this->requireAuth();
    }

    public function invoices()
    {
        $this->requirePermission('billing.view_invoices');

        $status = $this->get('status', '');
        $search = $this->get('search', '');

        $query = "SELECT * FROM v_invoices_summary WHERE 1=1";
        $params = [];

        if ($this->isPatientOnlyUser()) {
            $patientIds = $this->getLinkedPatientIds();
            $placeholders = implode(',', array_fill(0, count($patientIds), '?'));
            $query .= " AND patient_id IN ({$placeholders})";
            $params = array_merge($params, $patientIds);
        }

        if (!empty($status)) {
            $query .= " AND payment_status = ?";
            $params[] = $status;
        }

        if (!empty($search)) {
            $query .= " AND (patient_name LIKE ? OR medical_record_number LIKE ? OR invoice_number LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $query .= " ORDER BY invoice_date DESC";

        $invoices = Database::fetchAll($query, $params);

        $data = [
            'title' => 'Tagihan Pasien - SIMRS',
            'invoices' => $invoices,
            'filters' => [
                'status' => $status,
                'search' => $search
            ]
        ];

        $this->view('billing/views/invoices', $data);
    }

    public function payments()
    {
        $this->requirePermission('billing.process_payment');

        $invoiceId = $this->get('invoice_id');

        if (empty($invoiceId)) {
            $this->setFlash('error', 'Silakan pilih tagihan terlebih dahulu.');
            $this->redirect('billing/invoices');
        }

        $invoice = Database::fetchOne(
            "SELECT i.*, p.medical_record_number, p.full_name AS patient_name, p.gender, p.birth_date,
                    pv.visit_number, pv.visit_date
             FROM invoices i
             JOIN patients p ON i.patient_id = p.id
             LEFT JOIN patient_visits pv ON i.visit_id = pv.id
             WHERE i.id = ?",
            [$invoiceId]
        );

        if (!$invoice) {
            $this->setFlash('error', 'Invoice tidak ditemukan.');
            $this->redirect('billing/invoices');
        }

        $items = Database::fetchAll(
            "SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC",
            [$invoiceId]
        );

        $payments = Database::fetchAll(
            "SELECT py.*, u.full_name AS cashier_name 
             FROM payments py
             LEFT JOIN users u ON py.received_by = u.id
             WHERE py.invoice_id = ? ORDER BY py.payment_date DESC",
            [$invoiceId]
        );

        $tariffs = Database::fetchAll(
            "SELECT id, code, name, category, tariff_general FROM service_tariffs WHERE is_active = 1 ORDER BY category ASC, name ASC"
        );

        $data = [
            'title' => 'Transaksi Pembayaran Kasir - SIMRS',
            'invoice' => $invoice,
            'items' => $items,
            'payments' => $payments,
            'tariffs' => $tariffs
        ];

        $this->view('billing/views/payments', $data);
    }

    public function storePayment()
    {
        $this->requirePermission('billing.process_payment');

        if (!isPost()) {
            $this->redirect('billing/invoices');
        }

        $this->requireCsrf();

        $invoiceId = $this->post('invoice_id');
        $method = $this->post('payment_method');
        $amount = floatval($this->post('amount', 0));
        $notes = $this->post('notes', '');
        
        $bankName = $this->post('bank_name', null);
        $cardNumber = $this->post('card_number', null);
        $reference = $this->post('transaction_reference', null);

        if ($amount <= 0) {
            $this->setFlash('error', 'Jumlah pembayaran harus lebih besar dari Rp 0.');
            $this->redirect('billing/payments?invoice_id=' . $invoiceId);
        }

        try {
            Database::beginTransaction();

            $invoice = Database::fetchOne("SELECT * FROM invoices WHERE id = ? FOR UPDATE", [$invoiceId]);
            if (!$invoice) {
                throw new Exception('Tagihan tidak ditemukan.');
            }
            if (in_array($invoice['payment_status'] ?? '', ['cancelled', 'refunded'], true)) {
                throw new Exception('Pembayaran ditolak karena tagihan sudah dibatalkan atau di-refund.');
            }
            if ($amount > (float) $invoice['outstanding_amount']) {
                throw new Exception('Jumlah pembayaran melebihi sisa tagihan (' . formatRupiah($invoice['outstanding_amount']) . ').');
            }

            $paymentNum = generateDocumentNumber('PAY', 'payments', 'payment_number');
            $paymentId = Database::insert('payments', [
                'payment_number' => $paymentNum,
                'invoice_id' => $invoiceId,
                'patient_id' => $invoice['patient_id'],
                'payment_date' => date('Y-m-d H:i:s'),
                'payment_method' => $method,
                'amount' => $amount,
                'bank_name' => $bankName,
                'card_number' => $cardNumber,
                'transaction_reference' => $reference,
                'payment_status' => 'approved',
                'notes' => $notes,
                'received_by' => Session::getUserId(),
                'created_by' => Session::getUserId(),
                'created_at' => date('Y-m-d H:i:s')
            ]);

            $newPaid = (float) $invoice['paid_amount'] + $amount;
            $newOutstanding = (float) $invoice['total_amount'] - $newPaid;
            
            $status = 'partial';
            if (round($newOutstanding, 2) <= 0) {
                $status = 'paid';
                $newOutstanding = 0;
            }

            Database::update('invoices', [
                'paid_amount' => $newPaid,
                'outstanding_amount' => $newOutstanding,
                'payment_status' => $status,
                'updated_at' => date('Y-m-d H:i:s')
            ], ['id' => $invoiceId]);

            Database::commit();

            $this->logAudit('create', 'billing', 'payments', $paymentId, "Memproses pembayaran {$paymentNum} sebesar " . formatRupiah($amount) . " untuk invoice {$invoice['invoice_number']}");
            
            $this->setFlash('success', 'Pembayaran berhasil disimpan. Status tagihan: ' . strtoupper($status));
            $this->redirect('billing/payments?invoice_id=' . $invoiceId);

        } catch (Exception $e) {
            if (Database::getConnection()->inTransaction()) {
                Database::rollback();
            }
            error_log("Error store payment: " . $e->getMessage());
            $this->setFlash('error', $e->getMessage());
            $this->redirect('billing/payments?invoice_id=' . $invoiceId);
        }
    }

    public function outstanding()
    {
        $this->requirePermission('billing.view_invoices');
        if ($this->isPatientOnlyUser()) {
            $this->denyForbidden();
        }

        $search = $this->get('search', '');

        $query = "SELECT * FROM v_outstanding_invoices WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $query .= " AND (patient_name LIKE ? OR medical_record_number LIKE ? OR invoice_number LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $query .= " ORDER BY days_overdue DESC";

        $outstanding = Database::fetchAll($query, $params);

        $data = [
            'title' => 'Piutang & Tunggakan Pasien - SIMRS',
            'outstanding' => $outstanding,
            'filters' => [
                'search' => $search
            ]
        ];

        $this->view('billing/views/outstanding', $data);
    }

    public function receiptPdf($id)
    {
        $this->requirePermission('billing.process_payment');

        $id = (int)$id;
        $payment = Database::fetchOne(
            "SELECT py.*, i.invoice_number, i.invoice_date, p.full_name AS patient_name, p.medical_record_number, u.full_name AS cashier_name
             FROM payments py
             JOIN invoices i ON py.invoice_id = i.id
             JOIN patients p ON py.patient_id = p.id
             LEFT JOIN users u ON py.received_by = u.id
             WHERE py.id = ?",
            [$id]
        );

        if (!$payment) {
            $this->setFlash('error', 'Pembayaran tidak ditemukan.');
            $this->redirect('billing/invoices');
        }

        $hospital = BillingService::getHospitalHeader();
        $html = '
        <div style="font-family: monospace; color: #333; width: 100%; max-width: 400px; margin: 0 auto; padding: 10px; font-size: 12px; line-height: 1.4;">
            <div style="text-align: center; border-bottom: 1px dashed #333; padding-bottom: 10px; margin-bottom: 10px;">
                <h2 style="margin: 0; font-size: 16px; font-weight: bold;">' . e($hospital['name']) . '</h2>
                <p style="margin: 2px 0; font-size: 10px;">' . e($hospital['address']) . '</p>
                <p style="margin: 2px 0; font-size: 10px;">Telp: ' . e($hospital['phone']) . '</p>
            </div>
            
            <div style="text-align: center; margin-bottom: 15px;">
                <strong style="font-size: 13px;">KUITANSI PEMBAYARAN</strong><br>
                <span>No: ' . e($payment['payment_number']) . '</span>
            </div>
            
            <table style="width: 100%; font-size: 11px; margin-bottom: 15px;">
                <tr>
                    <td style="width: 35%; padding: 2px 0;">Tanggal</td>
                    <td style="width: 5%;">:</td>
                    <td>' . e(formatDatetime($payment['payment_date'] ?? null)) . '</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">No. Rekam Medis</td>
                    <td>:</td>
                    <td><strong>' . e($payment['medical_record_number']) . '</strong></td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">Nama Pasien</td>
                    <td>:</td>
                    <td>' . e($payment['patient_name']) . '</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">No. Tagihan</td>
                    <td>:</td>
                    <td>' . e($payment['invoice_number']) . '</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">Metode Bayar</td>
                    <td>:</td>
                    <td>' . strtoupper(e($payment['payment_method'] ?? '-')) . '</td>
                </tr>
            </table>
            
            <div style="border-top: 1px dashed #333; border-bottom: 1px dashed #333; padding: 10px 0; margin-bottom: 15px; text-align: center;">
                <span style="font-size: 11px;">NOMINAL PEMBAYARAN</span><br>
                <strong style="font-size: 20px; color: #111;">' . formatRupiah($payment['amount'] ?? 0) . '</strong>
            </div>
            
            <table style="width: 100%; font-size: 10px;">
                <tr>
                    <td style="width: 50%; text-align: center; padding-top: 40px;">
                        <p>Pasien</p>
                        <p style="margin-top: 40px;">(........................)</p>
                    </td>
                    <td style="width: 50%; text-align: center; padding-top: 40px;">
                        <p>Kasir</p>
                        <p style="margin-top: 40px; font-weight: bold;">( ' . e($payment['cashier_name'] ?: 'Petugas Kasir') . ' )</p>
                    </td>
                </tr>
            </table>
            
            <div style="text-align: center; margin-top: 20px; font-size: 9px; color: #666; border-top: 1px solid #eee; padding-top: 10px;">
                Terima kasih atas kunjungan Anda.<br>Semoga lekas sembuh.
            </div>
        </div>';

        if (php_sapi_name() !== 'cli') {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => [80, 150],
            'margin_left' => 5,
            'margin_right' => 5,
            'margin_top' => 5,
            'margin_bottom' => 5,
        ]);
        $mpdf->WriteHTML($html);
        $mpdf->Output('Kuitansi_' . e($payment['payment_number']) . '.pdf', \Mpdf\Output\Destination::DOWNLOAD);
        exit;
    }

    public function invoicePdf($id)
    {
        $this->requirePermission('billing.view_invoices');

        $id = (int)$id;
        $invoice = Database::fetchOne(
            "SELECT i.*, p.full_name AS patient_name, p.medical_record_number, p.gender, p.birth_date, p.insurance_type,
                     pv.visit_number, pv.visit_date, d.specialization, ud.full_name AS doctor_name
             FROM invoices i
             JOIN patients p ON i.patient_id = p.id
             LEFT JOIN patient_visits pv ON i.visit_id = pv.id
             LEFT JOIN doctors d ON pv.doctor_id = d.id
             LEFT JOIN users ud ON d.user_id = ud.id
             WHERE i.id = ?",
            [$id]
        );

        if (!$invoice) {
            $this->setFlash('error', 'Tagihan tidak ditemukan.');
            $this->redirect('billing/invoices');
        }

        $this->assertCanAccessPatient($invoice['patient_id']);

        $items = Database::fetchAll(
            "SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC",
            [$id]
        );

        $age = 0;
        if (!empty($invoice['birth_date'])) {
            $birthDate = new DateTime($invoice['birth_date']);
            $referenceDate = !empty($invoice['invoice_date']) ? new DateTime($invoice['invoice_date']) : new DateTime();
            $age = $birthDate->diff($referenceDate)->y;
        }

        $paymentStatus = $invoice['payment_status'] ?? 'unpaid';
        $statusColor = $paymentStatus === 'paid' ? '#2b8a3e' : ($paymentStatus === 'partial' ? '#ff9100' : '#dc3545');
        $statusText = strtoupper($paymentStatus);

        $hospital = BillingService::getHospitalHeader();
        $html = '
        <div style="font-family: Arial, sans-serif; color: #333; font-size: 12px; line-height: 1.4;">
            <table style="width: 100%; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px;">
                <tr>
                    <td style="width: 60%;">
                        <h1 style="margin: 0; font-size: 20px; color: #0b132b;">' . e($hospital['name']) . '</h1>
                        <p style="margin: 3px 0; font-size: 11px; color: #666;">' . e($hospital['address']) . '</p>
                        <p style="margin: 3px 0; font-size: 11px; color: #666;">Telp: ' . e($hospital['phone']) . ' | Email: ' . e($hospital['email']) . '</p>
                    </td>
                    <td style="text-align: right; vertical-align: top;">
                        <h2 style="margin: 0; font-size: 18px; color: #2196f3;">INVOICE TAGIHAN</h2>
                        <span style="font-size: 11px; color: #555;">No: ' . e($invoice['invoice_number']) . '</span><br>
                        <span style="font-size: 11px; color: #555;">Tanggal: ' . e(formatDatetime($invoice['invoice_date'] ?? null)) . '</span>
                    </td>
                </tr>
            </table>

            <table style="width: 100%; margin-bottom: 20px; background-color: #f8f9fa; padding: 10px; border-radius: 6px; border: 1px solid #e9ecef;">
                <tr>
                    <td style="width: 50%; vertical-align: top;">
                        <table style="width: 100%;">
                            <tr><td style="width: 35%; color: #666; padding: 2px 0;">No. Rekam Medis</td><td>:</td><td>' . e($invoice['medical_record_number']) . '</td></tr>
                            <tr><td style="color: #666; padding: 2px 0;">Nama Pasien</td><td>:</td><td>' . e($invoice['patient_name']) . '</td></tr>
                            <tr><td style="color: #666; padding: 2px 0;">Umur / Gender</td><td>:</td><td>' . $age . ' Tahun / ' . ($invoice['gender'] === 'male' ? 'Laki-laki' : 'Perempuan') . '</td></tr>
                        </table>
                    </td>
                    <td style="vertical-align: top;">
                        <table style="width: 100%;">
                            <tr><td style="width: 35%; color: #666; padding: 2px 0;">No. Kunjungan</td><td>:</td><td>' . e($invoice['visit_number'] ?: '-') . '</td></tr>
                            <tr><td style="color: #666; padding: 2px 0;">Dokter / Poli</td><td>:</td><td>' . e($invoice['doctor_name'] ? 'Dr. ' . $invoice['doctor_name'] : '-') . '</td></tr>
                            <tr><td style="color: #666; padding: 2px 0;">Metode Penjamin</td><td>:</td><td><strong style="color: #2196f3;">' . strtoupper(e($invoice['insurance_type'] ?? 'UMUM')) . '</strong></td></tr>
                        </table>
                    </td>
                </tr>
            </table>

            <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 11px;">
                <thead>
                    <tr style="background-color: #2196f3; color: white;">
                        <th style="padding: 8px; border: 1px solid #ddd; text-align: left; width: 5%;">No</th>
                        <th style="padding: 8px; border: 1px solid #ddd; text-align: left; width: 20%;">Jenis Item</th>
                        <th style="padding: 8px; border: 1px solid #ddd; text-align: left;">Keterangan / Rincian</th>
                        <th style="padding: 8px; border: 1px solid #ddd; text-align: right; width: 15%;">Harga Satuan</th>
                        <th style="padding: 8px; border: 1px solid #ddd; text-align: center; width: 10%;">Jumlah</th>
                        <th style="padding: 8px; border: 1px solid #ddd; text-align: right; width: 15%;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>';

        $no = 1;
        foreach ($items as $item) {
            $rawType = (string) ($item['item_type'] ?? '');
            $typeLabel = ucwords(str_replace('_', ' ', $rawType));
            if ($rawType === 'medicine') $typeLabel = 'Apotek / Obat';
            if ($rawType === 'consultation') $typeLabel = 'Konsultasi';
            if ($rawType === 'registration') $typeLabel = 'Pendaftaran';
            if ($rawType === 'laboratory') $typeLabel = 'Laboratorium';
            if ($rawType === 'treatment') $typeLabel = 'Tindakan';

            $html .= '
                    <tr>
                        <td style="padding: 8px; border: 1px solid #ddd;">' . $no++ . '</td>
                        <td style="padding: 8px; border: 1px solid #ddd;">' . e($typeLabel) . '</td>
                        <td style="padding: 8px; border: 1px solid #ddd;">' . e($item['item_name'] ?? $item['item_description'] ?? '-') . '</td>
                        <td style="padding: 8px; border: 1px solid #ddd; text-align: right;">' . number_format((float) ($item['unit_price'] ?? $item['price'] ?? 0), 0, ',', '.') . '</td>
                        <td style="padding: 8px; border: 1px solid #ddd; text-align: center;">' . number_format((float) ($item['quantity'] ?? 0)) . '</td>
                        <td style="padding: 8px; border: 1px solid #ddd; text-align: right; font-weight: bold;">' . number_format((float) ($item['total'] ?? 0), 0, ',', '.') . '</td>
                    </tr>';
        }

        $html .= '
                </tbody>
            </table>

            <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                <tr>
                    <td style="width: 50%; vertical-align: top;">
                        <div style="border: 2px solid ' . $statusColor . '; color: ' . $statusColor . '; font-weight: 800; font-size: 16px; padding: 10px; width: 180px; text-align: center; border-radius: 4px; text-transform: uppercase; margin-top: 15px;">
                            STATUS: ' . $statusText . '
                        </div>
                    </td>
                    <td style="vertical-align: top;">
                        <table style="width: 100%; font-size: 12px;">
                            <tr>
                                <td style="text-align: right; padding: 5px 10px; color: #666;">Total Tagihan</td>
                                <td style="text-align: right; padding: 5px 10px; width: 130px; font-weight: bold; border-bottom: 1px solid #ddd;">' . formatRupiah($invoice['total_amount'] ?? 0) . '</td>
                            </tr>
                            <tr>
                                <td style="text-align: right; padding: 5px 10px; color: #2b8a3e;">Jumlah Terbayar</td>
                                <td style="text-align: right; padding: 5px 10px; font-weight: bold; color: #2b8a3e; border-bottom: 1px solid #ddd;">' . formatRupiah($invoice['paid_amount'] ?? 0) . '</td>
                            </tr>
                            <tr style="background-color: #fdf2f2;">
                                <td style="text-align: right; padding: 7px 10px; font-weight: bold; color: #dc3545;">Sisa Pembayaran</td>
                                <td style="text-align: right; padding: 7px 10px; font-weight: bold; color: #dc3545; border-bottom: 2px double #dc3545;">' . formatRupiah($invoice['outstanding_amount'] ?? 0) . '</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <table style="width: 100%; margin-top: 50px; font-size: 11px;">
                <tr>
                    <td style="width: 50%; text-align: center;">
                        <p>Keluarga/Penanggung Jawab Pasien</p>
                        <p style="margin-top: 60px;">(...........................................)</p>
                    </td>
                    <td style="width: 50%; text-align: center;">
                        <p>Petugas Kasir Pembayaran</p>
                        <p style="margin-top: 60px; font-weight: bold;">( ' . e($this->getCurrentUser()['full_name'] ?? 'Kasir SIMRS') . ' )</p>
                        <p style="color: #666; font-size: 9px;">Staf Admisi & Billing</p>
                    </td>
                </tr>
            </table>
        </div>';

        if (php_sapi_name() !== 'cli') {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
        ]);
        $mpdf->WriteHTML($html);
        $mpdf->Output('Invoice_' . e($invoice['invoice_number']) . '.pdf', \Mpdf\Output\Destination::DOWNLOAD);
        exit;
    }

    public function addInvoiceItem($invoiceId)
    {
        $this->requirePermission('billing.create_invoice');
        if (!isPost()) {
            $this->redirect('billing/payments?invoice_id=' . (int) $invoiceId);
        }
        $this->requireCsrf();

        $invoiceId = (int) $invoiceId;
        $tariffId = (int) $this->post('tariff_id', 0);
        $qty = max(1, (int) $this->post('quantity', 1));
        $tariffClass = (string) $this->post('tariff_class', 'tariff_general');
        $allowedClasses = ['tariff_general', 'tariff_class_vip', 'tariff_class_1', 'tariff_class_2', 'tariff_class_3'];
        if (!in_array($tariffClass, $allowedClasses, true)) {
            $tariffClass = 'tariff_general';
        }

        $invoice = Database::fetchOne("SELECT id, visit_id FROM invoices WHERE id = ?", [$invoiceId]);
        $tariff = Database::fetchOne("SELECT * FROM service_tariffs WHERE id = ? AND is_active = 1", [$tariffId]);
        if (!$invoice || !$tariff) {
            $this->setFlash('error', 'Tagihan atau tarif layanan tidak ditemukan.');
            $this->redirect('billing/payments?invoice_id=' . $invoiceId);
        }

        $price = (float) ($tariff[$tariffClass] ?? 0);
        if ($price <= 0) {
            $price = (float) ($tariff['tariff_general'] ?? 0);
        }

        $typeMap = [
            'consultation' => 'consultation',
            'laboratory' => 'laboratory',
            'radiology' => 'radiology',
            'room' => 'room',
            'procedure' => 'procedure',
        ];
        $itemType = $typeMap[$tariff['category'] ?? 'other'] ?? 'other';

        try {
            Database::beginTransaction();
            BillingService::addItemAndRecalculate($invoice['visit_id'], [
                'item_type' => $itemType,
                'item_code' => $tariff['code'],
                'item_name' => $tariff['name'],
                'quantity' => $qty,
                'unit_price' => $price,
                'subtotal' => $price * $qty,
                'total' => $price * $qty,
            ], Auth::id());
            Database::commit();
            $this->logAudit('update', 'billing', 'invoice_items', $invoiceId, "Menambahkan item tarif {$tariff['name']} x{$qty}");
            $this->setFlash('success', "Item '{$tariff['name']}' berhasil ditambahkan ke tagihan.");
        } catch (Exception $e) {
            if (Database::getConnection()->inTransaction()) {
                Database::rollback();
            }
            $this->setFlash('error', 'Gagal menambahkan item tarif: ' . $e->getMessage());
        }

        $this->redirect('billing/payments?invoice_id=' . $invoiceId);
    }

    public function updateSplitBilling($invoiceId)
    {
        $this->requirePermission('billing.process_payment');
        if (!isPost()) {
            $this->redirect('billing/payments?invoice_id=' . (int) $invoiceId);
        }
        $this->requireCsrf();

        $invoiceId = (int) $invoiceId;
        $coverage = max(0, (float) $this->post('insurance_coverage', 0));

        try {
            Database::beginTransaction();
            $invoice = Database::fetchOne("SELECT id, total_amount FROM invoices WHERE id = ? FOR UPDATE", [$invoiceId]);
            if (!$invoice) {
                throw new Exception('Tagihan tidak ditemukan.');
            }
            $total = (float) $invoice['total_amount'];
            $coverage = min($total, $coverage);
            $patientResp = max(0, $total - $coverage);

            Database::update('invoices', [
                'insurance_coverage' => $coverage,
                'patient_responsibility' => $patientResp,
            ], ['id' => $invoiceId]);
            Database::commit();
            $this->logAudit('update', 'billing', 'invoices', $invoiceId, "Set split billing tanggungan asuransi " . formatRupiah($coverage));
            $this->setFlash('success', 'Rincian tanggungan asuransi/BPJS vs pasien berhasil diperbarui.');
        } catch (Exception $e) {
            if (Database::getConnection()->inTransaction()) {
                Database::rollback();
            }
            $this->setFlash('error', 'Gagal memperbarui split billing: ' . $e->getMessage());
        }

        $this->redirect('billing/payments?invoice_id=' . $invoiceId);
    }

    public function refundPayment($paymentId)
    {
        $this->requirePermission('billing.void_payment');
        if (!isPost()) {
            $this->redirect('billing/invoices');
        }
        $this->requireCsrf();

        $paymentId = (int) $paymentId;
        $reason = trim((string) $this->post('reason', 'Pembatalan / Void transaksi kasir'));
        $method = (string) $this->post('refund_method', 'cash');
        if (!in_array($method, ['cash', 'bank_transfer', 'return_to_card'], true)) {
            $method = 'cash';
        }

        try {
            Database::beginTransaction();
            $payment = Database::fetchOne("SELECT * FROM payments WHERE id = ? FOR UPDATE", [$paymentId]);
            if (!$payment || $payment['payment_status'] !== 'approved') {
                throw new Exception('Transaksi pembayaran tidak ditemukan atau sudah di-void/refund.');
            }

            $invoice = Database::fetchOne("SELECT * FROM invoices WHERE id = ? FOR UPDATE", [$payment['invoice_id']]);
            if (!$invoice) {
                throw new Exception('Invoice terkait tidak ditemukan.');
            }

            $refundNum = generateDocumentNumber('RFD', 'payment_refunds', 'refund_number');
            $refundAmount = (float) $payment['amount'];

            Database::insert('payment_refunds', [
                'refund_number' => $refundNum,
                'payment_id' => $paymentId,
                'invoice_id' => $invoice['id'],
                'patient_id' => $payment['patient_id'],
                'refund_date' => date('Y-m-d H:i:s'),
                'refund_amount' => $refundAmount,
                'refund_method' => $method,
                'reason' => $reason !== '' ? $reason : 'Void kasir',
                'approved_by' => Auth::id(),
                'approved_at' => date('Y-m-d H:i:s'),
                'created_by' => Auth::id(),
            ]);

            Database::update('payments', ['payment_status' => 'cancelled'], ['id' => $paymentId]);
            $newPaid = max(0, (float) $invoice['paid_amount'] - $refundAmount);
            Database::update('invoices', ['paid_amount' => $newPaid], ['id' => $invoice['id']]);
            BillingService::recalculateInvoice($invoice['id']);

            Database::commit();
            $this->logAudit('refund', 'billing', 'payment_refunds', $paymentId, "Void/Refund {$payment['payment_number']} ({$refundNum}) sebesar " . formatRupiah($refundAmount));
            $this->setFlash('success', "Pembayaran {$payment['payment_number']} berhasil di-void/refund ({$refundNum}).");
            $this->redirect('billing/payments?invoice_id=' . $invoice['id']);
        } catch (Exception $e) {
            if (Database::getConnection()->inTransaction()) {
                Database::rollback();
            }
            $this->setFlash('error', 'Gagal memproses refund: ' . $e->getMessage());
            $this->redirect('billing/invoices');
        }
    }

    public function tariffs()
    {
        $this->requirePermission('billing.view_invoices');
        if ($this->isPatientOnlyUser()) {
            $this->denyForbidden();
        }
        $tariffs = Database::fetchAll("SELECT * FROM service_tariffs ORDER BY category ASC, name ASC");
        $this->view('billing/views/tariffs', [
            'title' => 'Master Tarif Layanan RS - SIMRS',
            'tariffs' => $tariffs,
        ]);
    }

    public function storeTariff()
    {
        $this->requirePermission('billing.create_invoice');
        if (!isPost()) {
            $this->redirect('billing/tariffs');
        }
        $this->requireCsrf();

        $code = strtoupper(trim((string) $this->post('code', '')));
        $name = trim((string) $this->post('name', ''));
        $category = (string) $this->post('category', 'procedure');
        $allowedCat = ['consultation', 'procedure', 'laboratory', 'radiology', 'room', 'emergency', 'operation', 'other'];
        if ($code === '' || $name === '' || !in_array($category, $allowedCat, true)) {
            $this->setFlash('error', 'Kode, nama layanan, dan kategori wajib valid.');
            $this->redirect('billing/tariffs');
        }

        try {
            Database::insert('service_tariffs', [
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'tariff_class_vip' => (float) $this->post('tariff_class_vip', 0),
                'tariff_class_1' => (float) $this->post('tariff_class_1', 0),
                'tariff_class_2' => (float) $this->post('tariff_class_2', 0),
                'tariff_class_3' => (float) $this->post('tariff_class_3', 0),
                'tariff_general' => (float) $this->post('tariff_general', 0),
                'unit' => trim((string) $this->post('unit', 'kali')) ?: 'kali',
                'is_active' => 1,
                'created_by' => Auth::id(),
            ]);
            $this->logAudit('create', 'billing', 'service_tariffs', null, "Menambahkan tarif layanan {$code} - {$name}");
            $this->setFlash('success', 'Tarif layanan baru berhasil disimpan.');
        } catch (Exception $e) {
            $this->setFlash('error', 'Gagal menyimpan tarif (kode mungkin sudah dipakai).');
        }

        $this->redirect('billing/tariffs');
    }
}
