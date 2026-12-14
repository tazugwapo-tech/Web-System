<?php
require __DIR__ . '/../src/bootstrap.php';

use Lunas\Http\Request;
use Lunas\Security\Csrf;
use Lunas\View;

$user = $app->sessions()->requireUser();
$errors = [];

if (Request::isPost()) {
    Csrf::verify();
    $errors = $app->auth()->changePassword($user, Request::secret('current_password'), Request::secret('new_password'), Request::secret('confirm_password'));
    if (!$errors) {
        View::flash('ok', 'Password changed. Every other device was signed out and trusted devices were removed.');
        Request::redirect('security.php');
    }
}

$minLength = $app->config('password')['min_length'];
$app->view()->render('change-password', compact('user', 'errors', 'minLength'));
