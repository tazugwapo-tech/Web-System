<?php
/** Layout for sign-in pages. $content is the inner template, already rendered. */
use Lunas\View;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Sign in') ?> · <?= e($app->name()) ?></title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="auth">
<main class="auth-shell">
    <header class="auth-header">
        <span class="logo" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6z"/></svg></span>
        <div>
            <strong>LunasCare</strong>
            <span>Patient Portal</span>
        </div>
    </header>
    <section class="auth-card">
        <?php foreach (View::pullFlashes() as [$type, $message]): ?>
            <div class="note note-<?= e($type) ?>"><?= e($message) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </section>
    <p class="auth-foot">Protected with Argon2id · two-factor codes · revocable sessions<br>
        <span>LunasCare is a fictional clinic made for a class activity.</span></p>
</main>
<script src="assets/app.js"></script>
</body>
</html>
