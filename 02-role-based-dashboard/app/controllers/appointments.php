<?php

function appointment_by_id(int $id): ?array
{
    return row(
        'SELECT a.*, p.full_name AS patient_name, p.email AS patient_email, d.full_name AS doctor_name
           FROM appointments a JOIN users p ON p.id = a.patient_id JOIN users d ON d.id = a.doctor_id
          WHERE a.id = ?',
        [$id]
    );
}

/** 404 for "missing" and for "not yours" alike, so IDs can't be probed — but the attempt is still logged. */
function not_yours(array $user, string $what): void
{
    audit('access_denied', $what, (int) $user['id']);
    abort(404, 'Not found', 'That record doesn\'t exist or isn\'t available to you.', $user);
}

function appointments_index(array $user): void
{
    $uid = (int) $user['id'];
    $staffScope = can($user, 'appointment.view_all') ? 'all' : (can($user, 'appointment.view_assigned') ? 'assigned' : null);
    // A user with a staff role AND the patient role (a nurse who is also a patient) can switch views.
    $scope = (query('view') === 'mine' && can($user, 'appointment.view_own')) || $staffScope === null ? 'mine' : $staffScope;

    $date = query('date');
    if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $date = '';
    }
    if ($date === '' && $scope !== 'mine') {
        $date = date('Y-m-d');                     // staff see today's schedule by default
    }

    $sql = 'SELECT a.*, p.full_name AS patient_name, d.full_name AS doctor_name
              FROM appointments a JOIN users p ON p.id = a.patient_id JOIN users d ON d.id = a.doctor_id WHERE 1 = 1';
    $params = [];
    if ($scope === 'mine') {
        $sql .= ' AND a.patient_id = ?';
        $params[] = $uid;
    } elseif ($scope === 'assigned') {
        $sql .= ' AND a.doctor_id = ?';
        $params[] = $uid;
    }
    if ($date !== '') {
        $sql .= ' AND DATE(a.scheduled_at) = ?';
        $params[] = $date;
    }
    $list = rows($sql . ' ORDER BY a.scheduled_at' . ($scope === 'mine' ? ' DESC' : ''), $params);

    render('appointments', compact('list', 'scope', 'staffScope', 'date') + ['canBook' => can($user, 'appointment.book'), 'hasOwn' => can($user, 'appointment.view_own')], $user);
}

function appointments_show(array $user): void
{
    $appt = appointment_by_id((int) query('id'));
    if (!$appt || !can_view_appointment($user, $appt)) {
        not_yours($user, 'appointment #' . (int) query('id'));
    }
    $isPatient = (int) $appt['patient_id'] === (int) $user['id'];
    $vitals = can_see_vitals($user, $appt) ? row('SELECT * FROM vitals WHERE appointment_id = ?', [$appt['id']]) : null;
    $notes = can_see_notes($user, $appt) ? row('SELECT * FROM consultations WHERE appointment_id = ?', [$appt['id']]) : null;

    // Every time STAFF open someone's medical data, it is written down. The patient can see this list.
    if (!$isPatient && ($vitals || $notes)) {
        audit('record_viewed', 'appointment #' . $appt['id'], (int) $user['id'], (int) $appt['patient_id']);
    }

    $startsIn = strtotime($appt['scheduled_at']) - time();
    $actions = [
        'cancel'  => $isPatient && can($user, 'appointment.cancel_own') && $appt['status'] === 'booked' && $startsIn >= CANCEL_HOURS_BEFORE * 3600,
        'tooLate' => $isPatient && $appt['status'] === 'booked' && $startsIn < CANCEL_HOURS_BEFORE * 3600,
        'checkin' => can($user, 'appointment.checkin') && $appt['status'] === 'booked' && substr($appt['scheduled_at'], 0, 10) === date('Y-m-d'),
        'vitals'  => can($user, 'vitals.record') && $appt['status'] === 'checked_in',
        'consult' => can($user, 'consultation.write') && (int) $appt['doctor_id'] === (int) $user['id'] && $appt['status'] === 'checked_in',
        'history' => can($user, 'records.view_patient') && (int) $appt['doctor_id'] === (int) $user['id'],
    ];
    $clinicalHidden = !can_see_vitals($user, $appt) && !can_see_notes($user, $appt);

    render('appointment', compact('appt', 'vitals', 'notes', 'actions', 'clinicalHidden'), $user);
}

function appointments_book(array $user): void
{
    // Who is a doctor is DATA here (the list to choose from), not an access-control decision.
    $doctors = rows(
        "SELECT u.id, u.full_name FROM users u JOIN user_roles ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id
          WHERE r.name = 'doctor' AND u.is_active = 1 ORDER BY u.full_name"
    );
    $errors = [];
    $form = ['doctor_id' => '', 'date' => date('Y-m-d', strtotime('+1 day')), 'time' => CLINIC_HOURS[0], 'reason' => ''];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $form = ['doctor_id' => input('doctor_id', 10), 'date' => input('date', 10), 'time' => input('time', 5), 'reason' => input('reason', 200)];
        $day = DateTime::createFromFormat('!Y-m-d', $form['date']);
        if (!in_array((int) $form['doctor_id'], array_map('intval', array_column($doctors, 'id')), true)) $errors[] = 'Choose a doctor from the list.';
        if (!$day || $day->format('Y-m-d') !== $form['date'])                                          $errors[] = 'Choose a valid date.';
        elseif ($form['date'] <= date('Y-m-d') || $form['date'] > date('Y-m-d', strtotime('+60 days'))) $errors[] = 'Book from tomorrow up to 60 days ahead.';
        elseif ($day->format('N') === '7')                                                                $errors[] = 'The clinic is closed on Sundays.';
        if (!in_array($form['time'], CLINIC_HOURS, true))                                                 $errors[] = 'Choose one of the clinic time slots.';
        if (mb_strlen($form['reason']) < 5)                                                                $errors[] = 'Tell us briefly why you are coming (5+ characters).';

        if (!$errors) {
            $at = $form['date'] . ' ' . $form['time'] . ':00';
            if (val("SELECT 1 FROM appointments WHERE patient_id = ? AND scheduled_at = ? AND status <> 'cancelled'", [$user['id'], $at])) {
                $errors[] = 'You already have an appointment at that time.';
            } else {
                try {
                    q("INSERT INTO appointments (patient_id, doctor_id, scheduled_at, reason, status, created_at, updated_at) VALUES (?, ?, ?, ?, 'booked', ?, ?)",
                        [$user['id'], (int) $form['doctor_id'], $at, $form['reason'], now(), now()]);
                    $id = (int) db()->lastInsertId();
                    audit('appointment_booked', 'appointment #' . $id, (int) $user['id'], (int) $user['id']);
                    flash('ok', 'Appointment booked.');
                    redirect(url('appointments/show', ['id' => $id]));
                } catch (PDOException $ex) {
                    if ($ex->getCode() !== '23000') {
                        throw $ex;
                    }
                    $errors[] = 'That time slot was just taken. Please choose another.';   // unique (doctor_id, slot_key)
                }
            }
        }
    }
    render('book', compact('doctors', 'errors', 'form'), $user);
}

function appointments_cancel(array $user): void
{
    $appt = appointment_by_id((int) input('id', 10));
    if (!$appt || (int) $appt['patient_id'] !== (int) $user['id']) {
        not_yours($user, 'cancel appointment #' . (int) input('id', 10));
    }
    // The 24-hour rule is checked HERE on the server — hiding the button in the page is not enough.
    if ($appt['status'] !== 'booked' || strtotime($appt['scheduled_at']) - time() < CANCEL_HOURS_BEFORE * 3600) {
        flash('bad', 'This appointment can no longer be cancelled online (less than ' . CANCEL_HOURS_BEFORE . ' hours left). Please call the clinic.');
        redirect(url('appointments/show', ['id' => $appt['id']]));
    }
    q("UPDATE appointments SET status = 'cancelled', updated_at = ? WHERE id = ? AND patient_id = ? AND status = 'booked'", [now(), $appt['id'], $user['id']]);
    audit('appointment_cancelled', 'appointment #' . $appt['id'], (int) $user['id'], (int) $user['id']);
    flash('ok', 'Appointment cancelled.');
    redirect(url('appointments', ['view' => 'mine']));
}

function appointments_checkin(array $user): void
{
    $appt = appointment_by_id((int) input('id', 10));
    if (!$appt) {
        not_yours($user, 'check in appointment #' . (int) input('id', 10));
    }
    if ($appt['status'] !== 'booked' || substr($appt['scheduled_at'], 0, 10) !== date('Y-m-d')) {
        flash('bad', 'Only today\'s booked appointments can be checked in.');
    } else {
        q("UPDATE appointments SET status = 'checked_in', checked_in_at = ?, updated_at = ? WHERE id = ? AND status = 'booked'", [now(), now(), $appt['id']]);
        audit('patient_checked_in', 'appointment #' . $appt['id'], (int) $user['id'], (int) $appt['patient_id']);
        flash('ok', $appt['patient_name'] . ' is checked in.');
    }
    redirect(url('appointments/show', ['id' => $appt['id']]));
}
