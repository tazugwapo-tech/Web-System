<?php
require __DIR__ . '/app/boot.php';

$user = require_login();

page_top('Home', 'dashboard.php');
echo '<div class="head"><div><h1>Hello, ' . e($user['full_name']) . '</h1><p class="dim">' . e(date('l, F j, Y')) . '</p></div></div>';

if ($user['role'] === 'patient') {
    $next = many("SELECT a.scheduled_at, a.reason, d.full_name AS doctor FROM appointments a JOIN users d ON d.id = a.doctor_id
                  WHERE a.patient_id = ? AND a.status = 'booked' AND a.scheduled_at >= ? ORDER BY a.scheduled_at LIMIT 3", [$user['id'], now()]);
    $labs = (int) scalar('SELECT COUNT(*) FROM lab_results WHERE patient_id = ?', [$user['id']]);
    echo '<div class="tiles"><section class="card tile wide"><p class="label">Your next visits</p>';
    if (!$next) {
        echo '<p class="dim">No upcoming visits.</p>';
    }
    foreach ($next as $visit) {
        echo '<div class="line"><b>' . e(when($visit['scheduled_at'])) . '</b><span>' . e($visit['doctor']) . '</span><span class="dim push">' . e($visit['reason']) . '</span></div>';
    }
    echo '<a class="btn btn-main" href="book.php">Book a visit</a></section>';
    echo '<section class="card tile"><p class="label">Lab results</p><p class="big">' . $labs . '</p><a class="btn btn-soft" href="lab-results.php">Open lab results</a></section></div>';
} elseif ($user['role'] === 'doctor') {
    $today = many("SELECT a.id, a.scheduled_at, a.reason, a.status, p.full_name AS patient FROM appointments a JOIN users p ON p.id = a.patient_id
                   WHERE a.doctor_id = ? AND DATE(a.scheduled_at) = CURDATE() AND a.status <> 'cancelled' ORDER BY a.scheduled_at", [$user['id']]);
    echo '<section class="card"><p class="label">Your patients today</p>';
    if (!$today) {
        echo '<p class="dim">No visits booked with you today.</p>';
    }
    foreach ($today as $visit) {
        echo '<a class="line" href="doctor/consult.php?id=' . (int) $visit['id'] . '"><b>' . e(when($visit['scheduled_at'], 'g:i A')) . '</b><span>' . e($visit['patient']) . '</span><span class="dim">' . e($visit['reason']) . '</span><span class="push">' . status_tag($visit['status']) . '</span></a>';
    }
    echo '<a class="btn btn-soft" href="doctor/schedule.php">Full schedule</a></section>';
} else {
    $counts = [];
    foreach (many('SELECT role, COUNT(*) AS n FROM users WHERE is_active = 1 GROUP BY role') as $row) {
        $counts[$row['role']] = (int) $row['n'];
    }
    $today = (int) scalar("SELECT COUNT(*) FROM appointments WHERE DATE(scheduled_at) = CURDATE() AND status <> 'cancelled'");
    echo '<div class="tiles">';
    foreach (['patient' => 'Patients', 'doctor' => 'Doctors', 'admin' => 'Administrators'] as $role => $label) {
        echo '<section class="card tile"><p class="label">' . $label . '</p><p class="big">' . ($counts[$role] ?? 0) . '</p></section>';
    }
    echo '<section class="card tile"><p class="label">Visits today</p><p class="big">' . $today . '</p></section></div>';
    echo '<section class="card"><p>Administrators manage accounts and roles. Medical records are visible only to the patient and the doctor of each visit.</p>';
    echo '<a class="btn btn-main" href="admin/users.php">Manage accounts</a></section>';
}

page_end();
