<?php

/**
 * Base Model providing shared CRUD, query helpers, pagination, and soft deletes.
 */
class Model
{
    protected $db;
    protected $table;
    protected $primaryKey = 'id';

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    protected function sanitizeIdentifier($identifier)
    {
        return '`' . preg_replace('/[^a-zA-Z0-9_]/', '', (string) $identifier) . '`';
    }

    protected function sanitizeOrderBy($orderBy)
    {
        $parts = array_filter(array_map('trim', explode(',', (string) $orderBy)));
        $safeParts = [];
        foreach ($parts as $part) {
            if (preg_match('/^([a-zA-Z0-9_]+)(?:\s+(ASC|DESC))?$/i', $part, $m)) {
                $dir = isset($m[2]) ? ' ' . strtoupper($m[2]) : '';
                $safeParts[] = '`' . $m[1] . '`' . $dir;
            }
        }
        return implode(', ', $safeParts);
    }

    public function find($id)
    {
        $table = $this->sanitizeIdentifier($this->table);
        $pk = $this->sanitizeIdentifier($this->primaryKey);
        $query = "SELECT * FROM {$table} WHERE {$pk} = ? LIMIT 1";
        return Database::fetchOne($query, [$id]);
    }

    public function findAll($conditions = [], $orderBy = null, $limit = null, $offset = null)
    {
        $table = $this->sanitizeIdentifier($this->table);
        $query = "SELECT * FROM {$table}";
        $params = [];

        if (!empty($conditions)) {
            $whereClauses = [];
            foreach ($conditions as $field => $value) {
                $col = $this->sanitizeIdentifier($field);
                if ($value === null) {
                    $whereClauses[] = "{$col} IS NULL";
                } else {
                    $whereClauses[] = "{$col} = ?";
                    $params[] = $value;
                }
            }
            $query .= " WHERE " . implode(' AND ', $whereClauses);
        }

        if ($orderBy) {
            $safeOrder = $this->sanitizeOrderBy($orderBy);
            if ($safeOrder !== '') {
                $query .= " ORDER BY {$safeOrder}";
            }
        }

        if ($limit !== null) {
            $query .= " LIMIT " . max(1, (int) $limit);
            if ($offset !== null) {
                $query .= " OFFSET " . max(0, (int) $offset);
            }
        }

        return Database::fetchAll($query, $params);
    }

    public function findOne($conditions)
    {
        $table = $this->sanitizeIdentifier($this->table);
        $whereClauses = [];
        $params = [];

        foreach ($conditions as $field => $value) {
            $col = $this->sanitizeIdentifier($field);
            if ($value === null) {
                $whereClauses[] = "{$col} IS NULL";
            } else {
                $whereClauses[] = "{$col} = ?";
                $params[] = $value;
            }
        }

        $query = "SELECT * FROM {$table} WHERE " . implode(' AND ', $whereClauses) . " LIMIT 1";
        return Database::fetchOne($query, $params);
    }

    public function create($data)
    {
        if (!isset($data['created_at'])) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }

        return Database::insert($this->table, $data);
    }

    public function update($id, $data)
    {
        if (!isset($data['updated_at'])) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        return Database::update($this->table, $data, [$this->primaryKey => $id]);
    }

    public function updateWhere($data, $conditions)
    {
        if (!isset($data['updated_at'])) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        return Database::update($this->table, $data, $conditions);
    }

    public function delete($id)
    {
        return Database::delete($this->table, [$this->primaryKey => $id]);
    }

    public function deleteWhere($conditions)
    {
        return Database::delete($this->table, $conditions);
    }

    public function count($conditions = [])
    {
        $table = $this->sanitizeIdentifier($this->table);
        $query = "SELECT COUNT(*) as total FROM {$table}";
        $params = [];

        if (!empty($conditions)) {
            $whereClauses = [];
            foreach ($conditions as $field => $value) {
                $col = $this->sanitizeIdentifier($field);
                if ($value === null) {
                    $whereClauses[] = "{$col} IS NULL";
                } else {
                    $whereClauses[] = "{$col} = ?";
                    $params[] = $value;
                }
            }
            $query .= " WHERE " . implode(' AND ', $whereClauses);
        }

        $result = Database::fetchOne($query, $params);
        return (int)$result['total'];
    }

    public function exists($conditions)
    {
        return $this->count($conditions) > 0;
    }

    public function query($query, $params = [])
    {
        return Database::query($query, $params);
    }

    public function fetchAll($query, $params = [])
    {
        return Database::fetchAll($query, $params);
    }

    public function fetchOne($query, $params = [])
    {
        return Database::fetchOne($query, $params);
    }

    public function beginTransaction()
    {
        return Database::beginTransaction();
    }

    public function commit()
    {
        return Database::commit();
    }

    public function rollback()
    {
        return Database::rollback();
    }

    public function paginate($page = 1, $perPage = 20, $conditions = [], $orderBy = null)
    {
        $page = max(1, (int) $page);
        $perPage = max(1, (int) $perPage);
        $offset = ($page - 1) * $perPage;

        $total = $this->count($conditions);
        $totalPages = (int) ceil($total / $perPage);

        $data = $this->findAll($conditions, $orderBy, $perPage, $offset);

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

    public function softDelete($id)
    {
        return $this->update($id, ['is_active' => 0]);
    }

    public function restore($id)
    {
        return $this->update($id, ['is_active' => 1]);
    }

    public function getTable()
    {
        return $this->table;
    }

    public function setTable($table)
    {
        $this->table = $table;
    }
}
