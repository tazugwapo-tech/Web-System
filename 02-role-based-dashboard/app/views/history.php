<?php $title = 'Patient history'; ?>
<section class="head">
    <div>
        <h1><?= e($patient['full_name']) ?></h1>
        <p class="dim">Full history — available because this patient has an appointment with you. This visit to the record was logged.</p>
    </div>
</section>
<section class="card">
    <?php if (!$visits): ?><p class="dim">No completed visits yet.</p><?php endif; ?>
    <?php foreach ($visits as $v): ?>
        <article class="visit">
            <div class="visit-head"><b><?= e(when($v['scheduled_at'], 'M j, Y')) ?></b> · <?= e($v['doctor_name']) ?> <span class="dim small">— <?= e($v['reason']) ?></span></div>
            <?php if ($v['bp_systolic']): ?>
                <p class="small dim">BP <?= (int) $v['bp_systolic'] ?>/<?= (int) $v['bp_diastolic'] ?> · <?= e($v['temperature']) ?> °C · pulse <?= (int) $v['pulse'] ?> · <?= e($v['weight_kg']) ?> kg</p>
            <?php endif; ?>
            <dl class="facts">
                <dt>Diagnosis</dt><dd><?= e($v['diagnosis'] ?? '—') ?></dd>
                <dt>Prescription</dt><dd><?= nl2br(e($v['prescription'] ?: '—')) ?></dd>
            </dl>
        </article>
    <?php endforeach; ?>
</section>
