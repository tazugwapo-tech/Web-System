<?php
declare(strict_types=1);

namespace Lunas;

/**
 * Renders a template from templates/ inside a layout. Templates escape every value with e().
 */
final class View
{
    public function __construct(private string $dir, private App $app)
    {
    }

    public function render(string $template, array $data = [], string $layout = 'layout'): void
    {
        $app = $this->app;
        extract($data, EXTR_SKIP);
        ob_start();
        require $this->dir . '/' . $template . '.php';
        $content = ob_get_clean();
        require $this->dir . '/' . $layout . '.php';
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = [$type, $message];
    }

    public static function pullFlashes(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }

    /** "Chrome on Windows" from a user-agent string. */
    public static function device(?string $ua): string
    {
        $ua = (string) $ua;
        $browser = 'Browser';
        foreach (['Edg/' => 'Edge', 'OPR/' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Chrome/' => 'Chrome', 'Firefox/' => 'Firefox', 'Safari/' => 'Safari', 'python-requests' => 'Script', 'curl/' => 'curl'] as $needle => $name) {
            if (str_contains($ua, $needle)) {
                $browser = $name;
                break;
            }
        }
        foreach (['Windows' => 'Windows', 'Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Mac OS' => 'macOS', 'Linux' => 'Linux'] as $needle => $name) {
            if (str_contains($ua, $needle)) {
                return "$browser on $name";
            }
        }
        return $browser;
    }
}
