<?php
use Lunas\Clock;
use Lunas\View;

$title = 'Home';
$firstName = explode(' ', $user['full_name'])[0];
?>
<section class="hero">
    <div>
        <h1>Good day, <?= e($firstName) ?></h1>
        <p class="muted">
            <?php if ($previous['at']): ?>
                Last sign-in <?= e(date('M j, Y g:i A', strtotime($previous['at']))) ?> from <?= e($previous['ip']) ?>.
            <?php else: ?>
                Welcome to your patient portal.
            <?php endif; ?>
        </p>
    </div>
    <div class="score" data-score="<?= (int) $score ?>">
        <svg viewBox="0 0 36 36" aria-hidden="true"><path class="ring-bg" d="M18 2.5a15.5 15.5 0 1 1 0 31a15.5 15.5 0 1 1 0-31"/><path class="ring" d="M18 2.5a15.5 15.5 0 1 1 0 31a15.5 15.5 0 1 1 0-31"/></svg>
        <div><b><?= (int) $score ?>%</b><span>account safety</span></div>
    </div>
</section>

<?php if ($failedSince > 0): ?>
    <div class="note note-warn"><b><?= (int) $failedSince ?> failed or slowed-down sign-in attempt(s)</b> since your last visit. If that wasn't you, turn on two-factor authentication.</div>
<?php endif; ?>
<?php foreach ($newDeviceAlerts as $alert): ?>
    <div class="note note-info">New device signed in: <b><?= e(View::device($alert['user_agent'])) ?></b> from <?= e($alert['ip_address']) ?>, <?= e(Clock::ago($alert['created_at'])) ?>. Not you? <a href="devices.php">Review devices</a>.</div>
<?php endforeach; ?>

<div class="cols">
    <section class="panel">
        <h2>Upcoming appointments</h2>
        <?php if (!$appointments): ?>
            <p class="muted">No upcoming appointments.</p>
        <?php endif; ?>
        <?php foreach ($appointments as $a): ?>
            <div class="appt">
                <div class="appt-date"><b><?= e(date('d', strtotime($a['scheduled_at']))) ?></b><span><?= e(date('M', strtotime($a['scheduled_at']))) ?></span></div>
                <div>
                    <b><?= e($a['service']) ?></b>
                    <p class="muted"><?= e($a['doctor_name']) ?> · <?= e(date('D g:i A', strtotime($a['scheduled_at']))) ?> · <?= e($a['room']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="panel">
        <h2>Security checklist</h2>
        <ul class="checks">
            <?php foreach ($checks as $label => $ok): ?>
                <li class="<?= $ok ? 'yes' : 'no' ?>"><?= e($label) ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="muted small">Your password is stored as: <code><?= e($hashName) ?></code></p>
        <a class="btn btn-soft" href="two-factor.php"><?= (int) $user['totp_enabled'] ? 'Manage two-factor' : 'Turn on two-factor' ?></a>
    </section>
</div>
