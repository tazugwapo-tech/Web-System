<?php
/**
 * Sign-in, sessions and passwords.
 */

const DUMMY_HASH = '$argon2id$v=19$m=19456,t=2,p=1$UjJxSC9Kd1RleUlmSlQycA$UmLKu6ApYYQrC+LsPtPBgnghhlIdNz2X9wtYzOcOkMk';

function start_session(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name(SESSION_COOKIE);
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}

function hash_password(string $password): string
{
    return defined('PASSWORD_ARGON2ID')
        ? password_hash($password, PASSWORD_ARGON2ID, ARGON2_OPTIONS)
        : password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/** @return string|null error message, or null when signed in */
function attempt_login(string $email, string $password): ?string
{
    $since = now(-60 * LOCK_MINUTES);
    $lastOk = (string) val("SELECT MAX(created_at) FROM audit_log WHERE email = ? AND event = 'login'", [$email]);
    $failures = (int) val("SELECT COUNT(*) FROM audit_log WHERE email = ? AND event = 'login_failed' AND created_at > ?", [$email, max($since, $lastOk)]);
    if ($failures >= FAILED_LOGIN_MAX) {
        audit('login_locked', null, null, null, $email);
        return 'Too many failed attempts. This account is locked for ' . LOCK_MINUTES . ' minutes.';
    }

    $user = row('SELECT * FROM users WHERE email = ?', [$email]);
    $ok = password_verify($password, $user['password_hash'] ?? DUMMY_HASH);   // same time for unknown emails
    if (!$user || !$ok || !$user['is_active']) {
        audit('login_failed', null, $user ? (int) $user['id'] : null, null, $email);
        return 'Email or password is incorrect.';
    }
    if (defined('PASSWORD_ARGON2ID') && password_needs_rehash($user['password_hash'], PASSWORD_ARGON2ID, ARGON2_OPTIONS)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [hash_password($password), $user['id']]);
    }

    session_regenerate_id(true);                 // new session ID after login (no session fixation)
    unset($_SESSION['csrf']);
    $_SESSION['uid'] = (int) $user['id'];
    $_SESSION['ver'] = (int) $user['session_version'];
    $_SESSION['login_at'] = $_SESSION['seen_at'] = time();
    q('UPDATE users SET last_login_at = ? WHERE id = ?', [now(), $user['id']]);
    audit('login', implode(', ', role_labels((int) $user['id'])), (int) $user['id'], null, $email);
    return null;
}

/**
 * The signed-in user, re-read from the database on EVERY request (so role and permission
 * changes apply on the next click). Deactivated users and reset passwords end the session.
 */
function current_user_or_null(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (empty($_SESSION['uid'])) {
        return null;
    }
    if (time() - ($_SESSION['seen_at'] ?? 0) >= 60 * IDLE_MINUTES || time() - ($_SESSION['login_at'] ?? 0) >= 3600 * MAX_HOURS) {
        end_session('timeout');
    }
    $found = row('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]);
    if (!$found || !$found['is_active'] || (int) $found['session_version'] !== (int) ($_SESSION['ver'] ?? -1)) {
        end_session('revoked');
    }
    $_SESSION['seen_at'] = time();
    $found['roles'] = role_names((int) $found['id']);
    return $user = $found;
}

function require_login(): array
{
    $user = current_user_or_null();
    if (!$user) {
        redirect(url('login', ['notice' => 'signin']));
    }
    return $user;
}

function end_session(string $reason): void
{
    if (!empty($_SESSION['uid'])) {
        audit($reason === 'logout' ? 'logout' : 'session_ended', $reason, (int) $_SESSION['uid']);
    }
    $_SESSION = [];
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_destroy();
    redirect(url('login', ['notice' => $reason]));
}

/** NIST SP 800-63B-4 style: length + no personal info + no obvious patterns (no "must have a symbol"). */
function password_problems(string $password, array $user): array
{
    $problems = [];
    if (mb_strlen($password) < PASSWORD_MIN) {
        $problems[] = 'Use at least ' . PASSWORD_MIN . ' characters — a passphrase of a few words works well.';
    }
    $lower = mb_strtolower($password);
    if (preg_match('/^(.+?)\1+$/us', preg_replace('/\s+/u', '', $lower))) {       // "aaaa…", "abcabcabc…", "kamaykamaykamay"
        $problems[] = 'Avoid repeating the same piece over and over.';
    }
    foreach (['password', 'qwerty', '123456', 'lunascare', 'iloveyou', 'abcdef'] as $weak) {
        if (str_contains($lower, $weak)) {
            $problems[] = "Avoid common patterns like \"$weak\".";
            break;
        }
    }
    foreach (preg_split('/[\s.@_\-]+/', mb_strtolower($user['full_name'] . ' ' . strstr($user['email'], '@', true))) as $piece) {
        if (mb_strlen($piece) >= 3 && !in_array($piece, ['dr.', 'dra'], true) && str_contains($lower, $piece)) {
            $problems[] = 'Don\'t use your name or email in your password.';
            break;
        }
    }
    return $problems;
}

function temp_password(): string
{
    $words = ['mango', 'ulan', 'bituin', 'tulay', 'kape', 'bangka', 'ilog', 'saging', 'hangin', 'dagat', 'bundok', 'puno', 'araw', 'buwan'];
    $pick = [];
    for ($i = 0; $i < 4; $i++) {
        $pick[] = $words[random_int(0, count($words) - 1)];
    }
    return implode('-', $pick) . '-' . random_int(10, 99);
}
