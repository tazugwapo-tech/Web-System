<?php use Lunas\Security\Csrf; $title = 'Change password'; ?>
<section class="hero">
    <div>
        <h1>Change password</h1>
        <p class="muted">Changing it signs out every other device and removes trusted devices.</p>
    </div>
</section>

<section class="panel narrow">
    <?php if ($errors): ?>
        <div class="note note-bad" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" action="change-password.php" class="stack" novalidate>
        <?= Csrf::field() ?>
        <label>Current password
            <input name="current_password" type="password" autocomplete="current-password" required>
        </label>
        <label>New passphrase (<?= (int) $minLength ?>+ characters)
            <span class="reveal">
                <input id="new_password" name="new_password" type="password" maxlength="128" autocomplete="new-password" required data-length-meter="<?= (int) $minLength ?>">
                <button type="button" class="reveal-btn" data-reveal="new_password">Show</button>
            </span>
        </label>
        <div class="length-meter" id="new_password-meter" aria-live="polite"><div class="track"><span></span></div></div>
        <label>Type it again
            <input name="confirm_password" type="password" maxlength="128" autocomplete="new-password" required>
        </label>
        <button class="btn btn-main" type="submit">Change password</button>
    </form>
</section>
