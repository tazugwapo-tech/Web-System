<?php use Lunas\Security\Csrf; $title = 'Two-factor authentication'; ?>
<section class="hero">
    <div>
        <h1>Two-factor authentication</h1>
        <p class="muted">A second step after your password: a 6-digit code from an app on your phone.</p>
    </div>
    <span class="tag <?= $enabled ? 'tag-ok' : 'tag-warn' ?> tag-big"><?= $enabled ? 'ON' : 'OFF' ?></span>
</section>

<?php if ($error): ?><div class="note note-bad" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($freshCodes): ?>
    <section class="panel narrow">
        <h2>Save your recovery codes</h2>
        <p class="muted">Each code works <b>once</b> if you lose your phone. They are shown only now — we keep only a keyed hash of each.</p>
        <ol class="codes"><?php foreach ($freshCodes as $c): ?><li><code><?= e($c) ?></code></li><?php endforeach; ?></ol>
        <a class="btn btn-main" href="dashboard.php">I've saved them</a>
    </section>
<?php elseif ($enabled): ?>
    <div class="cols">
        <section class="panel">
            <h2>Turn off</h2>
            <p class="muted">Needs your password and a current code.</p>
            <form method="post" action="two-factor.php" class="stack" novalidate>
                <?= Csrf::field() ?><input type="hidden" name="action" value="disable">
                <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
                <label>6-digit code <input name="code" class="otp" inputmode="numeric" maxlength="6" required></label>
                <button class="btn btn-danger" type="submit">Turn off two-factor</button>
            </form>
        </section>
        <section class="panel">
            <h2>Recovery codes</h2>
            <p class="muted"><b><?= (int) $remaining ?></b> unused codes left. New codes cancel the old ones.</p>
            <form method="post" action="two-factor.php" class="stack" novalidate>
                <?= Csrf::field() ?><input type="hidden" name="action" value="codes">
                <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
                <button class="btn btn-soft" type="submit">Make new codes</button>
            </form>
        </section>
    </div>
<?php else: ?>
    <section class="panel setup">
        <div class="setup-step">
            <span class="num">1</span>
            <div><h3>Get an authenticator app</h3><p class="muted">Google Authenticator, Microsoft Authenticator, Authy or 2FAS.</p></div>
        </div>
        <div class="setup-step">
            <span class="num">2</span>
            <div>
                <h3>Scan this QR code</h3>
                <div class="qr" data-qr="<?= e($uri) ?>"><noscript>Turn on JavaScript to see the QR code, or type the key below.</noscript></div>
                <p class="muted small">Can't scan? Choose "Enter a setup key" and type:</p>
                <code class="key"><?= e(trim(chunk_split($secret, 4, ' '))) ?></code>
            </div>
        </div>
        <div class="setup-step">
            <span class="num">3</span>
            <div>
                <h3>Type the 6-digit code</h3>
                <form method="post" action="two-factor.php" class="row" novalidate>
                    <?= Csrf::field() ?><input type="hidden" name="action" value="enable">
                    <input name="code" class="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" required aria-label="6-digit code">
                    <button class="btn btn-main" type="submit">Turn on</button>
                </form>
            </div>
        </div>
    </section>
    <script src="assets/vendor/qrcode.js"></script>
<?php endif; ?>
