<?php
require __DIR__ . '/../src/bootstrap.php';

use Lunas\Http\Request;
use Lunas\Security\Csrf;

// POST + CSRF token only: a link or image on another site can't sign you out.
if (Request::isPost()) {
    Csrf::verify();
    if ($app->sessions()->user()) {
        $app->sessions()->end('logout');
    }
}
Request::redirect('login.php');
