<?php

class Validator
{
    public static function validate($data, $rules)
    {
        $errors = [];

        foreach ($rules as $field => $ruleSet) {
            $value = $data[$field] ?? null;
            $ruleList = explode('|', $ruleSet);

            foreach ($ruleList as $rule) {
                $params = [];

                if (strpos($rule, ':') !== false) {
                    list($rule, $paramString) = explode(':', $rule, 2);
                    $params = explode(',', $paramString);
                }

                $method = 'validate' . ucfirst($rule);

                if (method_exists(__CLASS__, $method)) {
                    $result = self::$method($field, $value, $params, $data);

                    if ($result !== true) {
                        $errors[$field] = $result;
                        break;
                    }
                }
            }
        }

        return $errors;
    }

    protected static function hasValue($value)
    {
        if (is_array($value)) {
            return !empty($value);
        }
        return $value !== null && trim((string) $value) !== '';
    }

    protected static function validateRequired($field, $value, $params, $data)
    {
        if (!self::hasValue($value)) {
            return self::getErrorMessage($field, 'required');
        }
        return true;
    }

    protected static function validateEmail($field, $value, $params, $data)
    {
        if (self::hasValue($value) && (is_array($value) || !filter_var($value, FILTER_VALIDATE_EMAIL))) {
            return self::getErrorMessage($field, 'email');
        }
        return true;
    }

    protected static function validateMin($field, $value, $params, $data)
    {
        $min = (int) ($params[0] ?? 0);
        if (self::hasValue($value)) {
            if (is_array($value)) {
                return self::getErrorMessage($field, 'min');
            }
            $len = function_exists('mb_strlen') ? mb_strlen((string) $value, 'UTF-8') : strlen((string) $value);
            if ($len < $min) {
                return str_replace(':min', (string) $min, self::getErrorMessage($field, 'min'));
            }
        }
        return true;
    }

    protected static function validateMax($field, $value, $params, $data)
    {
        $max = (int) ($params[0] ?? 0);
        if (self::hasValue($value)) {
            if (is_array($value)) {
                return self::getErrorMessage($field, 'max');
            }
            $len = function_exists('mb_strlen') ? mb_strlen((string) $value, 'UTF-8') : strlen((string) $value);
            if ($len > $max) {
                return str_replace(':max', (string) $max, self::getErrorMessage($field, 'max'));
            }
        }
        return true;
    }

    protected static function validateNumeric($field, $value, $params, $data)
    {
        if (self::hasValue($value) && (is_array($value) || !is_numeric($value))) {
            return self::getErrorMessage($field, 'numeric');
        }
        return true;
    }

    protected static function validateInteger($field, $value, $params, $data)
    {
        if (self::hasValue($value) && (is_array($value) || filter_var($value, FILTER_VALIDATE_INT) === false)) {
            return self::getErrorMessage($field, 'integer');
        }
        return true;
    }

    protected static function validateAlpha($field, $value, $params, $data)
    {
        if (self::hasValue($value) && (is_array($value) || !preg_match('/^[a-zA-Z\s]+$/', (string) $value))) {
            return self::getErrorMessage($field, 'alpha');
        }
        return true;
    }

    protected static function validateAlphanumeric($field, $value, $params, $data)
    {
        if (self::hasValue($value) && (is_array($value) || !preg_match('/^[a-zA-Z0-9\s]+$/', (string) $value))) {
            return self::getErrorMessage($field, 'alphanumeric');
        }
        return true;
    }

    protected static function validateDate($field, $value, $params, $data)
    {
        if (self::hasValue($value)) {
            if (is_array($value)) {
                return self::getErrorMessage($field, 'date');
            }
            $format = $params[0] ?? 'Y-m-d';
            $d = DateTime::createFromFormat($format, (string) $value);
            if (!$d || $d->format($format) !== (string) $value) {
                return self::getErrorMessage($field, 'date');
            }
        }
        return true;
    }

    protected static function validateUrl($field, $value, $params, $data)
    {
        if (self::hasValue($value) && (is_array($value) || !filter_var($value, FILTER_VALIDATE_URL))) {
            return self::getErrorMessage($field, 'url');
        }
        return true;
    }

    protected static function validateMatches($field, $value, $params, $data)
    {
        $matchField = $params[0] ?? null;
        if (self::hasValue($value) && $value !== ($data[$matchField] ?? null)) {
            $msg = str_replace(':other', self::formatFieldName((string) $matchField), 'Field :field harus sama dengan :other');
            return str_replace(':field', self::formatFieldName($field), $msg);
        }
        return true;
    }

    protected static function validateUnique($field, $value, $params, $data)
    {
        if (!self::hasValue($value)) {
            return true;
        }

        $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($params[0] ?? ''));
        $column = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($params[1] ?? $field));
        $exceptId = $params[2] ?? null;

        if ($table === '' || $column === '') {
            return true;
        }

        $query = "SELECT COUNT(*) as count FROM `{$table}` WHERE `{$column}` = ?";
        $queryParams = [$value];

        if ($exceptId) {
            $query .= " AND id != ?";
            $queryParams[] = $exceptId;
        }

        $result = Database::fetchOne($query, $queryParams);

        if ($result['count'] > 0) {
            return self::getErrorMessage($field, 'unique');
        }

        return true;
    }

    protected static function validateExists($field, $value, $params, $data)
    {
        if (!self::hasValue($value)) {
            return true;
        }

        $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($params[0] ?? ''));
        $column = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($params[1] ?? $field));

        if ($table === '' || $column === '') {
            return true;
        }

        $query = "SELECT COUNT(*) as count FROM `{$table}` WHERE `{$column}` = ?";
        $result = Database::fetchOne($query, [$value]);

        if ($result['count'] == 0) {
            return self::getErrorMessage($field, 'exists');
        }

        return true;
    }

    protected static function validateIn($field, $value, $params, $data)
    {
        if (self::hasValue($value) && (is_array($value) || !in_array((string) $value, $params, true))) {
            return self::getErrorMessage($field, 'in');
        }
        return true;
    }

    protected static function validatePhone($field, $value, $params, $data)
    {
        if (self::hasValue($value) && (is_array($value) || !preg_match('/^(\+62|62|0)[0-9]{9,12}$/', (string) $value))) {
            return self::getErrorMessage($field, 'phone');
        }
        return true;
    }

    protected static function validateNik($field, $value, $params, $data)
    {
        if (self::hasValue($value) && (is_array($value) || !preg_match('/^[0-9]{16}$/', (string) $value))) {
            return self::getErrorMessage($field, 'nik');
        }
        return true;
    }

    protected static function getErrorMessage($field, $rule)
    {
        $messages = [
            'required' => 'Field :field wajib diisi',
            'email' => 'Field :field harus berupa email yang valid',
            'min' => 'Field :field minimal :min karakter',
            'max' => 'Field :field maksimal :max karakter',
            'numeric' => 'Field :field harus berupa angka',
            'integer' => 'Field :field harus berupa bilangan bulat',
            'alpha' => 'Field :field hanya boleh berisi huruf',
            'alphanumeric' => 'Field :field hanya boleh berisi huruf dan angka',
            'date' => 'Field :field harus berupa tanggal yang valid',
            'url' => 'Field :field harus berupa URL yang valid',
            'matches' => 'Field :field harus sama dengan :field',
            'unique' => 'Field :field sudah digunakan',
            'exists' => 'Field :field tidak ditemukan',
            'in' => 'Field :field tidak valid',
            'phone' => 'Field :field harus berupa nomor telepon yang valid',
            'nik' => 'Field :field harus berupa NIK 16 digit yang valid'
        ];

        $message = $messages[$rule] ?? 'Field :field tidak valid';
        return str_replace(':field', self::formatFieldName($field), $message);
    }

    protected static function formatFieldName($field)
    {
        return ucwords(str_replace('_', ' ', $field));
    }

    public static function passed($errors)
    {
        return empty($errors);
    }

    public static function failed($errors)
    {
        return !empty($errors);
    }
}
