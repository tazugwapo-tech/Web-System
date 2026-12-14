<?php
/**
 * LunasCare Patient Portal — settings.
 * XAMPP's default MySQL account is "root" with an EMPTY password. Change 'pass' if yours has one.
 */
return [
    'name'     => 'LunasCare Patient Portal',
    'debug'    => false,               // true shows error details. Never true on a live server.
    'timezone' => 'Asia/Manila',

    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'lunas_portal_db',
        'user' => 'root',
        'pass' => '',
    ],

    'session' => [
        'cookie'         => 'LUNAS_PORTAL',
        'idle_minutes'   => 20,        // signed out after 20 minutes without activity
        'absolute_hours' => 12,        // signed out 12 hours after login, no matter what
        'rotate_minutes' => 10,        // new session ID every 10 minutes
    ],

    // NIST SP 800-63B-4: at least 15 characters when the password can be the only factor,
    // no composition rules, and screening against a blocklist of common passwords.
    'password' => [
        'min_length' => 15,
        'max_length' => 128,
        // OWASP Password Storage Cheat Sheet baseline for Argon2id: 19 MiB memory, 2 iterations, 1 thread.
        'argon2'      => ['memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1],
        'bcrypt_cost' => 12,           // only used if this PHP was built without Argon2
    ],

    // Exponential backoff: after f failed attempts the next try must wait min(2^(f-2), 900) seconds (f >= 3).
    'throttle' => [
        'free_attempts'  => 2,
        'max_wait'       => 900,       // 15 minutes
        // f counts failures from the last 24 hours (and only since the last successful sign-in).
        // Keep this at least 3 hours (12 failures x 15 min): with a shorter window old failures drop out,
        // f falls, the wait shrinks, and a bot gets ~230 guesses a day instead of ~97.
        'window_minutes' => 1440,
        'ip_limit'       => 30,        // failed attempts per IP address…
        'ip_minutes'     => 15,        // …per 15 minutes
    ],

    'two_factor' => [
        'issuer'              => 'LunasCare',
        'pending_minutes'     => 5,    // time allowed to type the code after the password
        'max_attempts'        => 5,    // wrong codes before starting over
        'trusted_device_days' => 30,   // "Don't ask again on this device"
    ],
];
