<?php

/**
 * Session management helper with cookie hardening and periodic ID rotation.
 */
class Session
{
    public static function init()
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_samesite', 'Strict');

            if (defined('APP_ENV') && APP_ENV === 'production') {
                ini_set('session.cookie_secure', 1);
            }

            session_name(defined('SESSION_NAME') ? SESSION_NAME : 'SIMRS_SESSION');
            ini_set('session.gc_maxlifetime', defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 7200);
            session_start();

            // Rotate session ID every 30 minutes to mitigate session fixation
            if (!isset($_SESSION['created'])) {
                $_SESSION['created'] = time();
            } elseif (time() - $_SESSION['created'] > 1800) {
                self::regenerate();
            }

            self::checkTimeout();
        }
    }

    public static function set($key, $value)
    {
        $_SESSION[$key] = $value;
    }

    public static function get($key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has($key)
    {
        return isset($_SESSION[$key]);
    }

    public static function remove($key)
    {
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }

    public static function clear()
    {
        $_SESSION = [];
    }

    public static function destroy()
    {
        self::clear();

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Strict',
                ]
            );
        }

        session_destroy();
    }

    public static function regenerate($deleteOld = true)
    {
        session_regenerate_id($deleteOld);
        $_SESSION['created'] = time();
    }

    protected static function checkTimeout()
    {
        $timeout = defined('SESSION_LIFETIME') ? (int) SESSION_LIFETIME : 7200;

        if (self::isLoggedIn() && isset($_SESSION['last_activity'])) {
            $elapsed = time() - $_SESSION['last_activity'];

            if ($elapsed > $timeout) {
                self::destroy();
                if (function_exists('isAjax') && isAjax()) {
                    http_response_code(401);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => false, 'message' => 'Sesi Anda telah berakhir. Silakan login kembali.']);
                    exit;
                }
                header('Location: ' . BASE_URL . '/auth/login?timeout=1');
                exit;
            }
        }

        $_SESSION['last_activity'] = time();
    }

    public static function setFlash($type, $message)
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message
        ];
    }

    public static function getFlash()
    {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }

    public static function isLoggedIn()
    {
        return self::has('user_id') && !empty(self::get('user_id'));
    }

    public static function getUserId()
    {
        return self::get('user_id');
    }

    public static function getUsername()
    {
        return self::get('username');
    }

    public static function getUser()
    {
        return [
            'id' => self::get('user_id'),
            'username' => self::get('username'),
            'full_name' => self::get('full_name'),
            'email' => self::get('email'),
            'roles' => self::get('roles', []),
            'permissions' => self::get('permissions', [])
        ];
    }

    public static function setUser($user)
    {
        self::regenerate(true);
        if (class_exists('CSRF')) {
            CSRF::regenerate();
        }

        self::set('user_id', $user['id']);
        self::set('username', $user['username']);
        self::set('full_name', $user['full_name']);
        self::set('email', $user['email']);
        self::set('roles', $user['roles'] ?? []);
        self::set('permissions', $user['permissions'] ?? []);
        self::set('login_time', time());
        self::set('ip_address', $_SERVER['REMOTE_ADDR'] ?? null);
    }

    public static function logout()
    {
        self::destroy();
    }

    public static function hasPermission($permission)
    {
        $permissions = self::get('permissions', []);
        return in_array($permission, $permissions);
    }

    public static function hasRole($role)
    {
        $roles = self::get('roles', []);
        return in_array($role, $roles);
    }

    public static function getId()
    {
        return session_id();
    }

    public static function all()
    {
        return $_SESSION;
    }
}
