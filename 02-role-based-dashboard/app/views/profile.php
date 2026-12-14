<?php $title = 'My profile'; ?>
<section class="head">
    <div>
        <h1>My profile</h1>
        <p class="dim"><?= e($user['email']) ?> · <?= e(implode(' + ', $labels)) ?></p>
    </div>
</section>
<?php if ($forced): ?><div class="msg msg-warn"><b>Set your own password to continue.</b> An administrator gave you a temporary one.</div><?php endif; ?>
<?php if ($errors): ?><div class="msg msg-bad" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<div class="split">
    <?php if (!$forced): ?>
        <section class="card">
            <h2>Name</h2>
            <form method="post" action="<?= e(url('profile')) ?>" class="form" novalidate>
                <?= csrf_field() ?><input type="hidden" name="action" value="name">
                <label>Full name <input name="full_name" value="<?= e($user['full_name']) ?>" maxlength="100" required></label>
                <button class="btn btn-main" type="submit">Save</button>
            </form>
            <p class="dim small">Only an administrator can change your email or roles.</p>
        </section>
    <?php endif; ?>
    <section class="card">
        <h2>Password</h2>
        <form method="post" action="<?= e(url('profile')) ?>" class="form" novalidate>
            <?= csrf_field() ?><input type="hidden" name="action" value="password">
            <label><?= $forced ? 'Temporary password' : 'Current password' ?> <input name="current_password" type="password" autocomplete="current-password" required></label>
            <label>New passphrase (<?= PASSWORD_MIN ?>+ characters) <input name="new_password" type="password" autocomplete="new-password" required></label>
            <label>Type it again <input name="confirm_password" type="password" autocomplete="new-password" required></label>
            <button class="btn btn-main" type="submit">Change password</button>
        </form>
    </section>
</div>
<section class="card">
    <h2>What my roles allow</h2>
    <div class="chips"><?php foreach ($perms as $code): ?><code class="chip"><?= e($code) ?></code><?php endforeach; ?></div>
</section>
