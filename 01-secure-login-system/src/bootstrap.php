<?php
/**
 * Every page in public/ starts with:  require __DIR__ . '/../src/bootstrap.php';
 * It loads the classes, applies the settings, sends security headers and starts the session.
 */
declare(strict_types=1);

// Tiny autoloader: Lunas\Security\Totp  →  src/Security/Totp.php  (no Composer needed)
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'Lunas\\', 6) === 0) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 6)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

$config = require __DIR__ . '/../config/app.php';
date_default_timezone_set($config['timezone']);

// Visitors never see stack traces: they leak file paths, SQL and settings.
ini_set('display_errors', $config['debug'] ? '1' : '0');
error_reporting(E_ALL);
set_exception_handler(static function (Throwable $ex) use ($config): void {
    error_log('[LunasCare] ' . $ex);
    http_response_code(500);
    if ($ex instanceof Lunas\SetupException) {
        echo '<!doctype html><meta charset="utf-8"><title>Setup needed</title><p>' . e($ex->getMessage()) . '</p>';
        return;
    }
    echo $config['debug'] ? '<pre>' . e((string) $ex) . '</pre>' : 'Something went wrong. Please try again later.';
});

/** Escape for HTML. Every value printed in a template goes through this. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$app = new Lunas\App($config);
$app->sendSecurityHeaders();
$app->sessions()->start();
