<?php
require __DIR__ . '/../src/bootstrap.php';

Lunas\Http\Request::redirect($app->sessions()->user() ? 'dashboard.php' : 'login.php');
