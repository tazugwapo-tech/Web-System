<?php $title = 'My records'; ?>
<section class="head">
    <div>
        <h1>My medical records</h1>
        <p class="dim">Your completed visits, and every time clinic staff opened your record.</p>
    </div>
</section>

<div class="split wide-left">
    <section class="card">
        <h2>Visits</h2>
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
                    <?php if ($v['advice']): ?><dt>Advice</dt><dd><?= nl2br(e($v['advice'])) ?></dd><?php endif; ?>
                </dl>
            </article>
        <?php endforeach; ?>
    </section>
    <section class="card">
        <h2>Who opened my record</h2>
        <p class="dim small">From the audit log. You have the right to know who accessed your health information.</p>
        <?php if (!$viewers): ?><p class="dim">No one yet.</p><?php endif; ?>
        <?php foreach ($viewers as $v): ?>
            <div class="line"><b><?= e($v['full_name']) ?></b> <span class="dim small"><?= e($v['details']) ?></span> <span class="dim small push"><?= e(when($v['created_at'], 'M j, g:i A')) ?></span></div>
        <?php endforeach; ?>
    </section>
</div>
