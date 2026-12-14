<?php

function vitals_save(array $user): void
{
    $appt = appointment_by_id((int) input('appointment_id', 10));
    if (!$appt) {
        not_yours($user, 'vitals for appointment #' . (int) input('appointment_id', 10));
    }
    $back = url('appointments/show', ['id' => $appt['id']]);
    if ($appt['status'] !== 'checked_in') {
        flash('bad', 'Vital signs can only be recorded after check-in.');
        redirect($back);
    }

    // Each value must be a number inside a sensible range (server-side validation).
    $limits = ['bp_systolic' => [60, 250], 'bp_diastolic' => [30, 150], 'pulse' => [30, 220], 'temperature' => [34, 43], 'weight_kg' => [1, 300]];
    $values = [];
    foreach ($limits as $field => [$min, $max]) {
        $raw = input($field, 6);
        if (!is_numeric($raw) || $raw < $min || $raw > $max) {
            flash('bad', "Check the value for " . str_replace('_', ' ', $field) . " ({$min}–{$max}).");
            redirect($back);
        }
        $values[$field] = $raw + 0;
    }

    $params = [$values['bp_systolic'], $values['bp_diastolic'], $values['pulse'], $values['temperature'], $values['weight_kg'], $user['id'], now(), $appt['id']];
    if (val('SELECT 1 FROM vitals WHERE appointment_id = ?', [$appt['id']])) {
        q('UPDATE vitals SET bp_systolic = ?, bp_diastolic = ?, pulse = ?, temperature = ?, weight_kg = ?, recorded_by = ?, recorded_at = ? WHERE appointment_id = ?', $params);
    } else {
        q('INSERT INTO vitals (bp_systolic, bp_diastolic, pulse, temperature, weight_kg, recorded_by, recorded_at, appointment_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', $params);
    }
    audit('vitals_recorded', 'appointment #' . $appt['id'], (int) $user['id'], (int) $appt['patient_id']);
    flash('ok', 'Vital signs saved.');
    redirect($back);
}

function consultation_save(array $user): void
{
    $appt = appointment_by_id((int) input('appointment_id', 10));
    // Object-level rule: the permission (consultation.write) is not enough — it must be YOUR patient today.
    if (!$appt || (int) $appt['doctor_id'] !== (int) $user['id']) {
        deny($user, 'consultation for appointment #' . (int) input('appointment_id', 10) . ' (not assigned to this doctor)');
    }
    $back = url('appointments/show', ['id' => $appt['id']]);
    if ($appt['status'] !== 'checked_in') {
        flash('bad', 'Notes can be written while the patient is checked in.');
        redirect($back);
    }
    $diagnosis = input('diagnosis', 255);
    $prescription = input('prescription', 500);
    $advice = input('advice', 500);
    if (mb_strlen($diagnosis) < 3) {
        flash('bad', 'Enter a diagnosis.');
        redirect($back);
    }
    q('INSERT INTO consultations (appointment_id, doctor_id, diagnosis, prescription, advice, created_at) VALUES (?, ?, ?, ?, ?, ?)',
        [$appt['id'], $user['id'], $diagnosis, $prescription, $advice, now()]);
    q("UPDATE appointments SET status = 'completed', updated_at = ? WHERE id = ?", [now(), $appt['id']]);
    audit('consultation_saved', 'appointment #' . $appt['id'], (int) $user['id'], (int) $appt['patient_id']);
    flash('ok', 'Consultation saved. The visit is complete.');
    redirect($back);
}

function visits_of(int $patientId): array
{
    return rows(
        "SELECT a.id, a.scheduled_at, a.reason, d.full_name AS doctor_name,
                c.diagnosis, c.prescription, c.advice,
                v.bp_systolic, v.bp_diastolic, v.pulse, v.temperature, v.weight_kg
           FROM appointments a
           JOIN users d ON d.id = a.doctor_id
      LEFT JOIN consultations c ON c.appointment_id = a.id
      LEFT JOIN vitals v ON v.appointment_id = a.id
          WHERE a.patient_id = ? AND a.status = 'completed'
       ORDER BY a.scheduled_at DESC",
        [$patientId]
    );
}

/** A patient's own records. The patient ID comes from the session — never from the URL. */
function records_own(array $user): void
{
    $visits = visits_of((int) $user['id']);
    $viewers = rows(
        "SELECT l.created_at, l.details, u.full_name FROM audit_log l JOIN users u ON u.id = l.user_id
          WHERE l.event = 'record_viewed' AND l.patient_id = ? ORDER BY l.id DESC LIMIT 25",
        [$user['id']]
    );
    render('records', compact('visits', 'viewers'), $user);
}

/** A doctor may read the full history only of patients who have an appointment with them. */
function patients_history(array $user): void
{
    $patientId = (int) query('id');
    $patient = row('SELECT id, full_name, email FROM users WHERE id = ?', [$patientId]);
    if (!$patient || !treats_patient($user, $patientId)) {
        deny($user, 'history of patient #' . $patientId . ' (not this doctor\'s patient)');
    }
    $visits = visits_of($patientId);
    audit('record_viewed', 'full history', (int) $user['id'], $patientId);
    render('history', compact('patient', 'visits'), $user);
}
