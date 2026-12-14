<?php
declare(strict_types=1);

namespace Lunas\Security;

/**
 * Argon2id (memory-hard, OWASP's first choice) with the OWASP baseline settings.
 * Older hashes (for example bcrypt) still verify, and are upgraded to Argon2id at the next login.
 */
final class PasswordHasher
{
    private string|int $algorithm;
    private array $options;

    public function __construct(array $config)
    {
        if (defined('PASSWORD_ARGON2ID')) {
            $this->algorithm = PASSWORD_ARGON2ID;
            $this->options = $config['argon2'];
        } else {
            $this->algorithm = PASSWORD_BCRYPT;   // fallback for PHP builds without Argon2
            $this->options = ['cost' => $config['bcrypt_cost']];
        }
    }

    public function hash(string $password): string
    {
        return password_hash($password, $this->algorithm, $this->options);
    }

    public function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, $this->algorithm, $this->options);
    }

    /** Human-readable name of the algorithm inside a stored hash. */
    public static function describe(string $hash): string
    {
        $info = password_get_info($hash);
        return match ($info['algoName']) {
            'argon2id' => 'Argon2id (' . round(($info['options']['memory_cost'] ?? 0) / 1024) . ' MiB, ' . ($info['options']['time_cost'] ?? '?') . ' passes)',
            'bcrypt'   => 'bcrypt (cost ' . ($info['options']['cost'] ?? '?') . ')',
            default    => $info['algoName'],
        };
    }
}
