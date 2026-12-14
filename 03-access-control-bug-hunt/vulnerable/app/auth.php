<?php
// Sessions, sign-in and the access checks every page uses.

const DUMMY_HASH = '$argon2id$v=19$m=19456,t=2,p=1$ZzJyaWRLRGgzSmc4cXVkWA$JPftaEGiWh4y58FnW6Ws9PlNj6UAB9mp8I8yrB/R5HE';

function start_session(): void
{
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();

    if (isset($_SESSION['seen']) && time() - $_SESSION['seen'] > IDLE_MINUTES * 60) {
        $_SESSION = [];                      // idle too long: start over as a visitor
        session_regenerate_id(true);
    }
    $_SESSION['seen'] = time();
}

function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_ARGON2ID, ARGON2_OPTIONS);
}

/** Checks email + password. Returns the user row, or an error message. */
function check_login(string $email, string $password)
{
    $user = one('SELECT id, full_name, email, role, password_hash, is_active FROM users WHERE email = ?', [$email]);
    $ok = password_verify($password, $user['password_hash'] ?? DUMMY_HASH);   // same work whether the email exists or not
    if (!$user || !$ok) {
        return 'Wrong email or password.';
    }
    if (!$user['is_active']) {
        return 'This account is switched off. Please contact the clinic.';
    }
    return $user;
}

function sign_in(array $user): void
{
    session_regenerate_id(true);             // new session id at login (stops session fixation)
    unset($_SESSION['_token']);
    // ⚠ BUG-08: the user's role is copied into the session once, at sign-in, and trusted from then on.
    $_SESSION['user'] = ['id' => (int) $user['id'], 'full_name' => $user['full_name'], 'email' => $user['email'], 'role' => $user['role']];
}

function current_user(): ?array
{
    static $debugChecked = false;
    if (empty($_SESSION['user'])) {
        return null;
    }
    // ⚠ BUG-05: a developer shortcut was left in: ?view_as=<user id> on any page switches the session to that account.
    $viewAs = query('view_as', 9);
    if (!$debugChecked && $viewAs !== '' && ctype_digit($viewAs)) {
        $debugChecked = true;
        $other = one('SELECT id, full_name, email, role FROM users WHERE id = ?', [(int) $viewAs]);
        if ($other) {
            sign_in($other);
        }
    }
    // ⚠ BUG-08: the role comes from the session, so a role change or deactivation by the admin is never noticed.
    return $_SESSION['user'];
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Please sign in first.');
        redirect(url('login.php'));
    }
    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        deny(403);
    }
    return $user;
}

/** 403 = you may not use this page. 404 = this record doesn't exist (or isn't yours: we don't say which). */
function deny(int $status): void
{
    http_response_code($status);
    page_top($status === 404 ? 'Not found' : 'Access denied');
    echo '<section class="card oops"><p class="oops-code">' . $status . '</p>';
    echo $status === 404
        ? '<h1>Not found</h1><p class="dim">This page or record doesn\'t exist.</p>'
        : '<h1>Access denied</h1><p class="dim">Your account doesn\'t have access to this page.</p>';
    echo '<a class="btn btn-main" href="' . e(url('dashboard.php')) . '">Back to the dashboard</a></section>';
    page_end();
    exit;
}
