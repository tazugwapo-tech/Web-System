<?php
use Lunas\Clock;
use Lunas\SecurityLog;
use Lunas\View;

$title = 'Security';
?>
<section class="hero">
    <div>
        <h1>Security activity</h1>
        <p class="muted">Every sign-in, failure and change on your account — from the <code>security_events</code> table.</p>
    </div>
    <a class="btn btn-soft" href="devices.php">Manage devices</a>
</section>

<section class="panel">
    <div class="table-scroll">
        <table class="list">
            <thead><tr><th>What happened</th><th>Device</th><th>IP address</th><th>When</th></tr></thead>
            <tbody>
            <?php foreach ($events as $ev): [$label, $tone] = SecurityLog::label($ev['event']); ?>
                <tr>
                    <td><span class="tag tag-<?= e($tone) ?>"><?= e($label) ?></span><?php if ($ev['details']): ?> <span class="muted small"><?= e($ev['details']) ?></span><?php endif; ?></td>
                    <td><?= e(View::device($ev['user_agent'])) ?></td>
                    <td><code><?= e($ev['ip_address']) ?></code></td>
                    <td title="<?= e($ev['created_at']) ?>"><?= e(Clock::ago($ev['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
