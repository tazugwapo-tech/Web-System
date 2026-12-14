<?php
declare(strict_types=1);

namespace Lunas;

use Lunas\Auth\AuthService;
use Lunas\Auth\SessionGuard;
use Lunas\Security\Crypto;
use Lunas\Security\PasswordHasher;
use Lunas\Security\PasswordPolicy;
use Lunas\Security\RecoveryCodes;
use Lunas\Security\Throttle;
use Lunas\Security\TrustedDevices;

/**
 * Creates each service once and hands it out (a very small "service container").
 */
final class App
{
    private array $services = [];

    public function __construct(private array $config)
    {
    }

    public function config(string $section): array
    {
        return $this->config[$section];
    }

    public function name(): string
    {
        return $this->config['name'];
    }

    public function db(): Database
    {
        return $this->services['db'] ??= new Database($this->config['db']);
    }

    public function log(): SecurityLog
    {
        return $this->services['log'] ??= new SecurityLog($this->db());
    }

    public function hasher(): PasswordHasher
    {
        return $this->services['hasher'] ??= new PasswordHasher($this->config['password']);
    }

    public function policy(): PasswordPolicy
    {
        return $this->services['policy'] ??= new PasswordPolicy($this->config['password'], dirname(__DIR__) . '/resources/common-passwords.txt');
    }

    public function throttle(): Throttle
    {
        return $this->services['throttle'] ??= new Throttle($this->db(), $this->config['throttle']);
    }

    public function crypto(): Crypto
    {
        return $this->services['crypto'] ??= new Crypto(dirname(__DIR__) . '/storage/app.key');
    }

    public function trustedDevices(): TrustedDevices
    {
        return $this->services['trusted'] ??= new TrustedDevices($this->db(), $this->config['two_factor']['trusted_device_days']);
    }

    public function recoveryCodes(): RecoveryCodes
    {
        return $this->services['recovery'] ??= new RecoveryCodes($this->db(), $this->crypto());
    }

    public function sessions(): SessionGuard
    {
        return $this->services['sessions'] ??= new SessionGuard($this, $this->config['session']);
    }

    public function auth(): AuthService
    {
        return $this->services['auth'] ??= new AuthService($this);
    }

    public function view(): View
    {
        return $this->services['view'] ??= new View(dirname(__DIR__) . '/templates', $this);
    }

    public function sendSecurityHeaders(): void
    {
        // Scripts, styles and images may only come from this site: injected <script> tags won't run.
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; "
            . "object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('Cache-Control: no-store');
        if (Http\Request::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
        header_remove('X-Powered-By');
    }
}
