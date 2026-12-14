<?php $title = 'Appointment #' . $appt['id']; ?>
<section class="head">
    <div>
        <h1><?= e($appt['reason']) ?></h1>
        <p class="dim"><?= e(when($appt['scheduled_at'], 'l, M j, Y · g:i A')) ?> · <?= e($appt['doctor_name']) ?> · patient: <?= e($appt['patient_name']) ?></p>
    </div>
    <?= status_tag($appt['status']) ?>
</section>

<div class="split">
    <section class="card">
        <h2>Visit</h2>
        <dl class="facts">
            <dt>Patient</dt><dd><?= e($appt['patient_name']) ?></dd>
            <dt>Doctor</dt><dd><?= e($appt['doctor_name']) ?></dd>
            <dt>When</dt><dd><?= e(when($appt['scheduled_at'])) ?></dd>
            <dt>Status</dt><dd><?= status_tag($appt['status']) ?><?= $appt['checked_in_at'] ? ' <span class="dim small">since ' . e(when($appt['checked_in_at'], 'g:i A')) . '</span>' : '' ?></dd>
        </dl>
        <div class="actions">
            <?php if ($actions['cancel']): ?>
                <form method="post" action="<?= e(url('appointments/cancel')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $appt['id'] ?>"><button class="btn btn-line" type="submit">Cancel appointment</button></form>
            <?php elseif ($actions['tooLate']): ?>
                <p class="dim small">Online cancellation closes <?= CANCEL_HOURS_BEFORE ?> hours before the visit. Please call the clinic.</p>
            <?php endif; ?>
            <?php if ($actions['checkin']): ?>
                <form method="post" action="<?= e(url('appointments/checkin')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $appt['id'] ?>"><button class="btn btn-main" type="submit">Check patient in</button></form>
            <?php endif; ?>
            <?php if ($actions['history']): ?>
                <a class="btn btn-soft" href="<?= e(url('patients/history', ['id' => $appt['patient_id']])) ?>">Patient history</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <h2>Clinical details</h2>
        <?php if ($clinicalHidden): ?>
            <div class="msg msg-info">Hidden for your role. Administrators see schedules, not medical data (Data Privacy Act: health information is <i>sensitive personal information</i>).</div>
        <?php endif; ?>

        <?php if ($vitals): ?>
            <h3>Vital signs</h3>
            <div class="vitals">
                <span><b><?= (int) $vitals['bp_systolic'] ?>/<?= (int) $vitals['bp_diastolic'] ?></b> blood pressure</span>
                <span><b><?= e($vitals['temperature']) ?> °C</b> temperature</span>
                <span><b><?= (int) $vitals['pulse'] ?></b> pulse/min</span>
                <span><b><?= e($vitals['weight_kg']) ?> kg</b> weight</span>
            </div>
        <?php elseif (!$clinicalHidden && $appt['status'] !== 'completed'): ?>
            <p class="dim">No vital signs yet.</p>
        <?php endif; ?>

        <?php if ($actions['vitals']): ?>
            <form method="post" action="<?= e(url('vitals/save')) ?>" class="form vitals-form" novalidate>
                <?= csrf_field() ?><input type="hidden" name="appointment_id" value="<?= (int) $appt['id'] ?>">
                <label>Systolic <input name="bp_systolic" inputmode="numeric" value="<?= e($vitals['bp_systolic'] ?? '') ?>" required></label>
                <label>Diastolic <input name="bp_diastolic" inputmode="numeric" value="<?= e($vitals['bp_diastolic'] ?? '') ?>" required></label>
                <label>Pulse <input name="pulse" inputmode="numeric" value="<?= e($vitals['pulse'] ?? '') ?>" required></label>
                <label>Temp °C <input name="temperature" inputmode="decimal" value="<?= e($vitals['temperature'] ?? '') ?>" required></label>
                <label>Weight kg <input name="weight_kg" inputmode="decimal" value="<?= e($vitals['weight_kg'] ?? '') ?>" required></label>
                <button class="btn btn-main" type="submit"><?= $vitals ? 'Update vitals' : 'Save vitals' ?></button>
            </form>
        <?php endif; ?>

        <?php if ($notes): ?>
            <h3>Consultation</h3>
            <dl class="facts">
                <dt>Diagnosis</dt><dd><?= e($notes['diagnosis']) ?></dd>
                <dt>Prescription</dt><dd><?= nl2br(e($notes['prescription'] ?: '—')) ?></dd>
                <dt>Advice</dt><dd><?= nl2br(e($notes['advice'] ?: '—')) ?></dd>
            </dl>
        <?php endif; ?>

        <?php if ($actions['consult']): ?>
            <form method="post" action="<?= e(url('consultation/save')) ?>" class="form" novalidate>
                <?= csrf_field() ?><input type="hidden" name="appointment_id" value="<?= (int) $appt['id'] ?>">
                <label>Diagnosis <input name="diagnosis" maxlength="255" required></label>
                <label>Prescription <textarea name="prescription" rows="2" maxlength="500"></textarea></label>
                <label>Advice <textarea name="advice" rows="2" maxlength="500"></textarea></label>
                <button class="btn btn-main" type="submit">Save and complete visit</button>
            </form>
        <?php endif; ?>
    </section>
</div>
