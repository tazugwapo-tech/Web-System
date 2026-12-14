<?php
declare(strict_types=1);

namespace Lunas\Security;

use Lunas\Clock;
use Lunas\Database;

/**
 * Ten one-time recovery codes for when the phone is lost, like  kq7m-x3pa-9fvt.
 * Each has 12 random characters from a 31-letter alphabet ≈ 59 bits, so a fast keyed hash (HMAC-SHA256
 * with the secret app key) is enough — no slow password hash needed, and a leaked database alone can't
 * be checked offline. Codes are shown once and only their HMACs are stored.
 */
final class RecoveryCodes
{
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';   // no 0/o, 1/l/i

    public function __construct(private Database $db, private Crypto $crypto)
    {
    }

    /** @return string[] the plain codes — show them once, never store them */
    public function regenerate(int $userId): array
    {
        $this->db->run('DELETE FROM recovery_codes WHERE user_id = ?', [$userId]);
        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $raw = '';
            for ($j = 0; $j < 12; $j++) {
                $raw .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $this->db->run('INSERT INTO recovery_codes (user_id, code_hash, created_at) VALUES (?, ?, ?)', [$userId, $this->crypto->mac($raw), Clock::now()]);
            $codes[] = implode('-', str_split($raw, 4));
        }
        return $codes;
    }

    public function consume(int $userId, string $input): bool
    {
        $normalized = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $input));
        if (strlen($normalized) !== 12) {
            return false;
        }
        // The WHERE does the work: it only matches an unused code of THIS user.
        return $this->db->run(
            'UPDATE recovery_codes SET used_at = ? WHERE user_id = ? AND code_hash = ? AND used_at IS NULL',
            [Clock::now(), $userId, $this->crypto->mac($normalized)]
        )->rowCount() === 1;
    }

    public function remaining(int $userId): int
    {
        return (int) $this->db->value('SELECT COUNT(*) FROM recovery_codes WHERE user_id = ? AND used_at IS NULL', [$userId]);
    }

    public function clear(int $userId): void
    {
        $this->db->run('DELETE FROM recovery_codes WHERE user_id = ?', [$userId]);
    }
}
