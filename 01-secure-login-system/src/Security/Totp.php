<?php
declare(strict_types=1);

namespace Lunas\Security;

/**
 * Time-based one-time passwords (RFC 6238) — the 6-digit codes in Google Authenticator, Authy, etc.
 *
 *   T      = floor(unix_time / 30)                       (current 30-second step)
 *   H      = HMAC-SHA1(secret, T as an 8-byte big-endian number)
 *   o      = H[19] AND 0x0F                               (dynamic truncation offset)
 *   code   = (31-bit number in H[o..o+3]) mod 10^6
 */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const STEP = 30;
    private const DIGITS = 6;

    public static function newSecret(): string
    {
        return self::base32(random_bytes(20));      // 160 bits, as RFC 4226 recommends
    }

    public static function at(string $secret, int $step): string
    {
        $key = self::unbase32($secret);
        $hmac = hash_hmac('sha1', pack('J', $step), $key, true);
        $o = ord($hmac[19]) & 0x0F;
        $value = unpack('N', substr($hmac, $o, 4))[1] & 0x7FFFFFFF;
        return str_pad((string) ($value % 10 ** self::DIGITS), self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * Accepts the current step and one step before or after (±30 s of clock drift).
     * Steps already used are refused, so a code can't be replayed. Returns the matched step or null.
     */
    public static function check(string $secret, string $code, ?int $lastUsedStep): ?int
    {
        if (!preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $now = intdiv(time(), self::STEP);
        foreach ([$now, $now - 1, $now + 1] as $step) {
            if ($lastUsedStep !== null && $step <= $lastUsedStep) {
                continue;
            }
            if (hash_equals(self::at($secret, $step), $code)) {
                return $step;
            }
        }
        return null;
    }

    public static function uri(string $secret, string $issuer, string $account): string
    {
        return sprintf('otpauth://totp/%s:%s?secret=%s&issuer=%s&period=%d&digits=%d&algorithm=SHA1',
            rawurlencode($issuer), rawurlencode($account), $secret, rawurlencode($issuer), self::STEP, self::DIGITS);
    }

    private static function base32(string $bytes): string
    {
        $out = '';
        $buffer = 0;
        $bits = 0;
        foreach (str_split($bytes) as $byte) {
            $buffer = ($buffer << 8) | ord($byte);
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $out .= self::ALPHABET[($buffer >> $bits) & 31];
            }
        }
        if ($bits > 0) {
            $out .= self::ALPHABET[($buffer << (5 - $bits)) & 31];
        }
        return $out;
    }

    private static function unbase32(string $text): string
    {
        $out = '';
        $buffer = 0;
        $bits = 0;
        foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $text))) as $char) {
            $buffer = ($buffer << 5) | strpos(self::ALPHABET, $char);
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $out .= chr(($buffer >> $bits) & 0xFF);
            }
        }
        return $out;
    }
}
