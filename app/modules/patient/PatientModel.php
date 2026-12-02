<?php

/**
 * Patient Model
 * 
 * Handles database operations for patients
 */

class PatientModel extends Model
{
    protected $table = 'patients';
    protected $primaryKey = 'id';

    public function search($query, $page = 1, $perPage = 20)
    {
        $page = max(1, (int) $page);
        $perPage = max(1, (int) $perPage);
        $offset = ($page - 1) * $perPage;

        // Search by MRN, NIK (hash lookup), name, or phone
        $sql = "SELECT * FROM {$this->table} 
                WHERE is_active = 1 
                AND (
                    medical_record_number LIKE ? 
                    OR (nik_hash = ?)
                    OR full_name LIKE ?
                    OR phone LIKE ?
                    OR mobile LIKE ?
                )
                ORDER BY created_at DESC
                LIMIT ? OFFSET ?";

        $searchParam = "%{$query}%";
        $nikHashParam = Crypt::hash($query);
        $params = [$searchParam, $nikHashParam, $searchParam, $searchParam, $searchParam, $perPage, $offset];

        $data = Database::fetchAll($sql, $params);
        $data = array_map([$this, 'decryptPatient'], $data);

        // Get total count for pagination
        $countSql = "SELECT COUNT(*) as count FROM {$this->table} 
                     WHERE is_active = 1 
                     AND (
                          medical_record_number LIKE ? 
                          OR (nik_hash = ?)
                          OR full_name LIKE ?
                          OR phone LIKE ?
                          OR mobile LIKE ?
                      )";

        $countParams = [$searchParam, $nikHashParam, $searchParam, $searchParam, $searchParam];
        $total = Database::fetchOne($countSql, $countParams)['count'];

        $totalPages = ceil($total / $perPage);

        return [
            'data' => $data,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'has_next' => $page < $totalPages,
            'has_prev' => $page > 1
        ];
    }

    public function getByMRN($mrn)
    {
        return $this->findOne(['medical_record_number' => $mrn]);
    }

    public function getByNIK($nik)
    {
        return $this->findOne(['nik' => $nik]);
    }

    public function getStatistics()
    {
        return [
            'total' => $this->count(['is_active' => 1]),
            'today' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM {$this->table} 
                 WHERE DATE(registration_date) = CURDATE()"
            )['count'],
            'this_month' => Database::fetchOne(
                "SELECT COUNT(*) as count FROM {$this->table} 
                 WHERE MONTH(registration_date) = MONTH(CURDATE()) 
                 AND YEAR(registration_date) = YEAR(CURDATE())"
            )['count'],
            'male' => $this->count(['is_active' => 1, 'gender' => 'male']),
            'female' => $this->count(['is_active' => 1, 'gender' => 'female'])
        ];
    }

    public function getWithVisits($id)
    {
        $patient = $this->find($id);

        if (!$patient) {
            return false;
        }

        $patient['visits'] = Database::fetchAll(
            "SELECT pv.*, 
                    d.employee_number, 
                    u.full_name as doctor_name,
                    p.name as polyclinic_name,
                    r.name as room_name
             FROM patient_visits pv
             LEFT JOIN doctors d ON pv.doctor_id = d.id
             LEFT JOIN users u ON d.user_id = u.id
             LEFT JOIN polyclinics p ON pv.polyclinic_id = p.id
             LEFT JOIN rooms r ON pv.room_id = r.id
             WHERE pv.patient_id = ?
             ORDER BY pv.visit_date DESC",
            [$id]
        );

        $patient['allergies'] = Database::fetchAll(
            "SELECT * FROM allergies WHERE patient_id = ? AND is_active = 1",
            [$id]
        );

        return $patient;
    }

    public function getActiveCount()
    {
        return $this->count(['is_active' => 1]);
    }

    public function getByInsuranceType($insuranceType)
    {
        return $this->findAll(['insurance_type' => $insuranceType, 'is_active' => 1]);
    }

    public function getBirthdayThisMonth()
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE MONTH(birth_date) = MONTH(CURDATE())
                AND is_active = 1
                ORDER BY DAY(birth_date) ASC";

        $data = Database::fetchAll($sql);
        return array_map([$this, 'decryptPatient'], $data);
    }

    // Overrides and crypto helpers for UU PDP compliance
    public function find($id)
    {
        $patient = parent::find($id);
        return $patient ? $this->decryptPatient($patient) : false;
    }

    public function findAll($conditions = [], $orderBy = null, $limit = null, $offset = null)
    {
        $patients = parent::findAll($conditions, $orderBy, $limit, $offset);
        return array_map([$this, 'decryptPatient'], $patients);
    }

    public function findOne($conditions)
    {
        $conditions = $this->hashConditions($conditions);
        $patient = parent::findOne($conditions);
        return $patient ? $this->decryptPatient($patient) : false;
    }

    public function count($conditions = [])
    {
        return parent::count($this->hashConditions($conditions));
    }

    public function exists($conditions)
    {
        return parent::exists($this->hashConditions($conditions));
    }

    public function create($data)
    {
        $data = $this->encryptPatient($data);
        return parent::create($data);
    }

    public function update($id, $data)
    {
        $data = $this->encryptPatient($data);
        return parent::update($id, $data);
    }

    private function encryptPatient($data)
    {
        if (array_key_exists('nik', $data)) {
            $nik = trim((string) ($data['nik'] ?? ''));
            if ($nik === '') {
                $data['nik'] = null;
                $data['nik_hash'] = null;
            } else {
                $data['nik_hash'] = Crypt::hash($nik);
                $data['nik'] = Crypt::encrypt($nik);
            }
        }
        if (array_key_exists('insurance_number', $data)) {
            $ins = trim((string) ($data['insurance_number'] ?? ''));
            if ($ins === '') {
                $data['insurance_number'] = null;
                $data['insurance_number_hash'] = null;
            } else {
                $data['insurance_number_hash'] = Crypt::hash($ins);
                $data['insurance_number'] = Crypt::encrypt($ins);
            }
        }
        return $data;
    }

    public function decryptPatient($data)
    {
        if (empty($data)) return $data;
        
        if (isset($data['nik'])) {
            $data['nik'] = Crypt::decrypt($data['nik']);
        }
        if (isset($data['insurance_number'])) {
            $data['insurance_number'] = Crypt::decrypt($data['insurance_number']);
        }
        return $data;
    }

    private function hashConditions($conditions)
    {
        if (isset($conditions['nik'])) {
            $conditions['nik_hash'] = Crypt::hash($conditions['nik']);
            unset($conditions['nik']);
        }
        if (isset($conditions['insurance_number'])) {
            $conditions['insurance_number_hash'] = Crypt::hash($conditions['insurance_number']);
            unset($conditions['insurance_number']);
        }
        return $conditions;
    }
}
