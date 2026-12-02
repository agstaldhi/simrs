<?php

/**
 * Shared visit invoice creation and race-safe recalculation helper.
 */
class BillingService
{
    /**
     * Fetch hospital profile details from hospital_info for PDFs and reports.
     */
    public static function getHospitalHeader()
    {
        $info = Database::fetchOne("SELECT name, address, city, phone, email FROM hospital_info ORDER BY id ASC LIMIT 1");
        return [
            'name' => $info['name'] ?? config('app.app_name', 'RUMAH SAKIT SIMRS'),
            'address' => trim(($info['address'] ?? 'Jl. Kesehatan No. 123') . (!empty($info['city']) ? ', ' . $info['city'] : '')),
            'phone' => $info['phone'] ?? '-',
            'email' => $info['email'] ?? '-',
        ];
    }

    /**
     * Fetch the invoice for a visit (locking the row) or create it if missing.
     */
    public static function getOrCreateVisitInvoice($visitId, $userId = null)
    {
        $visitId = (int) $visitId;
        if ($visitId <= 0) {
            throw new Exception('Visit ID tidak valid untuk pembuatan invoice.');
        }

        $pdo = Database::getConnection();
        $startedTx = !$pdo->inTransaction();
        if ($startedTx) {
            Database::beginTransaction();
        }

        try {
            $invoice = Database::fetchOne(
                "SELECT * FROM invoices WHERE visit_id = ? ORDER BY id ASC LIMIT 1 FOR UPDATE",
                [$visitId]
            );

            if ($invoice) {
                if ($startedTx) {
                    Database::commit();
                }
                return $invoice;
            }

            $visit = Database::fetchOne(
                "SELECT pv.id, pv.patient_id, pv.visit_type, pv.doctor_id, d.consultation_fee, d.employee_number, u.full_name AS doctor_name
                 FROM patient_visits pv
                 LEFT JOIN doctors d ON pv.doctor_id = d.id
                 LEFT JOIN users u ON d.user_id = u.id
                 WHERE pv.id = ?",
                [$visitId]
            );

            if (!$visit) {
                throw new Exception("Kunjungan ID {$visitId} tidak ditemukan.");
            }

            $invoiceType = in_array($visit['visit_type'], ['outpatient', 'inpatient', 'emergency'], true)
                ? $visit['visit_type']
                : 'outpatient';

            $invoiceNumber = generateDocumentNumber('INV', 'invoices', 'invoice_number');
            $now = date('Y-m-d H:i:s');
            $dueDate = date('Y-m-d', strtotime('+7 days'));

            $invoiceId = (int) Database::insert('invoices', [
                'invoice_number' => $invoiceNumber,
                'patient_id' => $visit['patient_id'],
                'visit_id' => $visitId,
                'invoice_date' => $now,
                'due_date' => $dueDate,
                'invoice_type' => $invoiceType,
                'payment_status' => 'unpaid',
                'subtotal' => 0,
                'discount_percentage' => 0,
                'discount_amount' => 0,
                'tax_percentage' => 0,
                'tax_amount' => 0,
                'total_amount' => 0,
                'paid_amount' => 0,
                'outstanding_amount' => 0,
                'billed_by' => $userId,
                'created_by' => $userId,
                'created_at' => $now,
            ]);

            $consultationFee = (float) ($visit['consultation_fee'] ?? 0);
            if ($consultationFee > 0 && !empty($visit['doctor_id'])) {
                Database::insert('invoice_items', [
                    'invoice_id' => $invoiceId,
                    'item_type' => 'consultation',
                    'item_code' => $visit['employee_number'] ?? ('DOC-' . $visit['doctor_id']),
                    'item_name' => 'Konsultasi Dokter' . (!empty($visit['doctor_name']) ? ' (' . $visit['doctor_name'] . ')' : ''),
                    'quantity' => 1,
                    'unit_price' => $consultationFee,
                    'subtotal' => $consultationFee,
                    'total' => $consultationFee,
                    'reference_id' => $visit['doctor_id'],
                    'created_at' => $now,
                ]);
                self::recalculateInvoice($invoiceId);
            }

            $created = Database::fetchOne("SELECT * FROM invoices WHERE id = ? FOR UPDATE", [$invoiceId]);

            if ($startedTx) {
                Database::commit();
            }

            return $created;
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                Database::rollback();
            }
            throw $e;
        }
    }

    /**
     * Add an invoice line item idempotently and recalculate invoice totals safely under row lock.
     */
    public static function addItemAndRecalculate($visitId, array $itemData, $userId = null)
    {
        $invoice = self::getOrCreateVisitInvoice($visitId, $userId);

        if (in_array($invoice['payment_status'] ?? '', ['cancelled', 'refunded'], true)) {
            throw new Exception('Tidak dapat menambahkan item ke invoice yang sudah dibatalkan/di-refund.');
        }

        if (!empty($itemData['item_type']) && !empty($itemData['reference_id'])) {
            $existing = Database::fetchOne(
                "SELECT id FROM invoice_items WHERE invoice_id = ? AND item_type = ? AND reference_id = ? LIMIT 1",
                [$invoice['id'], $itemData['item_type'], $itemData['reference_id']]
            );
            if ($existing) {
                return $invoice;
            }
        }

        $quantity = max(1, (int) ($itemData['quantity'] ?? 1));
        $unitPrice = (float) ($itemData['unit_price'] ?? 0);
        $subtotal = isset($itemData['subtotal']) ? (float) $itemData['subtotal'] : ($unitPrice * $quantity);
        $total = isset($itemData['total']) ? (float) $itemData['total'] : $subtotal;

        Database::insert('invoice_items', [
            'invoice_id' => $invoice['id'],
            'item_type' => $itemData['item_type'] ?? 'other',
            'item_code' => $itemData['item_code'] ?? null,
            'item_name' => $itemData['item_name'] ?? 'Layanan Rumah Sakit',
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
            'discount_percentage' => (float) ($itemData['discount_percentage'] ?? 0),
            'discount_amount' => (float) ($itemData['discount_amount'] ?? 0),
            'total' => $total,
            'reference_id' => $itemData['reference_id'] ?? null,
            'notes' => $itemData['notes'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return self::recalculateInvoice($invoice['id']);
    }

    /**
     * Recalculate invoice subtotal, tax, outstanding balance, and payment status under FOR UPDATE lock.
     */
    public static function recalculateInvoice($invoiceId)
    {
        $invoiceId = (int) $invoiceId;
        $inv = Database::fetchOne(
            "SELECT id, discount_percentage, tax_percentage, paid_amount, payment_status FROM invoices WHERE id = ? FOR UPDATE",
            [$invoiceId]
        );

        if (!$inv) {
            throw new Exception("Invoice ID {$invoiceId} tidak ditemukan.");
        }

        $totals = Database::fetchOne(
            "SELECT COALESCE(SUM(total), 0) AS subtotal FROM invoice_items WHERE invoice_id = ?",
            [$invoiceId]
        );

        $newSubtotal = (float) ($totals['subtotal'] ?? 0);
        $discountAmount = ((float) ($inv['discount_percentage'] ?? 0) / 100) * $newSubtotal;
        $taxAmount = ((float) ($inv['tax_percentage'] ?? 0) / 100) * max(0, $newSubtotal - $discountAmount);
        $newTotal = max(0, $newSubtotal - $discountAmount + $taxAmount);
        $paidAmount = (float) ($inv['paid_amount'] ?? 0);
        $outstanding = max(0, $newTotal - $paidAmount);

        $paymentStatus = $inv['payment_status'] ?? 'unpaid';
        if (!in_array($paymentStatus, ['cancelled', 'refunded'], true)) {
            if ($newTotal > 0 && round($outstanding, 2) <= 0) {
                $paymentStatus = 'paid';
                $outstanding = 0.0;
            } elseif ($paidAmount > 0 && round($outstanding, 2) > 0) {
                $paymentStatus = 'partial';
            } else {
                $paymentStatus = 'unpaid';
            }
        }

        Database::update('invoices', [
            'subtotal' => $newSubtotal,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'total_amount' => $newTotal,
            'outstanding_amount' => $outstanding,
            'payment_status' => $paymentStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ], ['id' => $invoiceId]);

        return Database::fetchOne("SELECT * FROM invoices WHERE id = ?", [$invoiceId]);
    }
}
