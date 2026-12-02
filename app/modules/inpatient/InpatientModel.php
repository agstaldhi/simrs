<?php

/**
 * Inpatient Model for Rawat Inap admissions, bed management, and nursing notes.
 */
class InpatientModel extends Model
{
    protected $table = 'patient_visits';
    protected $primaryKey = 'id';

    public function getActiveAdmissions()
    {
        $sql = "SELECT pv.*, 
                       p.medical_record_number, p.full_name as patient_name, p.nik, p.gender, p.birth_date,
                       r.name as room_name, r.code as room_code, r.floor, r.building,
                       u.full_name as doctor_name
                FROM {$this->table} pv
                JOIN patients p ON pv.patient_id = p.id
                LEFT JOIN rooms r ON pv.room_id = r.id
                LEFT JOIN doctors d ON pv.doctor_id = d.id
                LEFT JOIN users u ON d.user_id = u.id
                WHERE pv.visit_type = 'inpatient' 
                AND pv.visit_status IN ('registered', 'waiting', 'ongoing')
                ORDER BY pv.visit_date DESC";

        $admissions = Database::fetchAll($sql);

        foreach ($admissions as &$row) {
            $row['nik'] = Crypt::decrypt($row['nik']);
            $row['age'] = calculateAge($row['birth_date']);
        }

        return $admissions;
    }

    public function getAdmissionDetail($id)
    {
        $sql = "SELECT pv.*, 
                       p.medical_record_number, p.full_name as patient_name, p.nik, p.gender, p.birth_date, p.blood_type, p.phone,
                       r.name as room_name, r.code as room_code, r.floor, r.building, r.type as room_type,
                       u.full_name as doctor_name, d.specialization
                FROM {$this->table} pv
                JOIN patients p ON pv.patient_id = p.id
                LEFT JOIN rooms r ON pv.room_id = r.id
                LEFT JOIN doctors d ON pv.doctor_id = d.id
                LEFT JOIN users u ON d.user_id = u.id
                WHERE pv.id = ? LIMIT 1";

        $admission = Database::fetchOne($sql, [$id]);

        if ($admission) {
            $admission['nik'] = Crypt::decrypt($admission['nik']);
            $admission['age'] = calculateAge($admission['birth_date']);
        }

        return $admission;
    }

    public function getBedStatus()
    {
        $sql = "SELECT r.*, d.name as department_name,
                (r.capacity - r.available_beds) as occupied_beds
                FROM rooms r
                LEFT JOIN departments d ON r.department_id = d.id
                WHERE r.type IN ('inpatient', 'icu', 'emergency') 
                AND r.is_active = 1
                ORDER BY r.building ASC, r.floor ASC, r.code ASC";

        return Database::fetchAll($sql);
    }

    /**
     * Calculate inpatient bed occupancy statistics (BOR).
     */
    public function getInpatientStats()
    {
        $sql = "SELECT 
                SUM(capacity) as total_beds,
                SUM(available_beds) as available_beds,
                SUM(capacity - available_beds) as occupied_beds
                FROM rooms 
                WHERE type IN ('inpatient', 'icu', 'emergency') 
                AND is_active = 1";

        $stats = Database::fetchOne($sql);

        $total = intval($stats['total_beds'] ?? 0);
        $occupied = intval($stats['occupied_beds'] ?? 0);
        $bor = ($total > 0) ? round(($occupied / $total) * 100, 1) : 0;

        return [
            'total_beds' => $total,
            'available_beds' => intval($stats['available_beds'] ?? 0),
            'occupied_beds' => $occupied,
            'bor' => $bor
        ];
    }

    public function admitPatient($data)
    {
        $this->beginTransaction();
        try {
            $roomId = (int) ($data['room_id'] ?? 0);
            $patientId = (int) ($data['patient_id'] ?? 0);

            $existingAdmission = Database::fetchOne(
                "SELECT id FROM {$this->table}
                 WHERE patient_id = ? AND visit_type = 'inpatient' AND visit_status = 'ongoing'
                 LIMIT 1 FOR UPDATE",
                [$patientId]
            );
            if ($existingAdmission) {
                throw new Exception("Pasien sudah memiliki admisi rawat inap aktif.");
            }

            $room = Database::fetchOne(
                "SELECT capacity, available_beds, type, is_active FROM rooms WHERE id = ? FOR UPDATE",
                [$roomId]
            );

            if (
                !$room
                || !(int) ($room['is_active'] ?? 0)
                || !in_array($room['type'] ?? '', ['inpatient', 'icu', 'emergency'], true)
                || (int) $room['available_beds'] <= 0
            ) {
                throw new Exception("Ruangan tidak tersedia, tidak aktif, atau tempat tidur penuh.");
            }

            $data['visit_type'] = 'inpatient';
            $data['visit_status'] = 'ongoing';
            $data['admission_date'] = date('Y-m-d H:i:s');
            $data['visit_number'] = generateDocumentNumber('REG', 'patient_visits', 'visit_number');

            $visitId = parent::create($data);

            $newAvailable = (int) $room['available_beds'] - 1;
            Database::update('rooms', ['available_beds' => $newAvailable], ['id' => $roomId]);

            BillingService::getOrCreateVisitInvoice($visitId, $data['created_by'] ?? null);

            $this->commit();
            return $visitId;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function dischargePatient($id, $notes)
    {
        $this->beginTransaction();
        try {
            $visit = Database::fetchOne(
                "SELECT id, room_id, visit_type, admission_date, visit_date, visit_status
                 FROM {$this->table} WHERE id = ? FOR UPDATE",
                [$id]
            );

            if (
                !$visit
                || $visit['visit_type'] !== 'inpatient'
                || in_array($visit['visit_status'], ['completed', 'cancelled'], true)
            ) {
                throw new Exception("Kunjungan rawat inap tidak ditemukan atau sudah selesai/dibatalkan.");
            }

            $roomId = $visit['room_id'];
            $dischargeDate = date('Y-m-d H:i:s');

            // Charge at least 1 inpatient day even for same-day discharge
            $admissionSource = !empty($visit['admission_date']) ? $visit['admission_date'] : ($visit['visit_date'] ?? null);
            $admissionTime = !empty($admissionSource) ? strtotime((string) $admissionSource) : false;
            $dischargeTime = strtotime($dischargeDate);
            $secondsDiff = ($admissionTime !== false && $dischargeTime !== false)
                ? max(0, $dischargeTime - $admissionTime)
                : 0;
            $days = ceil($secondsDiff / (3600 * 24));
            $lengthOfStay = max(1, intval($days));

            $updateData = [
                'visit_status' => 'completed',
                'discharge_date' => $dischargeDate,
                'length_of_stay' => $lengthOfStay,
                'notes' => $notes
            ];

            Database::update($this->table, $updateData, ['id' => $id]);

            if ($roomId) {
                $room = Database::fetchOne("SELECT available_beds, capacity, name, type FROM rooms WHERE id = ? FOR UPDATE", [$roomId]);
                if ($room) {
                    $newAvailable = min($room['capacity'], $room['available_beds'] + 1);
                    Database::update('rooms', ['available_beds' => $newAvailable], ['id' => $roomId]);

                    $roomTariff = Database::fetchOne(
                        "SELECT code, name, tariff_general, tariff_class_3 FROM service_tariffs
                         WHERE category = 'room' AND is_active = 1
                         ORDER BY (code = ?) DESC, id ASC LIMIT 1",
                        [$room['type'] === 'icu' ? 'ROOM-ICU' : 'ROOM-STD']
                    );
                    $dailyPrice = (float) ($roomTariff['tariff_general'] ?? $roomTariff['tariff_class_3'] ?? 0);
                    if ($dailyPrice > 0) {
                        BillingService::addItemAndRecalculate($id, [
                            'item_type' => 'room',
                            'item_code' => $roomTariff['code'] ?? ('ROOM-' . $roomId),
                            'item_name' => 'Akomodasi Kamar ' . ($room['name'] ?? '') . " ({$lengthOfStay} hari)",
                            'quantity' => $lengthOfStay,
                            'unit_price' => $dailyPrice,
                            'subtotal' => $dailyPrice * $lengthOfStay,
                            'total' => $dailyPrice * $lengthOfStay,
                            'reference_id' => $id,
                        ]);
                    }
                }
            }

            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function transferBed($visitId, $toRoomId, $reason, $userId = null)
    {
        $this->beginTransaction();
        try {
            $visit = Database::fetchOne(
                "SELECT id, patient_id, room_id, visit_type, visit_status
                 FROM {$this->table} WHERE id = ? FOR UPDATE",
                [$visitId]
            );
            if (!$visit || $visit['visit_type'] !== 'inpatient' || $visit['visit_status'] !== 'ongoing') {
                throw new Exception("Kunjungan rawat inap aktif tidak ditemukan.");
            }

            $fromRoomId = $visit['room_id'] ? (int) $visit['room_id'] : null;
            $toRoomId = (int) $toRoomId;
            if ($fromRoomId === $toRoomId) {
                throw new Exception("Kamar tujuan sama dengan kamar saat ini.");
            }

            $toRoom = Database::fetchOne(
                "SELECT id, capacity, available_beds, type, is_active FROM rooms WHERE id = ? FOR UPDATE",
                [$toRoomId]
            );
            if (
                !$toRoom
                || !(int) ($toRoom['is_active'] ?? 0)
                || !in_array($toRoom['type'] ?? '', ['inpatient', 'icu', 'emergency'], true)
                || (int) $toRoom['available_beds'] <= 0
            ) {
                throw new Exception("Kamar tujuan tidak tersedia atau penuh.");
            }

            if ($fromRoomId) {
                $fromRoom = Database::fetchOne("SELECT id, available_beds, capacity FROM rooms WHERE id = ? FOR UPDATE", [$fromRoomId]);
                if ($fromRoom) {
                    Database::update('rooms', [
                        'available_beds' => min((int) $fromRoom['capacity'], (int) $fromRoom['available_beds'] + 1)
                    ], ['id' => $fromRoomId]);
                }
            }

            Database::update('rooms', [
                'available_beds' => max(0, (int) $toRoom['available_beds'] - 1)
            ], ['id' => $toRoomId]);

            Database::update($this->table, ['room_id' => $toRoomId], ['id' => $visitId]);

            Database::insert('bed_transfers', [
                'visit_id' => $visitId,
                'patient_id' => $visit['patient_id'],
                'from_room_id' => $fromRoomId,
                'to_room_id' => $toRoomId,
                'transfer_reason' => $reason,
                'transferred_by' => $userId,
                'transferred_at' => date('Y-m-d H:i:s'),
            ]);

            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function getNursingNotes($visitId)
    {
        $sql = "SELECT nn.*, u.full_name as nurse_name
                FROM nursing_notes nn
                JOIN users u ON nn.nurse_id = u.id
                WHERE nn.visit_id = ?
                ORDER BY nn.note_date DESC";

        return Database::fetchAll($sql, [$visitId]);
    }

    public function saveNursingNote($data)
    {
        return Database::insert('nursing_notes', $data);
    }
}
