<?php
require dirname(__DIR__) . '/app/boot.php';

$user = require_role('doctor');

$upcoming = many("SELECT a.id, a.scheduled_at, a.reason, a.status, p.full_name AS patient
                  FROM appointments a JOIN users p ON p.id = a.patient_id
                  WHERE a.doctor_id = ? AND a.status <> 'cancelled' AND a.scheduled_at >= CURDATE()
                  ORDER BY a.scheduled_at", [$user['id']]);
$past = many("SELECT a.id, a.scheduled_at, a.reason, a.status, p.full_name AS patient
              FROM appointments a JOIN users p ON p.id = a.patient_id
              WHERE a.doctor_id = ? AND a.status <> 'cancelled' AND a.scheduled_at < CURDATE() AND a.scheduled_at >= CURDATE() - INTERVAL 60 DAY
              ORDER BY a.scheduled_at DESC", [$user['id']]);

page_top('My schedule', 'doctor/schedule.php');
echo '<div class="head"><div><h1>My schedule</h1><p class="dim">Visits booked with you. Open one to write the consultation notes.</p></div></div>';
foreach (['Today and upcoming' => $upcoming, 'Past 60 days' => $past] as $heading => $rows) {
    echo '<section class="card"><h2>' . e($heading) . '</h2><div class="scroll"><table class="grid"><thead><tr><th>When</th><th>Patient</th><th>Reason</th><th>Status</th><th></th></tr></thead><tbody>';
    if (!$rows) {
        echo '<tr><td colspan="5" class="dim">Nothing here.</td></tr>';
    }
    foreach ($rows as $a) {
        echo '<tr><td class="nowrap">' . e(when($a['scheduled_at'])) . '</td><td>' . e($a['patient']) . '</td><td>' . e($a['reason']) . '</td><td>' . status_tag($a['status']) . '</td>'
            . '<td><a class="btn btn-soft btn-sm" href="consult.php?id=' . (int) $a['id'] . '">Open</a></td></tr>';
    }
    echo '</tbody></table></div></section>';
}
page_end();
