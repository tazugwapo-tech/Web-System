<?php
require __DIR__ . '/app/boot.php';

$user = require_role('patient');

$rows = many('SELECT a.id, a.scheduled_at, a.reason, a.status, d.full_name AS doctor
              FROM appointments a JOIN users d ON d.id = a.doctor_id
              WHERE a.patient_id = ? ORDER BY a.scheduled_at DESC', [$user['id']]);

page_top('My appointments', 'appointments.php');
?>
<div class="head">
    <div><h1>My appointments</h1><p class="dim">Online cancellation closes <?= CANCEL_HOURS ?> hours before the visit.</p></div>
    <a class="btn btn-main" href="book.php">Book a visit</a>
</div>
<section class="card">
    <p id="details-error" class="msg msg-bad" hidden></p>
    <div class="scroll"><table class="grid">
        <thead><tr><th>When</th><th>Doctor</th><th>Reason</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="5" class="dim">No appointments yet.</td></tr><?php endif; ?>
        <?php foreach ($rows as $a): ?>
            <tr>
                <td class="nowrap"><?= e(when($a['scheduled_at'])) ?></td>
                <td><?= e($a['doctor']) ?></td>
                <td><?= e($a['reason']) ?></td>
                <td><?= status_tag($a['status']) ?></td>
                <td class="actions">
                    <button class="btn btn-soft btn-sm" type="button" data-appointment="<?= (int) $a['id'] ?>">Details</button>
                    <?php // ✅ FIX BUG-07: the server decides whether the visit can still be cancelled, and only then prints the button. ?>
                    <?php if ($a['status'] === 'booked' && strtotime($a['scheduled_at']) - time() >= CANCEL_HOURS * 3600): ?>
                        <form method="post" action="cancel.php" data-starts="<?= e(date('c', strtotime($a['scheduled_at']))) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button class="btn btn-line btn-sm" type="submit">Cancel</button>
                            <span class="late dim small" hidden>Less than <?= CANCEL_HOURS ?> h away: please call the clinic.</span>
                        </form>
                    <?php elseif ($a['status'] === 'booked' && strtotime($a['scheduled_at']) > time()): ?>
                        <span class="dim small">Less than <?= CANCEL_HOURS ?> h away: please call the clinic.</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<dialog id="details" class="dialog">
    <div class="dialog-head"><h2>Appointment details</h2><button class="btn btn-line btn-sm" type="button" data-close>Close</button></div>
    <dl class="facts">
        <dt>When</dt><dd data-field="when"></dd>
        <dt>Doctor</dt><dd data-field="doctor"></dd>
        <dt>Reason</dt><dd data-field="reason"></dd>
        <dt>Status</dt><dd data-field="status"></dd>
        <dt>Diagnosis</dt><dd data-field="diagnosis"></dd>
        <dt>Prescription</dt><dd data-field="prescription"></dd>
        <dt>Doctor's advice</dt><dd data-field="notes"></dd>
    </dl>
</dialog>
<?php page_end();
