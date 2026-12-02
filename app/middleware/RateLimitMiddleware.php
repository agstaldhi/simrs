<?php

/**
 * Rate Limit Middleware
 *
 * Limits requests per IP address to prevent abuse.
 */
class RateLimitMiddleware
{
    protected $maxRequests = 100;
    protected $window = 60;

    public function handle()
    {
        $ip = $this->getClientIP();
        $now = time();
        $newReset = $now + $this->window;

        try {
            Database::query(
                "INSERT INTO rate_limits (ip_address, request_count, reset_time)
                 VALUES (?, 1, ?)
                 ON DUPLICATE KEY UPDATE
                    request_count = IF(reset_time < ?, 1, request_count + 1),
                    reset_time = IF(reset_time < ?, ?, reset_time)",
                [$ip, $newReset, $now, $now, $newReset]
            );
            $record = Database::fetchOne("SELECT request_count, reset_time FROM rate_limits WHERE ip_address = ?", [$ip]);
            $count = (int) ($record['request_count'] ?? 1);
            $resetTime = (int) ($record['reset_time'] ?? $newReset);
        } catch (Exception $e) {
            // Fall back to session counters when DB rate-limit storage is unavailable
            $key = 'rate_limit_' . md5($ip);
            $requests = Session::get($key, [
                'count' => 0,
                'reset_time' => $newReset
            ]);

            if ($now > $requests['reset_time']) {
                $requests = [
                    'count' => 0,
                    'reset_time' => $newReset
                ];
            }

            $requests['count']++;
            $count = $requests['count'];
            $resetTime = $requests['reset_time'];
            Session::set($key, $requests);
        }

        header('X-RateLimit-Limit: ' . $this->maxRequests);
        header('X-RateLimit-Remaining: ' . max(0, $this->maxRequests - $count));
        header('X-RateLimit-Reset: ' . $resetTime);

        if ($count > $this->maxRequests) {
            $this->respondTooManyRequests(max(1, $resetTime - $now));
        }
    }

    protected function respondTooManyRequests($secondsRemaining)
    {
        http_response_code(429);
        header('Retry-After: ' . (int) $secondsRemaining);

        if (isAjax()) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Terlalu banyak request. Silakan coba lagi nanti.'
            ]);
        } else {
            echo '<h1>429 Too Many Requests</h1>';
            echo '<p>Terlalu banyak request. Silakan coba lagi dalam ' . $secondsRemaining . ' detik.</p>';
        }

        exit;
    }

    protected function getClientIP()
    {
        return getClientIP();
    }
}
