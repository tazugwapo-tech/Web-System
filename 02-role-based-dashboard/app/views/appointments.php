<?php $title = 'Appointments'; ?>
<section class="head">
    <div>
        <h1><?= $scope === 'mine' ? 'My appointments' : ($scope === 'assigned' ? 'My patients' : 'Clinic schedule') ?></h1>
        <p class="dim">
            <?= $scope === 'mine' ? 'Only your own appointments.' : ($scope === 'assigned' ? 'Only patients booked with you.' : 'All appointments — schedule details only.') ?>
            <?= $date !== '' ? 'Date: ' . e(when($date . ' 00:00:00', 'l, M j, Y')) . '.' : '' ?>
        </p>
    </div>
    <?php if ($canBook): ?><a class="btn btn-main" href="<?= e(url('appointments/book')) ?>">Book a visit</a><?php endif; ?>
</section>

<section class="card">
    <form class="toolbar" method="get" action="index.php">
        <input type="hidden" name="r" value="appointments">
        <?php if ($staffScope !== null && $hasOwn): ?>
            <span class="chips">
                <a class="chip-link<?= $scope !== 'mine' ? ' on' : '' ?>" href="<?= e(url('appointments')) ?>">Work</a>
                <a class="chip-link<?= $scope === 'mine' ? ' on' : '' ?>" href="<?= e(url('appointments', ['view' => 'mine'])) ?>">Mine (as patient)</a>
            </span>
        <?php endif; ?>
        <?php if ($scope === 'mine'): ?><input type="hidden" name="view" value="mine"><?php endif; ?>
        <label class="inline">Date <input type="date" name="date" value="<?= e($date) ?>"></label>
        <button class="btn btn-line btn-sm" type="submit">Show</button>
        <?php if ($date !== ''): ?><a class="small" href="<?= e(url('appointments', $scope === 'mine' ? ['view' => 'mine'] : [])) ?>">Reset</a><?php endif; ?>
    </form>
    <div class="scroll">
        <table class="grid">
            <thead><tr><th>When</th><?php if ($scope !== 'mine'): ?><th>Patient</th><?php endif; ?><?php if ($scope !== 'assigned'): ?><th>Doctor</th><?php endif; ?><th>Reason</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php if (!$list): ?><tr><td colspan="6" class="dim">Nothing here.</td></tr><?php endif; ?>
            <?php foreach ($list as $a): ?>
                <tr>
                    <td class="nowrap"><?= e(when($a['scheduled_at'], 'M j · g:i A')) ?></td>
                    <?php if ($scope !== 'mine'): ?><td><?= e($a['patient_name']) ?></td><?php endif; ?>
                    <?php if ($scope !== 'assigned'): ?><td><?= e($a['doctor_name']) ?></td><?php endif; ?>
                    <td class="small"><?= e($a['reason']) ?></td>
                    <td><?= status_tag($a['status']) ?></td>
                    <td><a href="<?= e(url('appointments/show', ['id' => $a['id']])) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
