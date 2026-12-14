<?php
declare(strict_types=1);

namespace Lunas\Security;

use Lunas\SetupException;

/**
 * Encryption at rest (AES-256-GCM) for 2FA secrets, and keyed hashes (HMAC-SHA256) for recovery codes.
 *
 * The key is NOT in the code or in Git: it is generated the first time it's needed and saved in
 * storage/app.key (blocked from the web by storage/.htaccess and ignored by storage/.gitignore).
 * A stolen database alone therefore doesn't reveal anyone's 2FA secret.
 */
final class Crypto
{
    private ?string $key = null;

    public function __construct(private string $keyFile)
    {
    }

    public function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag);
        return 'v1.' . base64_encode($iv . $tag . $cipher);
    }

    public function decrypt(?string $stored): ?string
    {
        if ($stored === null || !str_starts_with($stored, 'v1.')) {
            return null;
        }
        $raw = base64_decode(substr($stored, 3), true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $plain === false ? null : $plain;
    }

    public function mac(string $value): string
    {
        return hash_hmac('sha256', $value, $this->key());
    }

    private function key(): string
    {
        if ($this->key !== null) {
            return $this->key;
        }
        $fromEnv = getenv('LUNAS_APP_KEY');
        if (is_string($fromEnv) && strlen($fromEnv) >= 32) {
            return $this->key = hash('sha256', $fromEnv, true);
        }
        if (!is_file($this->keyFile)) {
            $new = base64_encode(random_bytes(32));
            if (@file_put_contents($this->keyFile, $new . "\n", LOCK_EX) === false) {
                throw new SetupException('Cannot create storage/app.key. Make the storage folder writable, or set the LUNAS_APP_KEY environment variable.');
            }
        }
        $decoded = base64_decode(trim((string) file_get_contents($this->keyFile)), true);
        if ($decoded === false || strlen($decoded) !== 32) {
            throw new SetupException('storage/app.key is damaged. Delete it to create a new one (users will need to set up 2FA again).');
        }
        return $this->key = $decoded;
    }
}
