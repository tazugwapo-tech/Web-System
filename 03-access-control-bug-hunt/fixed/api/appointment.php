<?php
// JSON for the "Details" panel on appointments.php:  api/appointment.php?id=12
require dirname(__DIR__) . '/app/boot.php';

$user = current_user();
if (!$user) {
    json_out(401, ['error' => 'Please sign in again.']);
}

$id = id_from($_GET);
// ✅ FIX BUG-01: whose visit it is is part of the query: a patient gets only their own visits, a doctor only the ones
// ✅ FIX BUG-01: booked with them, an admin none (admins manage accounts, not medical records). Anything else is a 404.
$ownerColumn = ['patient' => 'a.patient_id', 'doctor' => 'a.doctor_id'][$user['role']] ?? null;   // fixed list, never user input
if ($ownerColumn === null) {
    json_out(404, ['error' => 'Appointment not found.']);
}
// ✅ FIX BUG-01: only the fields the Details panel shows. No birth date or phone number.
$visit = one("SELECT a.id, a.scheduled_at, a.status, a.reason, d.full_name AS doctor, c.diagnosis, c.prescription, c.notes
              FROM appointments a
              JOIN users d ON d.id = a.doctor_id
              LEFT JOIN consultations c ON c.appointment_id = a.id
              WHERE a.id = ? AND $ownerColumn = ?", [$id, $user['id']]);

if (!$visit) {
    json_out(404, ['error' => 'Appointment not found.']);
}
$visit['when'] = when($visit['scheduled_at']);
$visit['status'] = ucfirst($visit['status']);
json_out(200, $visit);
