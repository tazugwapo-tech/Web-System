<?php

/** One dashboard for everyone: each widget appears only if the user holds the matching PERMISSION. */
function dashboard_index(array $user): void
{
    $uid = (int) $user['id'];
    $today = date('Y-m-d');
    $w = [];

    if (can($user, 'appointment.view_own')) {
        $w['next'] = row(
            "SELECT a.*, d.full_name AS doctor_name FROM appointments a JOIN users d ON d.id = a.doctor_id
              WHERE a.patient_id = ? AND a.status IN ('booked', 'checked_in') AND a.scheduled_at >= ? ORDER BY a.scheduled_at LIMIT 1",
            [$uid, $today . ' 00:00:00']
        );
    }
    if (can($user, 'records.view_own')) {
        $w['visits'] = (int) val("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'completed'", [$uid]);
        $w['viewers'] = rows(
            "SELECT l.created_at, u.full_name FROM audit_log l JOIN users u ON u.id = l.user_id
              WHERE l.event = 'record_viewed' AND l.patient_id = ? ORDER BY l.id DESC LIMIT 3",
            [$uid]
        );
    }
    if (can($user, 'appointment.view_assigned')) {
        $w['my_day'] = rows(
            "SELECT a.*, p.full_name AS patient_name FROM appointments a JOIN users p ON p.id = a.patient_id
              WHERE a.doctor_id = ? AND DATE(a.scheduled_at) = ? AND a.status <> 'cancelled' ORDER BY a.scheduled_at",
            [$uid, $today]
        );
    }
    if (can($user, 'appointment.view_all')) {
        $w['queue'] = rows("SELECT status, COUNT(*) AS n FROM appointments WHERE DATE(scheduled_at) = ? GROUP BY status", [$today]);
    }
    if (can($user, 'users.manage')) {
        $w['people'] = rows(
            'SELECT r.label, COUNT(ur.user_id) AS n FROM roles r LEFT JOIN user_roles ur ON ur.role_id = r.id GROUP BY r.id, r.label ORDER BY r.id'
        );
    }
    if (can($user, 'audit.view')) {
        $w['denied'] = (int) val("SELECT COUNT(*) FROM audit_log WHERE event = 'access_denied' AND created_at >= ?", [$today . ' 00:00:00']);
        $w['recent'] = rows('SELECT l.event, l.details, l.created_at, u.full_name FROM audit_log l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 6');
    }

    render('dashboard', ['w' => $w, 'perms' => permissions_of($uid), 'user' => $user], $user);
}
