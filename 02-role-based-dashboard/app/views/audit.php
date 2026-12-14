<?php $title = 'Audit log'; ?>
<section class="head">
    <div>
        <h1>Audit log</h1>
        <p class="dim">Latest 200 events: sign-ins, every ACCESS DENIED, every time a medical record was opened, and every admin change.</p>
    </div>
</section>
<section class="card">
    <nav class="chips">
        <a class="chip-link<?= $filter === '' ? ' on' : '' ?>" href="<?= e(url('admin/audit')) ?>">All</a>
        <?php foreach ($events as $ev): [$label] = audit_label($ev); ?>
            <a class="chip-link<?= $filter === $ev ? ' on' : '' ?>" href="<?= e(url('admin/audit', ['event' => $ev])) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="scroll">
        <table class="grid">
            <thead><tr><th>When</th><th>Event</th><th>By</th><th>Patient</th><th>Details</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($list as $row): [$label, $tone] = audit_label($row['event']); ?>
                <tr>
                    <td class="small nowrap"><?= e(when($row['created_at'], 'M j, g:i:s A')) ?></td>
                    <td><span class="tag tag-<?= e($tone) ?>"><?= e($label) ?></span></td>
                    <td class="small"><?= e($row['actor'] ?? ($row['email'] ?: '—')) ?></td>
                    <td class="small"><?= e($row['patient'] ?? '') ?></td>
                    <td class="small"><?= e($row['details'] ?? '') ?></td>
                    <td><code><?= e($row['ip_address']) ?></code></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
