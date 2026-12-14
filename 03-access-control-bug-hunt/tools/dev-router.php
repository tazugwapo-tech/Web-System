<?php
/**
 * Only for PHP's built-in server. Apache (XAMPP) reads the .htaccess files; "php -S" ignores them,
 * so this script applies the same rule: nothing inside an app/ or storage/ folder can be downloaded directly.
 *
 *   cd 03-access-control-bug-hunt
 *   php -S 127.0.0.1:8003 -t . tools/dev-router.php
 *   → http://127.0.0.1:8003/vulnerable/   and   http://127.0.0.1:8003/fixed/
 */
$path = str_replace('\\', '/', rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)));

if (preg_match('#/(app|storage)(/|$)#i', $path)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 Forbidden\n";
    return true;
}
return false;   // anything else is served as usual (PHP files run, other files are sent as they are)
