<?php
declare(strict_types=1);

namespace Lunas\Security;

use Lunas\Clock;
use Lunas\Database;
use Lunas\Http\Request;

/**
 * Brute-force protection with EXPONENTIAL BACKOFF instead of a hard lockout.
 *
 *   f = failed attempts for this email since its last successful login (within the last 24 hours)
 *   wait(f) = 0                         when f <= 2
 *   wait(f) = min(2^(f - 2), 900) s     when f >= 3      → 2, 4, 8, 16, 32 … up to 15 minutes
 *
 * A real user who mistypes twice is never slowed down. A password-guessing bot is quickly limited
 * to one guess every 15 minutes (about 96 per day). Attempts made during the wait are refused
 * without checking the password, so they can't be used to guess.
 * A second rule caps failed attempts per IP address (stops one attacker trying many emails).
 */
final class Throttle
{
    public function __construct(private Database $db, private array $cfg)
    {
    }

    public static function delayFor(int $failures, int $free, int $max): int
    {
        return $failures <= $free ? 0 : (int) min(2 ** ($failures - $free), $max);
    }

    /** Seconds this email must still wait before the next attempt (0 = may try now). */
    public function secondsUntilAllowed(string $email): int
    {
        $lastSuccess = $this->db->value('SELECT MAX(created_at) FROM login_attempts WHERE email = ? AND success = 1', [$email]);
        $since = max((string) $lastSuccess, Clock::now(-60 * $this->cfg['window_minutes']));
        $row = $this->db->one(
            'SELECT COUNT(*) AS failures, MAX(created_at) AS last_failure FROM login_attempts WHERE email = ? AND success = 0 AND created_at > ?',
            [$email, $since]
        );
        $wait = self::delayFor((int) $row['failures'], $this->cfg['free_attempts'], $this->cfg['max_wait']);
        return $wait === 0 ? 0 : max(0, strtotime((string) $row['last_failure']) + $wait - time());
    }

    /** Seconds this IP address is still blocked (0 = not blocked). */
    public function secondsIpBlocked(string $ip): int
    {
        $window = 60 * $this->cfg['ip_minutes'];
        $row = $this->db->one(
            'SELECT COUNT(*) AS failures, MIN(created_at) AS oldest FROM login_attempts WHERE ip_address = ? AND success = 0 AND created_at > ?',
            [$ip, Clock::now(-$window)]
        );
        if ((int) $row['failures'] < $this->cfg['ip_limit']) {
            return 0;
        }
        return max(1, strtotime((string) $row['oldest']) + $window - time());
    }

    public function record(string $email, bool $success): void
    {
        $this->db->run(
            'INSERT INTO login_attempts (email, ip_address, success, created_at) VALUES (?, ?, ?, ?)',
            [$email, Request::ip(), $success ? 1 : 0, Clock::now()]
        );
    }

    public static function humanize(int $seconds): string
    {
        return $seconds < 60 ? "$seconds second" . ($seconds === 1 ? '' : 's') : (int) ceil($seconds / 60) . ' minute(s)';
    }
}
