<?php
use Lunas\Clock;
use Lunas\Security\Csrf;
use Lunas\View;

$title = 'Devices';
?>
<section class="hero">
    <div>
        <h1>Devices</h1>
        <p class="muted">Where your account is signed in right now. Signing a device out takes effect on its very next click.</p>
    </div>
    <?php if (count($sessions) > 1): ?>
        <form method="post" action="devices.php">
            <?= Csrf::field() ?><input type="hidden" name="action" value="revoke_others">
            <button class="btn btn-danger" type="submit">Sign out all other devices</button>
        </form>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Active sessions</h2>
    <?php foreach ($sessions as $s): $isCurrent = (int) $s['id'] === $current; ?>
        <div class="device">
            <div>
                <b><?= e(View::device($s['user_agent'])) ?></b> <?php if ($isCurrent): ?><span class="tag tag-ok">This device</span><?php endif; ?>
                <p class="muted small">IP <?= e($s['ip_address']) ?> · signed in <?= e(Clock::ago($s['created_at'])) ?> · last active <?= e(Clock::ago($s['last_seen_at'])) ?></p>
            </div>
            <?php if (!$isCurrent): ?>
                <form method="post" action="devices.php">
                    <?= Csrf::field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                    <button class="btn btn-quiet" type="submit">Sign out</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>

<section class="panel">
    <h2>Trusted devices <span class="muted small">(skip the 2FA code)</span></h2>
    <?php if (!$trusted): ?><p class="muted">None. When you tick "Don't ask again on this device" during sign-in, it appears here.</p><?php endif; ?>
    <?php foreach ($trusted as $t): ?>
        <div class="device">
            <div>
                <b><?= e(View::device($t['user_agent'])) ?></b>
                <p class="muted small">trusted <?= e(Clock::ago($t['created_at'])) ?> · until <?= e(date('M j, Y', strtotime($t['expires_at']))) ?></p>
            </div>
            <form method="post" action="devices.php">
                <?= Csrf::field() ?><input type="hidden" name="action" value="forget"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <button class="btn btn-quiet" type="submit">Remove</button>
            </form>
        </div>
    <?php endforeach; ?>
</section>
