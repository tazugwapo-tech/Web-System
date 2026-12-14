<?php
declare(strict_types=1);

namespace Lunas\Http;

/**
 * Safe access to request data. Arrays and other tricks (email[]=x) become '' instead of crashing.
 */
final class Request
{
    public static function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /** Trimmed text from the form, cut to $max characters. */
    public static function post(string $key, int $max = 500): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    /** Raw text (passwords: spaces at the start or end are part of the password). */
    public static function secret(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    public static function query(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    /**
     * Client IP. Only REMOTE_ADDR is trusted: X-Forwarded-For is typed by the client and
     * could be faked to dodge the per-IP limit.
     */
    public static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    public static function userAgent(): string
    {
        return mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 255);
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    public static function redirect(string $to): void
    {
        header('Location: ' . $to);
        exit;
    }
}
