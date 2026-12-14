<?php
$title = 'Dashboard';
$first = explode(' ', $user['full_name'])[0];
$greeting = $first === 'Dr.' ? $user['full_name'] : $first;
?>
<section class="head">
    <div>
        <h1>Hello, <?= e($greeting) ?></h1>
        <p class="dim">Your roles: <?= e(implode(' + ', array_map('ucfirst', $user['roles']))) ?>. Only the widgets your permissions allow are shown.</p>
    </div>
</section>

<div class="tiles">
    <?php if (array_key_exists('next', $w)): ?>
        <article class="card tile">
            <span class="label">Your next visit</span>
            <?php if ($w['next']): ?>
                <span class="big"><?= e(when($w['next']['scheduled_at'], 'M j · g:i A')) ?></span>
                <span class="dim"><?= e($w['next']['doctor_name']) ?> · <?= e($w['next']['reason']) ?></span>
                <a class="btn btn-soft btn-sm" href="<?= e(url('appointments/show', ['id' => $w['next']['id']])) ?>">Open</a>
            <?php else: ?>
                <span class="big">None</span>
                <a class="btn btn-main btn-sm" href="<?= e(url('appointments/book')) ?>">Book a visit</a>
            <?php endif; ?>
        </article>
    <?php endif; ?>

    <?php if (isset($w['visits'])): ?>
        <article class="card tile">
            <span class="label">Who opened my record</span>
            <span class="big"><?= (int) $w['visits'] ?> <small><?= (int) $w['visits'] === 1 ? 'past visit' : 'past visits' ?></small></span>
            <?php foreach ($w['viewers'] as $v): ?><span class="dim small"><?= e($v['full_name']) ?> · <?= e(ago($v['created_at'])) ?></span><?php endforeach; ?>
            <a class="btn btn-soft btn-sm" href="<?= e(url('records')) ?>">My records</a>
        </article>
    <?php endif; ?>

    <?php if (isset($w['my_day'])): ?>
        <article class="card tile wide">
            <span class="label">My patients today</span>
            <?php if (!$w['my_day']): ?><span class="dim">No patients today.</span><?php endif; ?>
            <?php foreach ($w['my_day'] as $a): ?>
                <a class="line" href="<?= e(url('appointments/show', ['id' => $a['id']])) ?>">
                    <b><?= e(when($a['scheduled_at'], 'g:i A')) ?></b> <?= e($a['patient_name']) ?> <?= status_tag($a['status']) ?>
                </a>
            <?php endforeach; ?>
        </article>
    <?php endif; ?>

    <?php if (isset($w['queue'])): $byStatus = array_column($w['queue'], 'n', 'status'); ?>
        <article class="card tile">
            <span class="label">Clinic today</span>
            <span class="big"><?= array_sum($byStatus) ?> <small>appointments</small></span>
            <span class="dim small"><?= (int) ($byStatus['booked'] ?? 0) ?> waiting · <?= (int) ($byStatus['checked_in'] ?? 0) ?> checked in · <?= (int) ($byStatus['completed'] ?? 0) ?> done</span>
            <a class="btn btn-soft btn-sm" href="<?= e(url('appointments')) ?>">Today's schedule</a>
        </article>
    <?php endif; ?>

    <?php if (isset($w['people'])): ?>
        <article class="card tile">
            <span class="label">Accounts by role</span>
            <?php foreach ($w['people'] as $p): ?><span class="kv"><span><?= e($p['label']) ?></span><b><?= (int) $p['n'] ?></b></span><?php endforeach; ?>
            <a class="btn btn-soft btn-sm" href="<?= e(url('admin/users')) ?>">Manage users</a>
        </article>
    <?php endif; ?>

    <?php if (isset($w['denied'])): ?>
        <article class="card tile">
            <span class="label">Access denied today</span>
            <span class="big <?= $w['denied'] ? 'red' : 'green' ?>"><?= (int) $w['denied'] ?></span>
            <span class="dim small">blocked attempts to open pages or records</span>
            <a class="btn btn-soft btn-sm" href="<?= e(url('admin/audit', ['event' => 'access_denied'])) ?>">Review</a>
        </article>
    <?php endif; ?>
</div>

<div class="split">
    <?php if (isset($w['recent'])): ?>
        <section class="card">
            <h2>Recent activity</h2>
            <?php foreach ($w['recent'] as $ev): [$label, $tone] = audit_label($ev['event']); ?>
                <div class="line"><span class="tag tag-<?= e($tone) ?>"><?= e($label) ?></span> <span class="small"><?= e($ev['full_name'] ?? '—') ?> <span class="dim"><?= e($ev['details'] ?? '') ?></span></span> <span class="dim small push"><?= e(ago($ev['created_at'])) ?></span></div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
    <section class="card">
        <h2>Your permissions</h2>
        <p class="dim small">Union of all your roles, read from <code>role_permissions</code> on every request.</p>
        <div class="chips"><?php foreach ($perms as $code): ?><code class="chip"><?= e($code) ?></code><?php endforeach; ?></div>
    </section>
</div>
