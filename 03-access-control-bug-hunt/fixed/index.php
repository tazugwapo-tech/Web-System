<?php
require __DIR__ . '/app/boot.php';

redirect(current_user() ? 'dashboard.php' : 'login.php');
