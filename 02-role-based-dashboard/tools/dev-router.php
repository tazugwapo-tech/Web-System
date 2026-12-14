<?php
/**
 * Only for PHP's built-in server. Apache (XAMPP) reads app/.htaccess; "php -S" ignores it,
 * so this script applies the same rule: nothing inside app/ can be requested directly.
 *
 *   cd 02-role-based-dashboard
 *   php -S 127.0.0.1:8002 -t . tools/dev-router.php
 *   → http://127.0.0.1:8002/
 */
$path = str_replace('\\', '/', rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)));

if (preg_match('#/app(/|$)#i', $path)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 Forbidden\n";
    return true;
}
return false;   // anything else is served as usual
