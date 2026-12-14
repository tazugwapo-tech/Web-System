<?php
declare(strict_types=1);

namespace Lunas\Auth;

use Lunas\App;
use Lunas\Clock;
use Lunas\Http\Request;
use Lunas\Security\Csrf;

/**
 * Sessions that the server can see and revoke.
 *
 * Besides the normal PHP session, every login creates a row in `user_sessions` (one per device).
 * The browser's session holds a random token; the database stores only its SHA-256.
 * On EVERY request the row must still exist and not be revoked — so "Sign out this device",
 * "Sign out everywhere" and password changes take effect immediately, even on a stolen session.
 */
final class SessionGuard
{
    private ?array $user = null;
    private bool $checked = false;

    public function __construct(private App $app, private array $cfg)
    {
    }

    public function start(): void
    {
        ini_set('session.use_strict_mode', '1');    // refuse session IDs the server never issued
        ini_set('session.use_only_cookies', '1');   // never accept an ID from the URL
        ini_set('session.use_trans_sid', '0');
        session_name($this->cfg['cookie']);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => Request::isHttps(),
            'httponly' => true,                     // JavaScript can't read it
            'samesite' => 'Lax',                    // not sent on cross-site POSTs
        ]);
        session_start();
    }

    public function login(array $user): void
    {
        session_regenerate_id(true);                // new ID after login = no session fixation
        Csrf::rotate();
        unset($_SESSION['pending_2fa']);

        $db = $this->app->db();
        $knownDevice = $db->value('SELECT 1 FROM user_sessions WHERE user_id = ? AND user_agent = ? LIMIT 1', [$user['id'], Request::userAgent()]);
        $token = bin2hex(random_bytes(32));
        $db->run(
            'INSERT INTO user_sessions (user_id, token_hash, ip_address, user_agent, created_at, last_seen_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$user['id'], hash('sha256', $token), Request::ip(), Request::userAgent(), Clock::now(), Clock::now()]
        );
        $now = time();
        $_SESSION['auth'] = ['user_id' => (int) $user['id'], 'token' => $token, 'login_at' => $now, 'last_activity' => $now, 'rotated_at' => $now];
        $_SESSION['previous_login'] = ['at' => $user['last_login_at'], 'ip' => $user['last_login_ip']];

        $db->run('UPDATE users SET last_login_at = ?, last_login_ip = ? WHERE id = ?', [Clock::now(), Request::ip(), $user['id']]);
        $this->app->log()->add($knownDevice ? 'login_success' : 'login_new_device', (int) $user['id'], $user['email']);
    }

    /** The signed-in user (re-checked against the database), or null. */
    public function user(): ?array
    {
        if ($this->checked) {
            return $this->user;
        }
        $this->checked = true;
        $auth = $_SESSION['auth'] ?? null;
        if (!is_array($auth)) {
            return null;
        }

        $now = time();
        if ($now - $auth['last_activity'] >= 60 * $this->cfg['idle_minutes']) {
            $this->end('idle');
        }
        if ($now - $auth['login_at'] >= 3600 * $this->cfg['absolute_hours']) {
            $this->end('expired');
        }

        $row = $this->app->db()->one(
            'SELECT u.*, s.id AS session_id, s.revoked_at, s.last_seen_at AS session_seen
               FROM user_sessions s JOIN users u ON u.id = s.user_id
              WHERE s.token_hash = ?',
            [hash('sha256', (string) $auth['token'])]
        );
        if (!$row || $row['revoked_at'] !== null || !(int) $row['is_active'] || (int) $row['id'] !== (int) $auth['user_id']) {
            $this->end('revoked');
        }

        if ($now - $auth['rotated_at'] >= 60 * $this->cfg['rotate_minutes']) {
            session_regenerate_id(true);
            $_SESSION['auth']['rotated_at'] = $now;
        }
        $_SESSION['auth']['last_activity'] = $now;
        if ($now - strtotime((string) $row['session_seen']) >= 60) {
            $this->app->db()->run('UPDATE user_sessions SET last_seen_at = ?, ip_address = ? WHERE id = ?', [Clock::now(), Request::ip(), $row['session_id']]);
        }
        return $this->user = $row;
    }

    public function requireUser(): array
    {
        $user = $this->user();
        if ($user === null) {
            Request::redirect('login.php?notice=login_required');
        }
        return $user;
    }

    /** Ends THIS session (logout, timeout, revoked) and goes back to the login page. */
    public function end(string $reason): void
    {
        $auth = $_SESSION['auth'] ?? null;
        if (is_array($auth)) {
            $this->app->db()->run(
                'UPDATE user_sessions SET revoked_at = COALESCE(revoked_at, ?), revoke_reason = COALESCE(revoke_reason, ?) WHERE token_hash = ?',
                [Clock::now(), $reason, hash('sha256', (string) $auth['token'])]
            );
            $this->app->log()->add($reason === 'logout' ? 'logout' : 'session_' . $reason, (int) $auth['user_id']);
        }
        $this->destroy();
        Request::redirect('login.php?notice=' . urlencode($reason));
    }

    public function destroy(): void
    {
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => $p['samesite']]);
        session_destroy();
    }

    public function activeFor(int $userId): array
    {
        return $this->app->db()->all(
            'SELECT id, ip_address, user_agent, created_at, last_seen_at FROM user_sessions WHERE user_id = ? AND revoked_at IS NULL ORDER BY last_seen_at DESC',
            [$userId]
        );
    }

    /** Revoke one session — only if it belongs to this user (the user_id is part of the WHERE). */
    public function revoke(int $sessionId, int $userId, string $reason): bool
    {
        return $this->app->db()->run(
            'UPDATE user_sessions SET revoked_at = ?, revoke_reason = ? WHERE id = ? AND user_id = ? AND revoked_at IS NULL',
            [Clock::now(), $reason, $sessionId, $userId]
        )->rowCount() === 1;
    }

    /** Revoke every session of this user except the current one. Returns how many were revoked. */
    public function revokeOthers(int $userId, int $currentSessionId, string $reason): int
    {
        return $this->app->db()->run(
            'UPDATE user_sessions SET revoked_at = ?, revoke_reason = ? WHERE user_id = ? AND id <> ? AND revoked_at IS NULL',
            [Clock::now(), $reason, $userId, $currentSessionId]
        )->rowCount();
    }
}
