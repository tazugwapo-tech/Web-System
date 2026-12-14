<?php
require dirname(__DIR__) . '/app/boot.php';

$user = require_role('doctor');

$id = id_from(is_post() ? $_POST : $_GET);
// ✅ FIX BUG-04: the visit must be booked with the signed-in doctor. Another doctor's visit gets the same 404 as a missing one.
$visit = one('SELECT a.id, a.scheduled_at, a.reason, a.status, a.doctor_id, p.full_name AS patient, p.birthdate, d.full_name AS doctor
              FROM appointments a
              JOIN users p ON p.id = a.patient_id
              JOIN users d ON d.id = a.doctor_id
              WHERE a.id = ? AND a.doctor_id = ?', [$id, $user['id']]);
if (!$visit || $visit['status'] === 'cancelled') {
    deny(404);
}
$note = one('SELECT diagnosis, prescription, notes, updated_at FROM consultations WHERE appointment_id = ?', [$visit['id']]);
$canWrite = strtotime($visit['scheduled_at']) < strtotime('tomorrow');   // notes are written on the day of the visit or later

if (is_post()) {
    csrf_check();
    $diagnosis = post('diagnosis', 255);
    $prescription = post('prescription', 500);
    $advice = post('notes', 1000);
    if (!$canWrite) {
        flash('bad', 'Notes can be written on the day of the visit.');
    } elseif ($diagnosis === '') {
        flash('bad', 'Write the diagnosis first.');
    } else {
        if ($note) {
            run('UPDATE consultations SET diagnosis = ?, prescription = ?, notes = ?, written_by = ?, updated_at = ? WHERE appointment_id = ?',
                [$diagnosis, $prescription ?: null, $advice ?: null, $user['id'], now(), $visit['id']]);
        } else {
            run('INSERT INTO consultations (appointment_id, diagnosis, prescription, notes, written_by, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$visit['id'], $diagnosis, $prescription ?: null, $advice ?: null, $user['id'], now()]);
        }
        run("UPDATE appointments SET status = 'completed', updated_at = ? WHERE id = ? AND status = 'booked'", [now(), $visit['id']]);
        flash('ok', 'Consultation notes saved.');
    }
    redirect('consult.php?id=' . $visit['id']);
}

$age = $visit['birthdate'] ? (new DateTime($visit['birthdate']))->diff(new DateTime('today'))->y : null;
page_top('Consultation', 'doctor/schedule.php');
?>
<div class="head">
    <div><h1><?= e($visit['patient']) ?></h1><p class="dim"><?= $age !== null ? $age . ' years old · ' : '' ?><?= e(when($visit['scheduled_at'])) ?> · <?= e($visit['doctor']) ?></p></div>
    <a class="btn btn-line" href="schedule.php">Back to schedule</a>
</div>
<div class="split">
    <section class="card">
        <h2>Visit</h2>
        <dl class="facts"><dt>Reason</dt><dd><?= e($visit['reason']) ?></dd><dt>Status</dt><dd><?= status_tag($visit['status']) ?></dd>
            <?php if ($note): ?><dt>Last saved</dt><dd><?= e(when($note['updated_at'])) ?></dd><?php endif; ?></dl>
    </section>
    <section class="card">
        <h2>Consultation notes</h2>
        <?php if (!$canWrite): ?><p class="msg msg-info">You can write notes on the day of the visit.</p><?php endif; ?>
        <form class="form" method="post" action="consult.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $visit['id'] ?>">
            <label>Diagnosis <input name="diagnosis" value="<?= e($note['diagnosis'] ?? '') ?>" maxlength="255"<?= $canWrite ? '' : ' disabled' ?>></label>
            <label>Prescription <textarea name="prescription" rows="2" maxlength="500"<?= $canWrite ? '' : ' disabled' ?>><?= e($note['prescription'] ?? '') ?></textarea></label>
            <label>Advice for the patient <textarea name="notes" rows="3" maxlength="1000"<?= $canWrite ? '' : ' disabled' ?>><?= e($note['notes'] ?? '') ?></textarea></label>
            <?php if ($canWrite): ?><button class="btn btn-main" type="submit">Save notes</button><?php endif; ?>
        </form>
    </section>
</div>
<?php page_end();
