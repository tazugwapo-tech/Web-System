<?php
// Output escaping, input reading, CSRF tokens, security headers, redirects and messages.

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function send_security_headers(): void
{
    // No inline scripts or styles anywhere: all JavaScript is in assets/app.js, all CSS in assets/app.css.
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; "
        . "object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
}

// ── Input: arrays (?id[]=1) become '' instead of warnings ──

function post(string $key, int $max = 500): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

function post_secret(string $key): string          // passwords: never trimmed
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function query(string $key, int $max = 100): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

function id_from(array $source, string $key = 'id'): int
{
    $value = $source[$key] ?? '';
    return is_string($value) && ctype_digit($value) && strlen($value) < 10 ? (int) $value : 0;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post_only(): void
{
    if (!is_post()) {
        http_response_code(405);
        header('Allow: POST');
        exit('Use the button on the page.');
    }
}

// ── CSRF: one random token per session, sent back by every form ──

function csrf_token(): string
{
    if (empty($_SESSION['_token'])) {
        $_SESSION['_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('This form has expired. Go back, reload the page and try again.');
    }
}

// ── Responses ──

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function json_out(int $status, array $data): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    exit;
}

function flash(string $type, string $text): void
{
    $_SESSION['flash'][] = [$type, $text];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Link to a page of this app from any folder: url('doctor/schedule.php') */
function url(string $path = ''): string
{
    static $prefix = null;
    if ($prefix === null) {
        $root = str_replace('\\', '/', (string) realpath(dirname(__DIR__)));
        $here = str_replace('\\', '/', (string) realpath(dirname($_SERVER['SCRIPT_FILENAME'])));
        $prefix = str_repeat('../', $here === $root ? 0 : substr_count(substr($here, strlen($root)), '/'));
    }
    return $prefix . $path;
}

function when(string $datetime, string $format = 'D, M j, Y · g:i A'): string
{
    return date($format, strtotime($datetime));
}
