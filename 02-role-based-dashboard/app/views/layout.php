<?php
// Menu items appear only if the user holds the permission — convenience only; the router enforces access.
$menu = [
    ['dashboard',         'Dashboard',     ['dashboard.view']],
    ['appointments',      'Appointments',  ['appointment.view_own', 'appointment.view_assigned', 'appointment.view_all']],
    ['appointments/book', 'Book a visit',  ['appointment.book']],
    ['records',           'My records',    ['records.view_own']],
    ['admin/users',       'Users',         ['users.manage']],
    ['admin/roles',       'Roles',         ['roles.manage']],
    ['admin/audit',       'Audit log',     ['audit.view']],
];
$here = query('r') ?: 'dashboard';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Dashboard') ?> · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<header class="top">
    <a class="brand" href="<?= e(url('dashboard')) ?>"><span class="cross" aria-hidden="true"></span>LunasCare <small>Clinic</small></a>
    <nav class="menu">
        <?php foreach ($menu as [$route, $label, $needs]): if (!can_any($user, $needs)) continue; ?>
            <?php $on = $here === $route || ($route === 'appointments' && $here === 'appointments/show'); ?>
            <a href="<?= e(url($route)) ?>"<?= $on ? ' class="on"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="me">
        <a href="<?= e(url('profile')) ?>" class="me-name"><?= e($user['full_name']) ?></a>
        <span class="roles"><?php foreach ($user['roles'] as $roleName): ?><span class="role role-<?= e($roleName) ?>"><?= e(ucfirst($roleName)) ?></span><?php endforeach; ?></span>
        <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button class="btn btn-line btn-sm" type="submit">Sign out</button></form>
    </div>
</header>
<main class="wrap">
    <?php foreach (take_flashes() as [$type, $message]): ?>
        <div class="msg msg-<?= e($type) ?>"><?= e($message) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<footer class="foot">Finals activity · Role-Based Dashboard (v2) · LunasCare is a fictional clinic</footer>
<script src="assets/app.js"></script>
</body>
</html>
