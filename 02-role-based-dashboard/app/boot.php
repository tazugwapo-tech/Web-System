<?php
/**
 * Loaded by index.php before anything else.
 */
require __DIR__ . '/config.php';
require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/http.php';
require __DIR__ . '/lib/view.php';
require __DIR__ . '/lib/audit.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/rbac.php';
foreach (glob(__DIR__ . '/controllers/*.php') as $controller) {
    require $controller;
}

ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);
set_exception_handler(function (Throwable $ex): void {
    error_log('[LunasCare Clinic] ' . $ex);
    http_response_code(500);
    echo APP_DEBUG ? '<pre>' . e((string) $ex) . '</pre>' : 'Something went wrong. Please try again later.';
});

send_security_headers();
start_session();
