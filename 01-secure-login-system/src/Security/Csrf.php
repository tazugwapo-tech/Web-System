<?php
declare(strict_types=1);

namespace Lunas\Security;

use Lunas\Http\Request;

/**
 * CSRF protection, two layers:
 *  1. Synchronizer token: a random secret in the session, printed in every form, checked on every POST.
 *  2. Origin check: if the browser says the request came from another website, it is refused
 *     even before the token is checked.
 */
final class Csrf
{
    public static function token(): string
    {
        return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function rotate(): void
    {
        unset($_SESSION['_csrf']);
    }

    public static function verify(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if (is_string($origin) && $origin !== '' && $origin !== 'null') {
            $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
            $ourHost = strtolower((string) parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
            if ($originHost !== $ourHost) {
                self::reject();
            }
        }
        $sent = $_POST['_csrf'] ?? '';
        if (!is_string($sent) || !hash_equals(self::token(), $sent)) {
            self::reject();
        }
    }

    private static function reject(): void
    {
        http_response_code(400);
        exit('This form expired or came from another website. Go back, refresh, and try again.');
    }
}
