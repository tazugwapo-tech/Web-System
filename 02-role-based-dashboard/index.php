<?php
/**
 * FRONT CONTROLLER — every page of the app goes through this one file:
 *     index.php?r=appointments/show&id=5
 *
 * Access control happens HERE, once, before any page code runs:
 *   1. the route must exist in app/routes.php          → otherwise 404 (deny by default)
 *   2. the HTTP method must be allowed for that route   → otherwise 405
 *   3. every POST must carry a valid CSRF token          → otherwise 400
 *   4. the user must be signed in and hold one of the route's permissions → otherwise 403 (logged)
 * Object-level rules (is this YOUR appointment? are you the assigned doctor?) are checked inside the
 * handlers, because they depend on the record.
 */
require __DIR__ . '/app/boot.php';

$routes = require __DIR__ . '/app/routes.php';
$name = query('r') ?: 'dashboard';

if (!isset($routes[$name])) {
    abort(404, 'Page not found', 'There is no page called "' . $name . '".');
}
[$methods, $handler, $needs] = $routes[$name];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, explode('|', $methods), true)) {
    header('Allow: ' . str_replace('|', ', ', $methods));
    abort(405, 'Method not allowed', "This page doesn't accept $method requests.");
}
if ($method === 'POST') {
    csrf_verify();
}

if ($needs === 'public') {
    $handler(null);
    exit;
}

$user = require_login();
if ($user['must_change_password'] && $name !== 'profile' && $name !== 'logout') {
    redirect(url('profile', ['force' => 1]));
}
if ($needs !== 'signed_in') {
    require_any($user, (array) $needs, $name);
}
$handler($user);
