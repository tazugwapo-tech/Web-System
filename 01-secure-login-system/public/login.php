<?php
require __DIR__ . '/../src/bootstrap.php';

use Lunas\Auth\AuthService;
use Lunas\Http\Request;
use Lunas\Security\Csrf;
use Lunas\Security\Throttle;

if ($app->sessions()->user()) {
    Request::redirect('dashboard.php');
}

// Notices come from a fixed list — the ?notice= value itself is never printed (no reflected XSS).
$notices = [
    'logout'         => ['info', 'You have signed out.'],
    'idle'           => ['warn', 'You were signed out after 20 minutes of inactivity.'],
    'expired'        => ['warn', 'Your session reached its 12-hour limit. Please sign in again.'],
    'revoked'        => ['warn', 'This session was signed out (for example from another device, or after a password change).'],
    'login_required' => ['info', 'Please sign in to continue.'],
    'restart'        => ['warn', 'The verification step expired or had too many wrong codes. Please sign in again.'],
    'registered'     => ['ok',   'Your account is ready. Sign in below.'],
];
$notice = $notices[Request::query('notice')] ?? null;
$error = null;
$email = '';

if (Request::isPost()) {
    Csrf::verify();
    $email = AuthService::normalizeEmail(Request::post('email', 255));
    $result = $app->auth()->attempt($email, Request::secret('password'));

    if ($result['status'] === 'ok') {
        Request::redirect('dashboard.php');
    }
    if ($result['status'] === '2fa') {
        Request::redirect('verify.php');
    }
    $error = match ($result['status']) {
        'wait'    => 'Too many attempts for this account. Try again in ' . Throttle::humanize($result['seconds']) . '.',
        'blocked' => 'Too many failed sign-ins from your network. Try again in ' . Throttle::humanize($result['seconds']) . '.',
        // Same text for "no such email" and "wrong password", so emails can't be checked one by one.
        default   => 'Email or password is incorrect.' . ($result['seconds'] > 0 ? ' Wait ' . Throttle::humanize($result['seconds']) . ' before trying again.' : ''),
    };
}

$app->view()->render('login', compact('notice', 'error', 'email'), 'auth');
