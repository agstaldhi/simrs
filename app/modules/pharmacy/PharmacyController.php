<?php

/**
 * Pharmacy Controller
 * 
 * Handles prescription processing, medicine dispensing, inventory stock reduction, and medicine master files.
 */
class PharmacyController extends Controller
{
    public function __construct()
    {
        $this->requireAuth();
    }

    public function prescriptions()
    {
        $this->requirePermission('pharmacy.view_prescriptions');

        $status = $this->get('status', 'pending');
        $search = $this->get('search', '');

        $query = "SELECT pr.*, p.medical_record_number, p.full_name AS patient_name, 
                         u.full_name AS doctor_name, pv.visit_number
                  FROM prescriptions pr
                  JOIN patients p ON pr.patient_id = p.id
                  JOIN doctors d ON pr.doctor_id = d.id
                  JOIN users u ON d.user_id = u.id
                  JOIN patient_visits pv ON pr.visit_id = pv.id
                  WHERE 1=1";
        
        $params = [];

        if (!empty($status)) {
            $query .= " AND pr.status = ?";
            $params[] = $status;
        }

        if (!empty($search)) {
            $query .= " AND (p.full_name LIKE ? OR p.medical_record_number LIKE ? OR pr.prescription_number LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $query .= " ORDER BY pr.created_at DESC";

        $prescriptions = Database::fetchAll($query, $params);

        foreach ($prescriptions as $key => $pres) {
            $prescriptions[$key]['items'] = Database::fetchAll(
                "SELECT pi.*, m.name AS medicine_name, m.code AS medicine_code, m.unit 
                 FROM prescription_items pi 
                 JOIN medicines m ON pi.medicine_id = m.id 
                 WHERE pi.prescription_id = ?",
                [$pres['id']]
            );
        }

        $data = [
            'title' => 'Resep Farmasi - SIMRS',
            'prescriptions' => $prescriptions,
            'filters' => [
                'status' => $status,
                'search' => $search
            ]
        ];

        $this->view('pharmacy/views/prescriptions', $data);
    }

    public function dispense($id)
    {
        $this->requirePermission('pharmacy.dispense');

        if (!isPost()) {
            $this->redirect('pharmacy/prescriptions');
        }

        $this->requireCsrf();

        $prescription = Database::fetchOne("SELECT * FROM prescriptions WHERE id = ?", [$id]);
        if (!$prescription) {
            $this->setFlash('error', 'Resep tidak ditemukan.');
            $this->redirect('pharmacy/prescriptions');
        }

        if ($prescription['status'] === 'dispensed') {
            $this->setFlash('warning', 'Resep ini sudah diserahkan sebelumnya.');
            $this->redirect('pharmacy/prescriptions?status=dispensed');
        }

        try {
            Database::beginTransaction();

            $prescription = Database::fetchOne("SELECT * FROM prescriptions WHERE id = ? FOR UPDATE", [$id]);
            if (!$prescription) {
                throw new Exception('Resep tidak ditemukan.');
            }
            if ($prescription['status'] === 'dispensed') {
                throw new Exception('Resep ini sudah diserahkan sebelumnya.');
            }
            if ($prescription['status'] === 'cancelled') {
                throw new Exception('Resep yang sudah dibatalkan tidak dapat diserahkan.');
            }

            $preferredLocation = 'main_pharmacy';
            if (!empty($prescription['visit_id'])) {
                $visit = Database::fetchOne("SELECT visit_type FROM patient_visits WHERE id = ?", [$prescription['visit_id']]);
                if (($visit['visit_type'] ?? '') === 'inpatient') {
                    $preferredLocation = 'inpatient_pharmacy';
                } elseif (($visit['visit_type'] ?? '') === 'emergency') {
                    $preferredLocation = 'igd_pharmacy';
                }
            }

            $items = Database::fetchAll("SELECT * FROM prescription_items WHERE prescription_id = ?", [$id]);
            $totalPrice = 0;

            foreach ($items as $item) {
                $neededQty = (int) $item['quantity'];
                if ($neededQty <= 0) {
                    continue;
                }

                $batches = Database::fetchAll(
                    "SELECT * FROM medicine_stock
                     WHERE medicine_id = ?
                       AND location IN (?, 'main_pharmacy')
                       AND quantity > 0
                       AND (expiry_date IS NULL OR expiry_date >= CURDATE())
                     ORDER BY (location = ?) DESC, COALESCE(expiry_date, '9999-12-31') ASC
                     FOR UPDATE",
                    [$item['medicine_id'], $preferredLocation, $preferredLocation]
                );

                $totalAvailable = array_sum(array_map(fn($b) => (int) $b['quantity'], $batches));
                $medDetails = Database::fetchOne("SELECT name, selling_price FROM medicines WHERE id = ?", [$item['medicine_id']]);
                if ($totalAvailable < $neededQty) {
                    throw new Exception("Stok obat aktif (non-kadaluarsa) '" . ($medDetails['name'] ?? 'Obat') . "' tidak mencukupi (butuh {$neededQty}, tersedia {$totalAvailable}).");
                }

                $itemPrice = (float) ($medDetails['selling_price'] ?? 0);
                $itemSubtotal = $itemPrice * $neededQty;
                $totalPrice += $itemSubtotal;

                Database::update('prescription_items', [
                    'unit_price' => $itemPrice,
                    'total_price' => $itemSubtotal,
                    'dispensed_quantity' => $neededQty,
                    'status' => 'dispensed'
                ], ['id' => $item['id']]);

                $remaining = $neededQty;
                foreach ($batches as $batch) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $qtyBefore = (int) $batch['quantity'];
                    $take = min($qtyBefore, $remaining);
                    $qtyAfter = $qtyBefore - $take;
                    $remaining -= $take;

                    Database::update('medicine_stock', [
                        'quantity' => $qtyAfter,
                        'last_updated' => date('Y-m-d H:i:s'),
                        'updated_by' => Session::getUserId()
                    ], ['id' => $batch['id']]);

                    Database::insert('medicine_stock_movements', [
                        'medicine_id' => $item['medicine_id'],
                        'movement_type' => 'out',
                        'reference_type' => 'prescription',
                        'reference_id' => $id,
                        'reference_number' => $prescription['prescription_number'],
                        'quantity' => -$take,
                        'unit_price' => $itemPrice,
                        'total_price' => $itemPrice * $take,
                        'batch_number' => $batch['batch_number'],
                        'expiry_date' => $batch['expiry_date'],
                        'location' => $batch['location'],
                        'stock_before' => $qtyBefore,
                        'stock_after' => $qtyAfter,
                        'movement_date' => date('Y-m-d H:i:s'),
                        'created_by' => Session::getUserId(),
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                }
            }

            Database::update('prescriptions', [
                'status' => 'dispensed',
                'total_amount' => $totalPrice,
                'dispensed_at' => date('Y-m-d H:i:s'),
                'dispensed_by' => Session::getUserId()
            ], ['id' => $id]);

            if ($prescription['visit_id'] && $totalPrice > 0) {
                BillingService::addItemAndRecalculate($prescription['visit_id'], [
                    'item_type' => 'medicine',
                    'item_code' => $prescription['prescription_number'],
                    'item_name' => 'Resep Obat (' . $prescription['prescription_number'] . ')',
                    'quantity' => 1,
                    'unit_price' => $totalPrice,
                    'subtotal' => $totalPrice,
                    'total' => $totalPrice,
                    'reference_id' => $id,
                ], Session::getUserId());
            }

            Database::commit();

            $this->logAudit('update', 'pharmacy', 'prescriptions', $id, "Menyerahkan obat & mengurangi stok untuk resep {$prescription['prescription_number']}");
            $this->setFlash('success', 'Resep berhasil diproses dan diserahkan ke pasien.');
            $this->redirect('pharmacy/prescriptions?status=dispensed');

        } catch (Exception $e) {
            Database::rollback();
            error_log("Error dispensing prescription: " . $e->getMessage());
            $this->setFlash('error', 'Gagal memproses resep. Error: ' . $e->getMessage());
            $this->redirect('pharmacy/prescriptions?status=pending');
        }
    }

    public function medicines()
    {
        $this->requirePermission('pharmacy.view_stock');

        $search = $this->get('search', '');
        $category = $this->get('category', '');

        $query = "SELECT * FROM medicines WHERE is_active = 1";
        $params = [];

        if (!empty($category)) {
            $query .= " AND category = ?";
            $params[] = $category;
        }

        if (!empty($search)) {
            $query .= " AND (name LIKE ? OR generic_name LIKE ? OR code LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $query .= " ORDER BY name ASC";

        $medicines = Database::fetchAll($query, $params);

        $data = [
            'title' => 'Master Data Obat - SIMRS',
            'medicines' => $medicines,
            'filters' => [
                'search' => $search,
                'category' => $category
            ]
        ];

        $this->view('pharmacy/views/medicines', $data);
    }

    public function stock()
    {
        $this->requirePermission('pharmacy.view_stock');

        $location = $this->get('location', 'main_pharmacy');
        $search = $this->get('search', '');

        $query = "SELECT ms.*, m.name AS medicine_name, m.code AS medicine_code, m.unit, m.generic_name
                  FROM medicine_stock ms
                  JOIN medicines m ON ms.medicine_id = m.id
                  WHERE ms.location = ?";
        
        $params = [$location];

        if (!empty($search)) {
            $query .= " AND (m.name LIKE ? OR m.code LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $query .= " ORDER BY m.name ASC, ms.expiry_date ASC";

        $stocks = Database::fetchAll($query, $params);

        $data = [
            'title' => 'Stok & Inventori Obat - SIMRS',
            'stocks' => $stocks,
            'filters' => [
                'location' => $location,
                'search' => $search
            ]
        ];

        $this->view('pharmacy/views/stock', $data);
    }
}
