<?php
require __DIR__ . '/../src/bootstrap.php';

use Lunas\Auth\AuthService;
use Lunas\Http\Request;
use Lunas\Security\Csrf;

if ($app->sessions()->user()) {
    Request::redirect('dashboard.php');
}

$errors = [];
$name = $email = '';

if (Request::isPost()) {
    Csrf::verify();
    $name = Request::post('full_name', 100);
    $email = AuthService::normalizeEmail(Request::post('email', 255));
    $errors = $app->auth()->register($name, $email, Request::secret('password'), Request::secret('password_confirm'));
    if (!$errors) {
        Request::redirect('login.php?notice=registered');
    }
}

$minLength = $app->config('password')['min_length'];
$app->view()->render('register', compact('errors', 'name', 'email', 'minLength'), 'auth');
