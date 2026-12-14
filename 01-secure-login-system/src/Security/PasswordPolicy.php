<?php
declare(strict_types=1);

namespace Lunas\Security;

/**
 * Password rules following NIST SP 800-63B-4:
 *  - at least 15 characters (the password can be the only factor), up to 128; spaces and any language allowed
 *  - NO composition rules ("must have a symbol") — they push people to Password1! patterns
 *  - screened against a blocklist of common passwords, the service's own name, and the user's name/email
 *  - simple patterns refused: repeated chunks ("abcabcabc…"), keyboard/alphabet/number runs
 */
final class PasswordPolicy
{
    private const RUNS = ['0123456789', '9876543210', 'abcdefghijklmnopqrstuvwxyz', 'zyxwvutsrqponmlkjihgfedcba', 'qwertyuiop', 'asdfghjkl', 'zxcvbnm'];
    private const CONTEXT_WORDS = ['lunascare', 'lunas', 'patient portal', 'clinic'];

    private ?array $blocklist = null;

    public function __construct(private array $config, private string $blocklistFile)
    {
    }

    /** @return string[] problems; empty means the password is accepted */
    public function check(string $password, string $email = '', string $name = ''): array
    {
        $errors = [];
        $length = mb_strlen($password);              // each Unicode character counts as one
        $lower = mb_strtolower($password);
        $compact = preg_replace('/\s+/u', '', $lower);

        if ($length < $this->config['min_length']) {
            $errors[] = "Use at least {$this->config['min_length']} characters (you have $length). Tip: a passphrase of 3–4 unrelated words is long and easy to remember.";
        }
        if ($length > $this->config['max_length']) {
            $errors[] = "Use at most {$this->config['max_length']} characters.";
        }
        if (!defined('PASSWORD_ARGON2ID') && strlen($password) > 72) {
            $errors[] = 'This server uses bcrypt, which only reads the first 72 bytes. Use a shorter password.';
        }

        $core = trim(preg_replace('/^[\d\W_]+|[\d\W_]+$/u', '', $lower));   // "Password2026!!" → "password"
        if ($this->isBlocked($compact) || ($core !== '' && $this->isBlocked($core))) {
            $errors[] = 'This password (or its main word) is on the list of the most common passwords attackers try first.';
        }
        // Any piece repeated, at any length: "abcabcabc", "passwordpassword", "monkeymonkey2026".
        $coreCompact = preg_replace('/\s+/u', '', $core);
        if (preg_match('/^(.+?)\1+$/us', $compact) || ($coreCompact !== '' && preg_match('/^(.+?)\1+$/us', $coreCompact))) {
            $errors[] = 'Avoid repeating the same piece (like "abcabcabc…" or "passwordpassword").';
        }
        foreach (self::RUNS as $run) {
            for ($i = 0; $i <= strlen($run) - 6; $i++) {
                if (str_contains($compact, substr($run, $i, 6))) {
                    $errors[] = 'Avoid keyboard or alphabet runs like "qwerty", "abcdef" or "123456".';
                    break 2;
                }
            }
        }
        foreach (self::CONTEXT_WORDS as $word) {
            if (str_contains($lower, $word)) {
                $errors[] = 'Don\'t use the name of this service in your password.';
                break;
            }
        }
        $personal = preg_split('/[\s.@_\-+]+/u', mb_strtolower((string) strstr($email, '@', true) . ' ' . $name)) ?: [];
        foreach ($personal as $piece) {
            if (mb_strlen($piece) >= 3 && str_contains($lower, $piece)) {
                $errors[] = 'Don\'t use your name or email in your password.';
                break;
            }
        }
        return $errors;
    }

    private function isBlocked(string $candidate): bool
    {
        if ($this->blocklist === null) {
            $this->blocklist = [];
            foreach (file($this->blocklistFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                if ($line[0] !== '#') {
                    $this->blocklist[strtolower($line)] = true;
                }
            }
        }
        return isset($this->blocklist[$candidate]);
    }
}
