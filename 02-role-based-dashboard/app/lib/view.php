<?php
/**
 * Renders app/views/<name>.php inside the layout.
 */
function render(string $view, array $data = [], ?array $user = null): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../views/' . $view . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/' . ($user ? 'layout' : 'layout-guest') . '.php';
}

/** Error page with the right HTTP status. */
function abort(int $status, string $title, string $message, ?array $user = null): void
{
    http_response_code($status);
    render('error', compact('status', 'title', 'message'), $user ?? current_user_or_null());
    exit;
}

function when(?string $datetime, string $format = 'M j, Y g:i A'): string
{
    return $datetime ? date($format, strtotime($datetime)) : '—';
}

function ago(?string $datetime): string
{
    if (!$datetime) {
        return 'never';
    }
    $s = time() - strtotime($datetime);
    if ($s < 0)      return 'in ' . (-$s < 86400 ? ceil(-$s / 3600) . ' h' : ceil(-$s / 86400) . ' d');
    if ($s < 60)     return 'just now';
    if ($s < 3600)   return floor($s / 60) . ' min ago';
    if ($s < 86400)  return floor($s / 3600) . ' h ago';
    return floor($s / 86400) . ' d ago';
}

const STATUS_LABELS = [
    'booked'     => ['Booked', 'info'],
    'checked_in' => ['Checked in', 'warn'],
    'completed'  => ['Completed', 'ok'],
    'cancelled'  => ['Cancelled', 'muted'],
];

function status_tag(string $status): string
{
    [$label, $tone] = STATUS_LABELS[$status] ?? [$status, 'muted'];
    return '<span class="tag tag-' . e($tone) . '">' . e($label) . '</span>';
}
