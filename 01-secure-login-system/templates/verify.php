<?php use Lunas\Security\Csrf; $title = 'Verify it\'s you'; ?>
<h1>Verify it's you</h1>
<p class="muted">Enter the 6-digit code from your authenticator app. Lost your phone? Use one of your recovery codes.</p>

<?php if ($error): ?><div class="note note-bad" role="alert"><?= e($error) ?></div><?php endif; ?>

<form method="post" action="verify.php" class="stack" novalidate>
    <?= Csrf::field() ?>
    <label>Code
        <input name="code" class="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="20" placeholder="000000" required autofocus>
    </label>
    <label class="check">
        <input type="checkbox" name="remember" value="1">
        Don't ask again on this device for <?= (int) $days ?> days
    </label>
    <button class="btn btn-main" type="submit">Verify</button>
</form>
<p class="switch"><a href="login.php">Start over</a></p>
