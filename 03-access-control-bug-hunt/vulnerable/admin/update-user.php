<?php
// Saves the role / on-off changes made on admin/users.php.
require dirname(__DIR__) . '/app/boot.php';

$user = require_login();
// ⚠ BUG-06: "only the Accounts page links here", so the Referer header is treated as proof that an admin sent this.
// ⚠ BUG-06: the browser (or the attacker) writes that header, so it proves nothing.
if (!str_contains($_SERVER['HTTP_REFERER'] ?? '', '/admin/users.php')) {
    deny(403);
}
post_only();
csrf_check();

$target = one('SELECT id, full_name, role, is_active FROM users WHERE id = ?', [id_from($_POST, 'user_id')]);
if (!$target) {
    deny(404);
}
if ((int) $target['id'] === (int) $user['id']) {
    flash('bad', 'You cannot change your own account here.');
    redirect('users.php');
}

$action = post('action', 10);
if ($action === 'role') {
    $role = post('role', 20);
    if (!in_array($role, ROLES, true)) {
        flash('bad', 'Unknown role.');
    } else {
        run('UPDATE users SET role = ? WHERE id = ?', [$role, $target['id']]);
        flash('ok', $target['full_name'] . ' is now: ' . ucfirst($role) . '.');
    }
} elseif ($action === 'toggle') {
    run('UPDATE users SET is_active = 1 - is_active WHERE id = ?', [$target['id']]);
    flash('ok', $target['full_name'] . ($target['is_active'] ? ' is switched off.' : ' is switched on again.'));
}
redirect('users.php');
