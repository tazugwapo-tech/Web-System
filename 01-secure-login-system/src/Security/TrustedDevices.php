<?php
declare(strict_types=1);

namespace Lunas\Security;

use Lunas\Clock;
use Lunas\Database;
use Lunas\Http\Request;

/**
 * "Don't ask for a code on this device for 30 days."
 *
 * Uses the split-token pattern: the cookie holds  selector:validator.
 *  - selector  (public)  finds the row quickly
 *  - validator (secret)  is stored only as a SHA-256 hash and compared with hash_equals()
 * A leaked database can't be turned into working cookies, and timing can't reveal the secret.
 */
final class TrustedDevices
{
    public const COOKIE = 'LUNAS_TRUSTED';

    public function __construct(private Database $db, private int $days)
    {
    }

    public function remember(int $userId): void
    {
        $selector = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(32));
        $expires = time() + $this->days * 86400;
        $this->db->run(
            'INSERT INTO trusted_devices (user_id, selector, validator_hash, user_agent, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $selector, hash('sha256', $validator), Request::userAgent(), Clock::now(), date('Y-m-d H:i:s', $expires)]
        );
        setcookie(self::COOKIE, "$selector:$validator", [
            'expires' => $expires, 'path' => '/', 'secure' => Request::isHttps(), 'httponly' => true, 'samesite' => 'Strict',
        ]);
    }

    public function isTrusted(int $userId): bool
    {
        $cookie = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($cookie) || !preg_match('/^([a-f0-9]{18}):([a-f0-9]{64})$/', $cookie, $m)) {
            return false;
        }
        $row = $this->db->one('SELECT * FROM trusted_devices WHERE selector = ? AND user_id = ? AND expires_at > ?', [$m[1], $userId, Clock::now()]);
        if (!$row || !hash_equals($row['validator_hash'], hash('sha256', $m[2]))) {
            return false;
        }
        $this->db->run('UPDATE trusted_devices SET last_used_at = ? WHERE id = ?', [Clock::now(), $row['id']]);
        return true;
    }

    public function listFor(int $userId): array
    {
        return $this->db->all('SELECT id, user_agent, created_at, expires_at, last_used_at FROM trusted_devices WHERE user_id = ? AND expires_at > ? ORDER BY id DESC', [$userId, Clock::now()]);
    }

    /** Removes one device — only if it belongs to this user (object-level check in the WHERE). */
    public function forget(int $deviceId, int $userId): bool
    {
        return $this->db->run('DELETE FROM trusted_devices WHERE id = ? AND user_id = ?', [$deviceId, $userId])->rowCount() === 1;
    }

    public function forgetAll(int $userId): void
    {
        $this->db->run('DELETE FROM trusted_devices WHERE user_id = ?', [$userId]);
    }
}
