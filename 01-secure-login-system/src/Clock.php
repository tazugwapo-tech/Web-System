<?php
declare(strict_types=1);

namespace Lunas;

/** PHP is the single source of time (Asia/Manila), so PHP and MySQL never disagree. */
final class Clock
{
    public static function now(int $offsetSeconds = 0): string
    {
        return date('Y-m-d H:i:s', time() + $offsetSeconds);
    }

    public static function ago(?string $datetime): string
    {
        if ($datetime === null) {
            return 'never';
        }
        $seconds = time() - strtotime($datetime);
        return match (true) {
            $seconds < 60     => 'just now',
            $seconds < 3600   => intdiv($seconds, 60) . ' min ago',
            $seconds < 86400  => intdiv($seconds, 3600) . ' h ago',
            $seconds < 604800 => intdiv($seconds, 86400) . ' d ago',
            default           => date('M j, Y', strtotime($datetime)),
        };
    }
}
