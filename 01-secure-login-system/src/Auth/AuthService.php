<?php
declare(strict_types=1);

namespace Lunas\Auth;

use Lunas\App;
use Lunas\Clock;
use Lunas\Http\Request;
use Lunas\Security\PasswordHasher;
use Lunas\Security\Totp;

/**
 * Registration, sign-in (password + optional 2FA) and password changes.
 */
final class AuthService
{
    // Real Argon2id / bcrypt hashes of random strings. For an unknown email we still run password_verify()
    // against one of these, so "no such account" takes as long as "wrong password" (no user enumeration).
    private const DUMMY_ARGON2ID = '$argon2id$v=19$m=19456,t=2,p=1$dzlOOThMdWo0REIxamgwSw$hc4UNNPaXHOFxkL5brD0qnjzzh6MPkMY/+ZCB+ClW1o';
    private const DUMMY_BCRYPT = '$2y$12$K3bDdk49xsf1EgBbc8hMJOv6adLfi3ApkiCfQ0bBWztHYVfaWCJky';

    public function __construct(private App $app)
    {
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function findByEmail(string $email): ?array
    {
        return $this->app->db()->one('SELECT * FROM users WHERE email = ?', [$email]);
    }

    /** @return string[] errors (empty = account created) */
    public function register(string $name, string $email, string $password, string $confirm): array
    {
        $db = $this->app->db();
        $recent = (int) $db->value("SELECT COUNT(*) FROM security_events WHERE event = 'register' AND ip_address = ? AND created_at > ?", [Request::ip(), Clock::now(-3600)]);
        if ($recent >= 10) {
            return ['Too many accounts were created from your network. Please try again later.'];
        }

        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors[] = 'Please enter your full name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        $errors = array_merge($errors, $this->app->policy()->check($password, $email, $name));
        if ($password !== $confirm) {
            $errors[] = 'The two passwords don\'t match.';
        }
        if ($errors) {
            return $errors;
        }
        if ($this->findByEmail($email)) {
            return ['An account with this email already exists. Try signing in instead.'];
        }

        $id = $db->insert(
            'INSERT INTO users (full_name, email, password_hash, password_changed_at, created_at) VALUES (?, ?, ?, ?, ?)',
            [$name, $email, $this->app->hasher()->hash($password), Clock::now(), Clock::now()]
        );
        $this->app->log()->add('register', $id, $email);
        return [];
    }

    /**
     * Step 1 of sign-in.
     * @return array{status: string, seconds?: int}  status: ok | 2fa | invalid | wait | blocked
     */
    public function attempt(string $email, string $password): array
    {
        $throttle = $this->app->throttle();

        $ipWait = $throttle->secondsIpBlocked(Request::ip());
        if ($ipWait > 0) {
            $this->app->log()->add('login_ip_blocked', null, $email);
            return ['status' => 'blocked', 'seconds' => $ipWait];
        }
        $wait = $throttle->secondsUntilAllowed($email);
        if ($wait > 0) {
            // Refused WITHOUT checking the password: guesses during the wait are worthless.
            $this->app->log()->add('login_throttled', $this->findByEmail($email)['id'] ?? null, $email);
            return ['status' => 'wait', 'seconds' => $wait];
        }

        $user = $email === '' ? null : $this->findByEmail($email);
        $dummy = defined('PASSWORD_ARGON2ID') ? self::DUMMY_ARGON2ID : self::DUMMY_BCRYPT;
        $passwordOk = $this->app->hasher()->verify($password, $user['password_hash'] ?? $dummy);

        if (!$user || !$passwordOk || !(int) $user['is_active']) {
            $throttle->record($email, false);
            $this->app->log()->add('login_failed', $user ? (int) $user['id'] : null, $email);
            return ['status' => 'invalid', 'seconds' => $throttle->secondsUntilAllowed($email)];
        }

        $throttle->record($email, true);
        $this->upgradeHashIfNeeded($user, $password);

        if ((int) $user['totp_enabled'] === 1) {
            if ($this->app->trustedDevices()->isTrusted((int) $user['id'])) {
                $this->app->log()->add('2fa_trusted_device', (int) $user['id'], $email);
            } else {
                session_regenerate_id(true);
                $_SESSION['pending_2fa'] = ['user_id' => (int) $user['id'], 'started' => time(), 'attempts' => 0];
                $this->app->log()->add('password_ok_2fa_wait', (int) $user['id'], $email);
                return ['status' => '2fa'];
            }
        }
        $this->app->sessions()->login($user);
        return ['status' => 'ok'];
    }

    /**
     * Step 2 of sign-in: 6-digit code (or a recovery code).
     * @return string ok | invalid | restart
     */
    public function verifySecondFactor(string $code, bool $rememberDevice): string
    {
        $cfg = $this->app->config('two_factor');
        $pending = $_SESSION['pending_2fa'] ?? null;
        if (!is_array($pending) || time() - $pending['started'] > 60 * $cfg['pending_minutes']) {
            unset($_SESSION['pending_2fa']);
            return 'restart';
        }
        $user = $this->app->db()->one('SELECT * FROM users WHERE id = ? AND totp_enabled = 1', [$pending['user_id']]);
        if (!$user) {
            unset($_SESSION['pending_2fa']);
            return 'restart';
        }

        $code = preg_replace('/\s+/', '', $code);
        $ok = false;
        if (preg_match('/^\d{6}$/', $code)) {
            $secret = $this->app->crypto()->decrypt($user['totp_secret']);
            $step = $secret === null ? null : Totp::check($secret, $code, $user['totp_last_step'] === null ? null : (int) $user['totp_last_step']);
            if ($step !== null) {
                $this->app->db()->run('UPDATE users SET totp_last_step = ? WHERE id = ?', [$step, $user['id']]);
                $ok = true;
            }
        } elseif ($this->app->recoveryCodes()->consume((int) $user['id'], $code)) {
            $this->app->log()->add('2fa_recovery_used', (int) $user['id'], $user['email'], $this->app->recoveryCodes()->remaining((int) $user['id']) . ' left');
            $ok = true;
        }

        if (!$ok) {
            $_SESSION['pending_2fa']['attempts']++;
            $this->app->throttle()->record($user['email'], false);   // wrong codes also slow down the account
            $this->app->log()->add('2fa_failed', (int) $user['id'], $user['email']);
            if ($_SESSION['pending_2fa']['attempts'] >= $cfg['max_attempts']) {
                unset($_SESSION['pending_2fa']);
                return 'restart';
            }
            return 'invalid';
        }

        if ($rememberDevice) {
            $this->app->trustedDevices()->remember((int) $user['id']);
        }
        $this->app->sessions()->login($user);
        return 'ok';
    }

    /** @return string[] errors (empty = changed) */
    public function changePassword(array $user, string $current, string $new, string $confirm): array
    {
        if (!$this->app->hasher()->verify($current, $user['password_hash'])) {
            $this->app->log()->add('password_change_failed', (int) $user['id'], $user['email']);
            return ['Your current password is incorrect.'];
        }
        $errors = $this->app->policy()->check($new, $user['email'], $user['full_name']);
        if ($new !== $confirm) {
            $errors[] = 'The new passwords don\'t match.';
        }
        if (!$errors && $this->app->hasher()->verify($new, $user['password_hash'])) {
            $errors[] = 'Choose a password you haven\'t just used.';
        }
        if ($errors) {
            return $errors;
        }

        $this->app->db()->run('UPDATE users SET password_hash = ?, password_changed_at = ? WHERE id = ?', [$this->app->hasher()->hash($new), Clock::now(), $user['id']]);
        // A new password should lock out anyone holding the old one: other sessions and trusted devices go.
        $count = $this->app->sessions()->revokeOthers((int) $user['id'], (int) $user['session_id'], 'password_changed');
        $this->app->trustedDevices()->forgetAll((int) $user['id']);
        session_regenerate_id(true);
        $this->app->log()->add('password_changed', (int) $user['id'], $user['email'], "$count other session(s) signed out");
        return [];
    }

    private function upgradeHashIfNeeded(array $user, string $password): void
    {
        $hasher = $this->app->hasher();
        if ($hasher->needsRehash($user['password_hash'])) {
            $newHash = $hasher->hash($password);
            $this->app->db()->run('UPDATE users SET password_hash = ? WHERE id = ?', [$newHash, $user['id']]);
            $this->app->log()->add('password_rehashed', (int) $user['id'], $user['email'],
                PasswordHasher::describe($user['password_hash']) . ' → ' . PasswordHasher::describe($newHash));
        }
    }
}
