<?php $title = 'Roles & permissions'; ?>
<section class="head">
    <div>
        <h1>Roles &amp; permissions</h1>
        <p class="dim">Tick what each role may do. The code checks permissions, never role names — changes apply on everyone's next click.</p>
    </div>
</section>

<div class="tiles">
    <?php foreach ($roles as $r): ?>
        <article class="card tile">
            <span class="role role-<?= e($r['name']) ?>"><?= e($r['label']) ?></span>
            <span class="small"><?= e($r['description']) ?></span>
            <span class="dim small"><?= $counts[(int) $r['id']] ?? 0 ?> account(s)</span>
        </article>
    <?php endforeach; ?>
</div>

<section class="card">
    <form method="post" action="<?= e(url('admin/roles')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="scroll">
            <table class="grid matrix">
                <thead><tr><th>Permission</th><?php foreach ($roles as $r): ?><th class="c"><?= e($r['label']) ?></th><?php endforeach; ?></tr></thead>
                <tbody>
                <?php $group = null; foreach ($permissions as $p): ?>
                    <?php if ($p['category'] !== $group): $group = $p['category']; ?><tr class="group"><td colspan="<?= count($roles) + 1 ?>"><?= e($group) ?></td></tr><?php endif; ?>
                    <tr>
                        <td><code><?= e($p['code']) ?></code><br><span class="dim small"><?= e($p['label']) ?></span></td>
                        <?php foreach ($roles as $r): $lock = lock_state($r, $p); $on = $lock ?? isset($matrix[$r['id'] . ':' . $p['id']]); ?>
                            <td class="c">
                                <input type="checkbox" name="grant[<?= (int) $r['id'] ?>][]" value="<?= (int) $p['id'] ?>"<?= $on ? ' checked' : '' ?><?= $lock !== null ? ' disabled' : '' ?>
                                       aria-label="<?= e($r['label'] . ': ' . $p['code']) ?>"<?= $lock === false ? ' class="wall"' : '' ?>>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="dim small">Locked boxes: every role keeps <code>dashboard.view</code> and <code>profile.manage_own</code>; Administrators keep their admin permissions (no lock-out) and can never get clinical permissions (privacy wall).</p>
        <button class="btn btn-main" type="submit">Save permissions</button>
    </form>
</section>
