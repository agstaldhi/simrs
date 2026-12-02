<?php

/**
 * Singleton PDO wrapper supporting prepared statements, query helpers, and transactions.
 */
class Database
{
    private static $instance = null;
    private static $pdo = null;

    private function __construct()
    {
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function getConnection()
    {
        if (self::$pdo === null) {
            try {
                $config = require __DIR__ . '/../../config/db.php';

                self::$pdo = new PDO(
                    $config['dsn'],
                    $config['user'],
                    $config['pass'],
                    $config['options']
                );

                self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (PDOException $e) {
                error_log("Database Connection Error: " . $e->getMessage());

                if (APP_ENV === 'production') {
                    throw new Exception("Database connection failed. Please contact administrator.");
                } else {
                    throw new Exception("Database Error: " . $e->getMessage());
                }
            }
        }

        return self::$pdo;
    }

    public static function query($query, $params = [])
    {
        try {
            $pdo = self::getConnection();
            $stmt = $pdo->prepare($query);
            if (is_array($params) && !empty($params)) {
                $isList = array_is_list($params);
                foreach ($params as $key => $value) {
                    $paramKey = $isList ? ($key + 1) : $key;
                    if (is_int($value)) {
                        $stmt->bindValue($paramKey, $value, PDO::PARAM_INT);
                    } elseif (is_bool($value)) {
                        $stmt->bindValue($paramKey, $value, PDO::PARAM_BOOL);
                    } elseif ($value === null) {
                        $stmt->bindValue($paramKey, null, PDO::PARAM_NULL);
                    } else {
                        $stmt->bindValue($paramKey, (string) $value, PDO::PARAM_STR);
                    }
                }
                $stmt->execute();
            } else {
                $stmt->execute();
            }
            return $stmt;
        } catch (PDOException $e) {
            error_log("Query Error: " . $e->getMessage() . " | Query: " . $query);
            throw $e;
        }
    }

    public static function fetchOne($query, $params = [])
    {
        $stmt = self::query($query, $params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function fetchAll($query, $params = [])
    {
        $stmt = self::query($query, $params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function insert($table, $data)
    {
        $table = '`' . preg_replace('/[^a-zA-Z0-9_]/', '', $table) . '`';

        $fields = array_keys($data);
        $values = array_values($data);

        $sanitizedFields = array_map(function($field) {
            return '`' . preg_replace('/[^a-zA-Z0-9_]/', '', $field) . '`';
        }, $fields);

        $fieldList = implode(', ', $sanitizedFields);
        $placeholders = implode(', ', array_fill(0, count($fields), '?'));

        $query = "INSERT INTO {$table} ({$fieldList}) VALUES ({$placeholders})";

        self::query($query, $values);

        return self::getConnection()->lastInsertId();
    }

    public static function update($table, $data, $where)
    {
        $table = '`' . preg_replace('/[^a-zA-Z0-9_]/', '', $table) . '`';

        $setClause = [];
        $values = [];

        foreach ($data as $field => $value) {
            $sanitizedField = '`' . preg_replace('/[^a-zA-Z0-9_]/', '', $field) . '`';
            $setClause[] = "{$sanitizedField} = ?";
            $values[] = $value;
        }

        $whereClause = [];
        foreach ($where as $field => $value) {
            $sanitizedField = '`' . preg_replace('/[^a-zA-Z0-9_]/', '', $field) . '`';
            $whereClause[] = "{$sanitizedField} = ?";
            $values[] = $value;
        }

        $query = "UPDATE {$table} SET " . implode(', ', $setClause) .
            " WHERE " . implode(' AND ', $whereClause);

        $stmt = self::query($query, $values);
        return $stmt->rowCount();
    }

    public static function delete($table, $where)
    {
        $table = '`' . preg_replace('/[^a-zA-Z0-9_]/', '', $table) . '`';

        $whereClause = [];
        $values = [];

        foreach ($where as $field => $value) {
            $sanitizedField = '`' . preg_replace('/[^a-zA-Z0-9_]/', '', $field) . '`';
            $whereClause[] = "{$sanitizedField} = ?";
            $values[] = $value;
        }

        $query = "DELETE FROM {$table} WHERE " . implode(' AND ', $whereClause);

        $stmt = self::query($query, $values);
        return $stmt->rowCount();
    }

    public static function beginTransaction()
    {
        return self::getConnection()->beginTransaction();
    }

    public static function commit()
    {
        return self::getConnection()->commit();
    }

    public static function rollback()
    {
        return self::getConnection()->rollBack();
    }

    public static function tableExists($table)
    {
        try {
            $safeTable = '`' . preg_replace('/[^a-zA-Z0-9_]/', '', (string) $table) . '`';
            $result = self::getConnection()->query("SELECT 1 FROM {$safeTable} LIMIT 1");
            return $result !== false;
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function getTableColumns($table)
    {
        $safeTable = '`' . preg_replace('/[^a-zA-Z0-9_]/', '', (string) $table) . '`';
        $query = "DESCRIBE {$safeTable}";
        return self::fetchAll($query);
    }

    /**
     * Escape a literal value for legacy SQL strings; prefer prepared statements for new queries.
     */
    public static function escape($value)
    {
        return self::getConnection()->quote($value);
    }

    public static function close()
    {
        self::$pdo = null;
    }

    private function __clone() {}

    public function __unserialize(array $data): void
    {
        throw new Exception("Cannot unserialize singleton");
    }
}
