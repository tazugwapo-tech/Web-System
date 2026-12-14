<?php
require dirname(__DIR__) . '/app/boot.php';

$admin = require_role('admin');

$users = many("SELECT id, full_name, email, role, is_active, created_at FROM users ORDER BY FIELD(role, 'admin', 'doctor', 'patient'), full_name");

page_top('Accounts', 'admin/users.php');
?>
<div class="head"><div><h1>Accounts</h1><p class="dim">Change a role or switch an account off. Patients sign up on their own; staff roles are given here.</p></div></div>
<section class="card">
    <div class="scroll"><table class="grid">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e($u['full_name']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td>
                    <?php if ((int) $u['id'] === (int) $admin['id']): ?>
                        <span class="role role-<?= e($u['role']) ?>"><?= e(ucfirst($u['role'])) ?></span> <span class="dim small">(you)</span>
                    <?php else: ?>
                        <form class="inline" method="post" action="update-user.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="action" value="role">
                            <select name="role" aria-label="Role of <?= e($u['full_name']) ?>">
                                <?php foreach (ROLES as $role): ?><option value="<?= $role ?>"<?= $role === $u['role'] ? ' selected' : '' ?>><?= ucfirst($role) ?></option><?php endforeach; ?>
                            </select>
                            <button class="btn btn-line btn-sm" type="submit">Save</button>
                        </form>
                    <?php endif; ?>
                </td>
                <td><?= $u['is_active'] ? '<span class="tag tag-ok">Active</span>' : '<span class="tag tag-bad">Switched off</span>' ?></td>
                <td>
                    <?php if ((int) $u['id'] !== (int) $admin['id']): ?>
                        <form class="inline" method="post" action="update-user.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="action" value="toggle">
                            <button class="btn btn-line btn-sm" type="submit"><?= $u['is_active'] ? 'Switch off' : 'Switch on' ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php page_end();
