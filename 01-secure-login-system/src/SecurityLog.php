<?php
declare(strict_types=1);

namespace Lunas;

use Lunas\Http\Request;

/**
 * Security events: logins, failures, throttling, 2FA, password changes, device and session changes.
 * Patients see their own events on the Security page.
 */
final class SecurityLog
{
    private const LABELS = [
        'register'              => ['Account created', 'ok'],
        'login_success'         => ['Signed in', 'ok'],
        'login_new_device'      => ['Signed in from a new device', 'warn'],
        'login_failed'          => ['Wrong password', 'bad'],
        'login_throttled'       => ['Sign-in slowed down (too many attempts)', 'bad'],
        'login_ip_blocked'      => ['Sign-in blocked for this network', 'bad'],
        'password_ok_2fa_wait'  => ['Password correct, waiting for 2FA code', 'info'],
        '2fa_failed'            => ['Wrong 2FA code', 'bad'],
        '2fa_trusted_device'    => ['2FA skipped on a trusted device', 'info'],
        '2fa_recovery_used'     => ['Signed in with a recovery code', 'warn'],
        '2fa_enabled'           => ['Two-factor turned on', 'ok'],
        '2fa_disabled'          => ['Two-factor turned off', 'warn'],
        '2fa_codes_regenerated' => ['New recovery codes made', 'info'],
        'password_changed'      => ['Password changed', 'ok'],
        'password_rehashed'     => ['Password hash upgraded to Argon2id', 'info'],
        'password_change_failed'=> ['Wrong current password while changing it', 'bad'],
        'session_revoked'       => ['A session was signed out', 'warn'],
        'sessions_revoked_all'  => ['Signed out of all other devices', 'warn'],
        'device_forgotten'      => ['A trusted device was removed', 'warn'],
        'logout'                => ['Signed out', 'info'],
        'session_idle'          => ['Signed out after inactivity', 'info'],
        'session_expired'       => ['Session reached its time limit', 'info'],
    ];

    public function __construct(private Database $db)
    {
    }

    public function add(string $event, ?int $userId = null, ?string $email = null, ?string $details = null): void
    {
        $this->db->run(
            'INSERT INTO security_events (user_id, email, event, details, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$userId, $email, $event, $details, Request::ip(), Request::userAgent(), Clock::now()]
        );
    }

    public function recentFor(int $userId, int $limit = 15): array
    {
        return $this->db->all(
            'SELECT event, details, ip_address, user_agent, created_at FROM security_events WHERE user_id = ? ORDER BY id DESC LIMIT ' . max(1, $limit),
            [$userId]
        );
    }

    /** [label, tone] */
    public static function label(string $event): array
    {
        return self::LABELS[$event] ?? [$event, 'info'];
    }
}
