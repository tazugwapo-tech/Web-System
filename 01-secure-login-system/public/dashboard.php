<?php
require __DIR__ . '/../src/bootstrap.php';

use Lunas\Clock;
use Lunas\Security\PasswordHasher;

$user = $app->sessions()->requireUser();
$uid = (int) $user['id'];

$appointments = $app->db()->all(
    'SELECT * FROM appointments WHERE patient_id = ? AND scheduled_at >= ? ORDER BY scheduled_at LIMIT 3',
    [$uid, Clock::now(-3600)]
);
$previous = $_SESSION['previous_login'] ?? ['at' => null, 'ip' => null];
$failedSince = (int) $app->db()->value(
    "SELECT COUNT(*) FROM security_events WHERE user_id = ? AND event IN ('login_failed', '2fa_failed', 'login_throttled') AND created_at > ?",
    [$uid, $previous['at'] ?? '1970-01-01 00:00:00']
);
$newDeviceAlerts = $app->db()->all(
    "SELECT ip_address, user_agent, created_at FROM security_events WHERE user_id = ? AND event = 'login_new_device' AND created_at > ? ORDER BY id DESC LIMIT 3",
    [$uid, Clock::now(-7 * 86400)]
);

$checks = [
    'Long password (15+ characters)'   => true,                                  // enforced at sign-up
    'Hashed with Argon2id'             => str_starts_with($user['password_hash'], '$argon2id$'),
    'Two-factor authentication'        => (int) $user['totp_enabled'] === 1,
    'Recovery codes saved'             => $app->recoveryCodes()->remaining($uid) > 0,
    'Only one active session'          => count($app->sessions()->activeFor($uid)) === 1,
];
$score = (int) round(100 * count(array_filter($checks)) / count($checks));
$hashName = PasswordHasher::describe($user['password_hash']);

$app->view()->render('dashboard', compact('user', 'appointments', 'previous', 'failedSince', 'newDeviceAlerts', 'checks', 'score', 'hashName'));
