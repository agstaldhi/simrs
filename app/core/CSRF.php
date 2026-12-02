<?php

/**
 * CSRF token generation and validation helper.
 */
class CSRF
{
    const TOKEN_NAME = 'csrf_token';
    const FORM_TOKEN_NAME = '_token';

    public static function generate()
    {
        if (!Session::has(self::TOKEN_NAME)) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::TOKEN_NAME, $token);
        }

        return Session::get(self::TOKEN_NAME);
    }

    public static function validate($token)
    {
        if (!Session::has(self::TOKEN_NAME)) {
            return false;
        }

        $sessionToken = (string) Session::get(self::TOKEN_NAME);

        // Constant-time comparison to avoid timing side-channels
        return hash_equals($sessionToken, (string) ($token ?? ''));
    }

    public static function getToken()
    {
        return self::generate();
    }

    public static function getField()
    {
        $token = self::getToken();
        return '<input type="hidden" name="' . self::FORM_TOKEN_NAME . '" value="' . $token . '">';
    }

    public static function verify($token = null)
    {
        if ($token === null) {
            $token = $_POST[self::FORM_TOKEN_NAME]
                ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        }

        return self::validate($token);
    }

    public static function require($token = null)
    {
        if (!self::verify($token)) {
            http_response_code(403);
            die('CSRF token validation failed');
        }
    }

    public static function regenerate()
    {
        Session::remove(self::TOKEN_NAME);
        return self::generate();
    }
}
