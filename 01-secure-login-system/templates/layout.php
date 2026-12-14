<?php
/** Layout for signed-in pages. */
use Lunas\Security\Csrf;
use Lunas\View;

$here = basename($_SERVER['SCRIPT_NAME']);
$nav = ['dashboard.php' => 'Home', 'security.php' => 'Security', 'two-factor.php' => 'Two-factor', 'devices.php' => 'Devices', 'change-password.php' => 'Password'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Portal') ?> · <?= e($app->name()) ?></title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<header class="bar">
    <a class="bar-brand" href="dashboard.php">
        <span class="logo" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6z"/></svg></span>
        LunasCare
    </a>
    <nav class="bar-nav">
        <?php foreach ($nav as $file => $label): ?>
            <a href="<?= e($file) ?>"<?= $file === $here ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <form class="bar-user" method="post" action="logout.php">
        <?= Csrf::field() ?>
        <span class="who"><?= e($user['full_name']) ?></span>
        <button class="btn btn-quiet" type="submit">Sign out</button>
    </form>
</header>
<main class="page">
    <?php foreach (View::pullFlashes() as [$type, $message]): ?>
        <div class="note note-<?= e($type) ?>"><?= e($message) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<footer class="page-foot">Finals activity · Secure Login System (v2) · LunasCare is fictional</footer>
<script src="assets/app.js"></script>
</body>
</html>
