<?php
require __DIR__ . '/app/boot.php';

post_only();                 // a GET link could sign people out from another site
csrf_check();

$_SESSION = [];
session_regenerate_id(true);
flash('ok', 'You are signed out.');
redirect('login.php');
