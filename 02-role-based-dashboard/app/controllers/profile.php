<?php

function profile_edit(array $user): void
{
    $forced = (bool) $user['must_change_password'];
    $errors = [];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $action = input('action', 20);

        if ($action === 'name' && !$forced) {
            // Only the name is read from this form. Roles and email can't be changed here, whatever is posted.
            $name = input('full_name', 100);
            if (mb_strlen($name) < 2) {
                $errors[] = 'Enter your full name.';
            } else {
                q('UPDATE users SET full_name = ? WHERE id = ?', [$name, $user['id']]);
                flash('ok', 'Name saved.');
                redirect(url('profile'));
            }
        }

        if ($action === 'password') {
            $new = secret('new_password');
            if (!password_verify(secret('current_password'), $user['password_hash'])) {
                $errors[] = 'Your current password is incorrect.';
            } else {
                $errors = password_problems($new, $user);
                if ($new !== secret('confirm_password')) {
                    $errors[] = 'The new passwords don\'t match.';
                }
                if (!$errors && password_verify($new, $user['password_hash'])) {
                    $errors[] = 'Choose a different password.';
                }
            }
            if (!$errors) {
                q('UPDATE users SET password_hash = ?, must_change_password = 0, session_version = session_version + 1 WHERE id = ?', [hash_password($new), $user['id']]);
                $_SESSION['ver'] = (int) $user['session_version'] + 1;   // this device stays signed in; others are signed out
                session_regenerate_id(true);
                audit('password_changed', null, (int) $user['id']);
                flash('ok', 'Password changed. Other devices were signed out.');
                redirect(url('dashboard'));
            }
        }
    }

    render('profile', ['forced' => $forced, 'errors' => $errors, 'labels' => role_labels((int) $user['id']), 'perms' => permissions_of((int) $user['id'])], $user);
}
