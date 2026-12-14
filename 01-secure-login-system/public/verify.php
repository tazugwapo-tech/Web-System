<?php
require __DIR__ . '/../src/bootstrap.php';

use Lunas\Http\Request;
use Lunas\Security\Csrf;

// Only reachable right after a correct password (AuthService::attempt sets pending_2fa).
if (empty($_SESSION['pending_2fa'])) {
    Request::redirect('login.php');
}

$error = null;
if (Request::isPost()) {
    Csrf::verify();
    $result = $app->auth()->verifySecondFactor(Request::post('code', 20), Request::post('remember') === '1');
    if ($result === 'ok') {
        Request::redirect('dashboard.php');
    }
    if ($result === 'restart') {
        Request::redirect('login.php?notice=restart');
    }
    $error = 'That code didn\'t work. Use the newest code in your authenticator app, or a recovery code.';
}

$days = $app->config('two_factor')['trusted_device_days'];
$app->view()->render('verify', compact('error', 'days'), 'auth');
