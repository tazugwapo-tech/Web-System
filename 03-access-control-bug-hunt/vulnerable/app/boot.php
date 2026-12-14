<?php
// Every page starts with:  require __DIR__ . '/app/boot.php';   (or dirname(__DIR__) from a sub-folder)
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/db.php';
require __DIR__ . '/security.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/layout.php';

date_default_timezone_set('Asia/Manila');

// Never show stack traces to visitors: log the details, show a plain message.
set_exception_handler(function (Throwable $ex): void {
    error_log('[LunasCare ' . BUILD . '] ' . $ex);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo 'Something went wrong on our side. Please try again.';
});

send_security_headers();
start_session();
