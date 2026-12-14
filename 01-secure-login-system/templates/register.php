<?php use Lunas\Security\Csrf; $title = 'Create account'; ?>
<h1>Create your account</h1>
<p class="muted">Use a <b>passphrase</b>: <?= (int) $minLength ?> or more characters. No need for symbols — length beats complexity.</p>

<?php if ($errors): ?>
    <div class="note note-bad" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" action="register.php" class="stack" novalidate>
    <?= Csrf::field() ?>
    <label>Full name
        <input name="full_name" value="<?= e($name) ?>" maxlength="100" autocomplete="name" required>
    </label>
    <label>Email
        <input name="email" type="email" value="<?= e($email) ?>" maxlength="255" autocomplete="email" required>
    </label>
    <label>Passphrase
        <span class="reveal">
            <input id="password" name="password" type="password" maxlength="128" autocomplete="new-password" required data-length-meter="<?= (int) $minLength ?>">
            <button type="button" class="reveal-btn" data-reveal="password">Show</button>
        </span>
    </label>
    <div class="length-meter" id="password-meter" aria-live="polite">
        <div class="track"><span></span></div>
        <small class="muted">Example idea: four unrelated words like <i>ulan kape tsinelas bituin</i> — but make up your own.</small>
    </div>
    <label>Type it again
        <input name="password_confirm" type="password" maxlength="128" autocomplete="new-password" required>
    </label>
    <button class="btn btn-main" type="submit">Create account</button>
</form>
<p class="switch">Already have an account? <a href="login.php">Sign in</a></p>
