<?php

/**
 * HTTP REST API client using cURL.
 */
class HttpClient
{
    /**
     * Send an HTTP request and log masked request/response metadata.
     *
     * @return array{status_code: int, body: string|bool, error: string}
     */
    public static function request($method, $url, $headers = [], $body = null, $timeout = 15)
    {
        $ch = curl_init();

        $method = strtoupper((string) $method);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        $encodedBody = null;
        if ($body !== null) {
            if (is_array($body)) {
                $encodedBody = json_encode($body);
                if ($encodedBody === false) {
                    throw new Exception('HttpClient: Gagal melakukan json_encode payload.');
                }
            } else {
                $encodedBody = $body;
            }
        }

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($encodedBody !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedBody);
            }
        } elseif (in_array($method, ['PUT', 'PATCH', 'DELETE'], true)) {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($encodedBody !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedBody);
            }
        } else {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        self::logRequest($method, $url, $headers, $body, $statusCode, $response, $error);

        return [
            'status_code' => $statusCode,
            'body' => $response,
            'error' => $error
        ];
    }

    private static function redactSecrets($text)
    {
        $text = (string) $text;
        if ($text === '') {
            return '';
        }

        // Redact JSON / form secrets, tokens, and 16-digit NIK identifiers
        $patterns = [
            '/("(?:client_secret|access_token|refresh_token|secret_key|user_key|password|nik|noKartu)"\s*:\s*)"[^"]*"/i' => '$1"[REDACTED]"',
            '/((?:client_secret|access_token|refresh_token|password)=)[^&\s]+/i' => '$1[REDACTED]',
            '/\b[0-9]{16}\b/' => '[NIK_REDACTED]',
        ];

        $redacted = preg_replace(array_keys($patterns), array_values($patterns), $text);
        if (strlen((string) $redacted) > 2000) {
            return substr((string) $redacted, 0, 2000) . '...[TRUNCATED]';
        }
        return (string) $redacted;
    }

    private static function logRequest($method, $url, $headers, $body, $statusCode, $response, $error)
    {
        $logHeaders = [];
        foreach ($headers as $h) {
            if (stripos($h, 'X-Signature') === 0 || stripos($h, 'Authorization') === 0 || stripos($h, 'user_key') === 0) {
                $parts = explode(':', $h, 2);
                $logHeaders[] = $parts[0] . ': [MASKED]';
            } else {
                $logHeaders[] = $h;
            }
        }

        $logPath = STORAGE_PATH . '/logs/integration_http.log';
        $logDir = dirname($logPath);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }

        $safeUrl = self::redactSecrets($url);
        $safeBody = self::redactSecrets(is_array($body) ? json_encode($body) : (string) $body);
        $safeResponse = self::redactSecrets((string) $response);

        $logEntry = sprintf(
            "[%s] %s %s\nHeaders: %s\nPayload: %s\nStatus: %d\nResponse: %s\nError: %s\n%s\n",
            date('Y-m-d H:i:s'),
            $method,
            $safeUrl,
            json_encode($logHeaders),
            $safeBody,
            $statusCode,
            $safeResponse,
            $error ? $error : 'none',
            str_repeat('-', 80)
        );

        @error_log($logEntry, 3, $logPath);
    }
}
