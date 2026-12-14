<?php use Lunas\Security\Csrf; $title = 'Sign in'; ?>
<h1>Sign in</h1>
<p class="muted">See your appointments and results.</p>

<?php if ($notice): ?><div class="note note-<?= e($notice[0]) ?>"><?= e($notice[1]) ?></div><?php endif; ?>
<?php if ($error): ?><div class="note note-bad" role="alert"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="login.php" class="stack" novalidate>
    <?= Csrf::field() ?>
    <label>Email
        <input name="email" type="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
    </label>
    <label>Password
        <span class="reveal">
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="button" class="reveal-btn" data-reveal="password">Show</button>
        </span>
    </label>
    <button class="btn btn-main" type="submit">Sign in</button>
</form>
<p class="switch">New patient? <a href="register.php">Create an account</a></p>
