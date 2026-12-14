<?php
require __DIR__ . '/../src/bootstrap.php';

$user = $app->sessions()->requireUser();
$events = $app->log()->recentFor((int) $user['id'], 25);

$app->view()->render('security', compact('user', 'events'));
