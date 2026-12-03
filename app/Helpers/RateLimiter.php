<?php
declare(strict_types=1);

namespace App\Helpers;

class RateLimiter
{
    public static function checkAndIncrement(string $key, int $maxAttempts = 10, int $windowSeconds = 300, int $blockSeconds = 600): bool
    {
        $row = Database::fetch('SELECT * FROM rate_limits WHERE rate_key = ? LIMIT 1', [$key]);
        $now = time();

        if (!$row) {
            Database::insert(
                'INSERT INTO rate_limits (rate_key, attempts, window_start, blocked_until) VALUES (?, 1, NOW(), NULL)',
                [$key]
            );
            return true;
        }

        if (!empty($row['blocked_until']) && strtotime($row['blocked_until']) > $now) {
            return false;
        }

        $windowStart = strtotime($row['window_start']);
        if (($now - $windowStart) > $windowSeconds) {
            Database::execute(
                'UPDATE rate_limits SET attempts = 1, window_start = NOW(), blocked_until = NULL WHERE id = ?',
                [(int) $row['id']]
            );
            return true;
        }

        $attempts = ((int) $row['attempts']) + 1;
        if ($attempts > $maxAttempts) {
            $blockedUntil = date('Y-m-d H:i:s', $now + $blockSeconds);
            Database::execute(
                'UPDATE rate_limits SET attempts = ?, blocked_until = ? WHERE id = ?',
                [$attempts, $blockedUntil, (int) $row['id']]
            );
            return false;
        }

        Database::execute(
            'UPDATE rate_limits SET attempts = ? WHERE id = ?',
            [$attempts, (int) $row['id']]
        );
        return true;
    }
}
