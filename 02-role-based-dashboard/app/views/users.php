<?php $title = 'Users'; ?>
<section class="head">
    <div>
        <h1>Users</h1>
        <p class="dim">Give people one or more roles. Separation of duties: nobody can be both Administrator and Doctor.</p>
    </div>
</section>
<?php if ($errors): ?><div class="msg msg-bad" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<section class="card">
    <h2>Add an account</h2>
    <form method="post" action="<?= e(url('admin/users')) ?>" class="form form-cols" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="create">
        <label>Full name <input name="full_name" value="<?= e($form['full_name']) ?>" maxlength="100" required></label>
        <label>Email <input name="email" type="email" value="<?= e($form['email']) ?>" maxlength="255" required></label>
        <fieldset class="roles-pick"><legend>Roles</legend>
            <?php foreach ($roles as $id => $r): ?>
                <label class="tick"><input type="checkbox" name="roles[]" value="<?= $id ?>"<?= in_array($id, $form['roles'], true) ? ' checked' : '' ?>> <?= e($r['label']) ?></label>
            <?php endforeach; ?>
        </fieldset>
        <button class="btn btn-main" type="submit">Create with temporary password</button>
    </form>
</section>

<section class="card">
    <nav class="chips">
        <a class="chip-link<?= $filter === '' ? ' on' : '' ?>" href="<?= e(url('admin/users')) ?>">Everyone</a>
        <?php foreach ($roles as $r): ?>
            <a class="chip-link<?= $filter === $r['name'] ? ' on' : '' ?>" href="<?= e(url('admin/users', ['role' => $r['name']])) ?>"><?= e($r['label']) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="scroll">
        <table class="grid">
            <thead><tr><th>Person</th><th>Roles</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($people as $p): $self = (int) $p['id'] === (int) $user['id']; $has = array_map('intval', explode(',', $p['role_ids'])); ?>
                <tr>
                    <td><b><?= e($p['full_name']) ?></b><?= $self ? ' <span class="dim small">(you)</span>' : '' ?><br><span class="dim small"><?= e($p['email']) ?></span></td>
                    <td>
                        <?php if ($self): ?>
                            <?php foreach ($has as $rid): ?><span class="role role-<?= e($roles[$rid]['name']) ?>"><?= e($roles[$rid]['label']) ?></span> <?php endforeach; ?>
                        <?php else: ?>
                            <form method="post" action="<?= e(url('admin/users')) ?>" class="role-form">
                                <?= csrf_field() ?><input type="hidden" name="action" value="roles"><input type="hidden" name="user_id" value="<?= (int) $p['id'] ?>">
                                <?php foreach ($roles as $rid => $r): ?>
                                    <label class="tick small"><input type="checkbox" name="roles[]" value="<?= $rid ?>"<?= in_array($rid, $has, true) ? ' checked' : '' ?>> <?= e($r['label']) ?></label>
                                <?php endforeach; ?>
                                <button class="btn btn-line btn-sm" type="submit">Save</button>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $p['is_active'] ? '<span class="tag tag-ok">Active</span>' : '<span class="tag tag-muted">Inactive</span>' ?>
                        <?= $p['must_change_password'] ? '<span class="tag tag-warn">Temp password</span>' : '' ?>
                    </td>
                    <td class="small nowrap"><?= e(ago($p['last_login_at'])) ?></td>
                    <td class="nowrap">
                        <?php if (!$self): ?>
                            <form method="post" action="<?= e(url('admin/users')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= (int) $p['id'] ?>"><button class="btn btn-line btn-sm" type="submit"><?= $p['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
                            <form method="post" action="<?= e(url('admin/users')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="user_id" value="<?= (int) $p['id'] ?>"><button class="btn btn-line btn-sm" type="submit">Reset password</button></form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
