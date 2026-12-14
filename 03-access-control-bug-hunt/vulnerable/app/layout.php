<?php
// Page frame: build banner, header, menu for the signed-in role, messages, footer.

const MENUS = [
    'patient' => ['dashboard.php' => 'Home', 'appointments.php' => 'My appointments', 'book.php' => 'Book a visit', 'lab-results.php' => 'Lab results'],
    'doctor'  => ['dashboard.php' => 'Home', 'doctor/schedule.php' => 'My schedule'],
    'admin'   => ['dashboard.php' => 'Home', 'admin/users.php' => 'Accounts'],
];

function page_top(string $title, string $active = ''): void
{
    $user = current_user();
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' · ' . APP_NAME . '</title>';
    echo '<link rel="stylesheet" href="' . e(url('assets/app.css')) . '">';
    echo '<script src="' . e(url('assets/app.js')) . '" defer></script></head>';
    echo '<body class="' . ($user ? 'app' : 'guest') . '">';

    echo BUILD === 'fixed'
        ? '<div class="build build-fixed"><b>FIXED BUILD</b> · the same app with all 8 access-control bugs fixed</div>'
        : '<div class="build build-vulnerable"><b>VULNERABLE BUILD</b> · 8 planted access-control bugs · run it only on your own computer</div>';

    if ($user) {
        echo '<header class="top"><a class="brand" href="' . e(url('dashboard.php')) . '"><span class="logo">L</span>' . APP_NAME . '</a><nav class="menu">';
        foreach (MENUS[$user['role']] ?? [] as $path => $label) {
            echo '<a href="' . e(url($path)) . '"' . ($path === $active ? ' class="on"' : '') . '>' . e($label) . '</a>';
        }
        echo '</nav><div class="me"><span class="me-name">' . e($user['full_name']) . '</span>';
        echo '<span class="role role-' . e($user['role']) . '">' . e(ucfirst($user['role'])) . '</span>';
        echo '<form method="post" action="' . e(url('logout.php')) . '">' . csrf_field() . '<button class="btn btn-ghost btn-sm" type="submit">Sign out</button></form>';
        echo '</div></header>';
    }
    echo '<main class="wrap">';
    foreach (take_flashes() as [$type, $text]) {
        echo '<div class="msg msg-' . e($type) . '">' . e($text) . '</div>';
    }
}

function page_end(): void
{
    echo '</main><footer class="foot">' . APP_NAME . ' — a fictional clinic made for a school security activity. All patients and records are invented.</footer></body></html>';
}

function status_tag(string $status): string
{
    $map = ['booked' => ['Booked', 'info'], 'completed' => ['Completed', 'ok'], 'cancelled' => ['Cancelled', 'muted']];
    [$label, $tone] = $map[$status] ?? [ucfirst($status), 'muted'];
    return '<span class="tag tag-' . $tone . '">' . e($label) . '</span>';
}
