<?php

function auth_login(?array $user): void
{
    if (current_user_or_null()) {
        redirect(url('dashboard'));
    }
    $notices = [
        'signin'  => ['info', 'Please sign in to continue.'],
        'logout'  => ['info', 'You have signed out.'],
        'timeout' => ['warn', 'Your session timed out. Please sign in again.'],
        'revoked' => ['warn', 'Your session ended because your account was changed by an administrator.'],
    ];
    $notice = $notices[query('notice')] ?? null;   // fixed messages only; the raw value is never printed
    $error = null;
    $email = '';

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $email = mb_strtolower(input('email', 255));
        $error = attempt_login($email, secret('password'));
        if ($error === null) {
            redirect(url('dashboard'));
        }
    }
    render('login', compact('notice', 'error', 'email'));
}

function auth_logout(array $user): void
{
    end_session('logout');
}
