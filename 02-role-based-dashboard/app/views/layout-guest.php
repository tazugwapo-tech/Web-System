<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Sign in') ?> · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="guest">
<main class="guest-wrap">
    <?php foreach (take_flashes() as [$type, $message]): ?>
        <div class="msg msg-<?= e($type) ?>"><?= e($message) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<script src="assets/app.js"></script>
</body>
</html>
