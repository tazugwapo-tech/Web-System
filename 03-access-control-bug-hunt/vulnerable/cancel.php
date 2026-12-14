<?php
require __DIR__ . '/app/boot.php';

$user = require_role('patient');
post_only();
csrf_check();

$visit = one('SELECT id, scheduled_at, status FROM appointments WHERE id = ? AND patient_id = ?', [id_from($_POST), $user['id']]);
if (!$visit) {
    deny(404);
}
if ($visit['status'] !== 'booked' || strtotime($visit['scheduled_at']) <= time()) {
    flash('bad', 'Only upcoming visits can be cancelled.');
    redirect('appointments.php');
}
// ⚠ BUG-07: the 24-hour rule lives only in assets/app.js, which greys out the button. This file never checks the time left.

run("UPDATE appointments SET status = 'cancelled', updated_at = ? WHERE id = ?", [now(), $visit['id']]);
flash('ok', 'Your visit on ' . when($visit['scheduled_at']) . ' is cancelled.');
redirect('appointments.php');
