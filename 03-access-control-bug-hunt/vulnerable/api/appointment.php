<?php
// JSON for the "Details" panel on appointments.php:  api/appointment.php?id=12
require dirname(__DIR__) . '/app/boot.php';

$user = current_user();
if (!$user) {
    json_out(401, ['error' => 'Please sign in again.']);
}

$id = id_from($_GET);
// ⚠ BUG-01: the visit is looked up by its id alone. The page that calls this API only lists your own visits,
// ⚠ BUG-01: but the API never checks whose visit it is, and it returns more fields than the panel shows.
$visit = one('SELECT a.id, a.scheduled_at, a.status, a.reason, d.full_name AS doctor,
                     p.full_name AS patient, p.birthdate, p.phone, c.diagnosis, c.prescription, c.notes
              FROM appointments a
              JOIN users p ON p.id = a.patient_id
              JOIN users d ON d.id = a.doctor_id
              LEFT JOIN consultations c ON c.appointment_id = a.id
              WHERE a.id = ?', [$id]);

if (!$visit) {
    json_out(404, ['error' => 'Appointment not found.']);
}
$visit['when'] = when($visit['scheduled_at']);
$visit['status'] = ucfirst($visit['status']);
json_out(200, $visit);
