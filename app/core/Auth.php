<?php

/**
 * Auth Class
 * 
 * Handles authentication and authorization
 */

class Auth
{
    public static function attempt($username, $password)
    {
        if (!self::checkRateLimit($username)) {
            self::logLoginAttempt($username, 'blocked', 'Too many failed attempts');
            return [
                'success' => false,
                'message' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam 15 menit.'
            ];
        }

        $query = "SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1 LIMIT 1";
        $user = Database::fetchOne($query, [$username, $username]);

        if (!$user) {
            self::logLoginAttempt($username, 'failed', 'User not found');
            return [
                'success' => false,
                'message' => 'Username atau password salah'
            ];
        }

        if (!password_verify($password, $user['password'])) {
            self::logLoginAttempt($username, 'failed', 'Wrong password');
            return [
                'success' => false,
                'message' => 'Username atau password salah'
            ];
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            Database::update('users', ['password' => self::hashPassword($password)], ['id' => $user['id']]);
        }

        $roles = self::getUserRoles($user['id']);
        $permissions = self::getUserPermissions($user['id']);

        Session::setUser([
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'roles' => $roles,
            'permissions' => $permissions
        ]);

        Database::update('users', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $_SERVER['REMOTE_ADDR'] ?? null
        ], ['id' => $user['id']]);

        self::logLoginAttempt($username, 'success', null);
        self::logAudit($user['id'], 'login', 'auth', 'users', $user['id'], 'Login berhasil');

        unset($user['password'], $user['password_reset_token']);

        return [
            'success' => true,
            'message' => 'Login berhasil',
            'user' => $user
        ];
    }

    public static function logout()
    {
        $userId = Session::getUserId();

        if ($userId) {
            self::logAudit($userId, 'logout', 'auth', 'users', $userId, 'Logout');
        }

        Session::logout();
    }

    public static function check()
    {
        return Session::isLoggedIn();
    }

    public static function user()
    {
        if (!self::check()) {
            return null;
        }
        return Session::getUser();
    }

    public static function id()
    {
        return Session::getUserId();
    }

    public static function can($permission)
    {
        return Session::hasPermission($permission);
    }

    public static function hasRole($role)
    {
        return Session::hasRole($role);
    }

    protected static function getUserRoles($userId)
    {
        $query = "SELECT r.name 
                  FROM roles r
                  JOIN user_roles ur ON r.id = ur.role_id
                  WHERE ur.user_id = ? AND r.is_active = 1";

        $results = Database::fetchAll($query, [$userId]);

        return array_column($results, 'name');
    }

    protected static function getUserPermissions($userId)
    {
        $query = "SELECT DISTINCT p.name
                  FROM permissions p
                  JOIN role_permissions rp ON p.id = rp.permission_id
                  JOIN user_roles ur ON rp.role_id = ur.role_id
                  WHERE ur.user_id = ?";

        $results = Database::fetchAll($query, [$userId]);

        return array_column($results, 'name');
    }

    protected static function checkRateLimit($username)
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $maxAttempts = defined('LOGIN_MAX_ATTEMPTS') ? (int) LOGIN_MAX_ATTEMPTS : 5;
        $lockoutDuration = defined('LOGIN_LOCKOUT_MINUTES') ? (int) LOGIN_LOCKOUT_MINUTES : 15;
        $windowStart = date('Y-m-d H:i:s', time() - ($lockoutDuration * 60));

        // Reset failed-attempt window after the latest successful login for this username+IP
        $lastSuccess = Database::fetchOne(
            "SELECT MAX(attempted_at) AS last_ok
             FROM login_attempts
             WHERE username = ? AND ip_address = ? AND attempt_result = 'success' AND attempted_at >= ?",
            [$username, $ip, $windowStart]
        );
        $effectiveStart = !empty($lastSuccess['last_ok']) ? max($windowStart, $lastSuccess['last_ok']) : $windowStart;

        $pairResult = Database::fetchOne(
            "SELECT COUNT(*) AS count
             FROM login_attempts
             WHERE username = ? AND ip_address = ? AND attempt_result = 'failed' AND attempted_at >= ?",
            [$username, $ip, $effectiveStart]
        );

        if (((int) ($pairResult['count'] ?? 0)) >= $maxAttempts) {
            return false;
        }

        // High IP-only cap to block distributed spraying without locking out an entire hospital NAT on 5 typos
        $ipResult = Database::fetchOne(
            "SELECT COUNT(*) AS count
             FROM login_attempts
             WHERE ip_address = ? AND attempt_result = 'failed' AND attempted_at >= ?",
            [$ip, $windowStart]
        );

        return ((int) ($ipResult['count'] ?? 0)) < ($maxAttempts * 5);
    }

    protected static function logLoginAttempt($username, $result, $reason = null)
    {
        try {
            Database::insert('login_attempts', [
                'username' => $username,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'attempt_result' => $result,
                'failure_reason' => $reason,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'attempted_at' => date('Y-m-d H:i:s')
            ]);
        } catch (Exception $e) {
            error_log("Failed to log login attempt: " . $e->getMessage());
        }
    }

    protected static function logAudit($userId, $action, $module, $table = null, $recordId = null, $description = null)
    {
        try {
            Database::insert('audit_logs', [
                'user_id' => $userId,
                'username' => Session::getUsername(),
                'action' => $action,
                'module' => $module,
                'table_name' => $table,
                'record_id' => $recordId,
                'description' => $description,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'request_method' => $_SERVER['REQUEST_METHOD'] ?? null,
                'request_url' => $_SERVER['REQUEST_URI'] ?? null
            ]);
        } catch (Exception $e) {
            error_log("Failed to log audit: " . $e->getMessage());
        }
    }

    public static function hashPassword($password)
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword($password, $hash)
    {
        return password_verify($password, $hash);
    }

    public static function generatePasswordResetToken($email)
    {
        $user = Database::fetchOne("SELECT id FROM users WHERE email = ? AND is_active = 1", [$email]);

        if (!$user) {
            return false;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        Database::update('users', [
            'password_reset_token' => $tokenHash,
            'password_reset_expires' => $expires
        ], ['id' => $user['id']]);

        return $token;
    }

    public static function verifyPasswordResetToken($token)
    {
        $token = (string) $token;
        if ($token === '') {
            return false;
        }

        $tokenHash = hash('sha256', $token);
        $now = date('Y-m-d H:i:s');
        $query = "SELECT id, username, email, full_name, is_active
                  FROM users
                  WHERE password_reset_token = ?
                  AND password_reset_expires > ?
                  AND is_active = 1
                  LIMIT 1";

        return Database::fetchOne($query, [$tokenHash, $now]);
    }

    public static function resetPassword($token, $newPassword)
    {
        $user = self::verifyPasswordResetToken($token);

        if (!$user) {
            return false;
        }

        $hashedPassword = self::hashPassword($newPassword);

        $affected = Database::update('users', [
            'password' => $hashedPassword,
            'password_reset_token' => null,
            'password_reset_expires' => null,
            'updated_at' => date('Y-m-d H:i:s')
        ], ['id' => $user['id'], 'password_reset_token' => hash('sha256', (string) $token)]);

        if ($affected > 0) {
            self::logAudit($user['id'], 'password_reset', 'auth', 'users', $user['id'], 'Reset password berhasil');
            return true;
        }

        return false;
    }
}
