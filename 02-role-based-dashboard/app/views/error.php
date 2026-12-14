<?php $title = $title ?? 'Error'; ?>
<section class="card oops">
    <div class="oops-code"><?= (int) $status ?></div>
    <h1><?= e($title) ?></h1>
    <p class="dim"><?= e($message) ?></p>
    <a class="btn btn-main" href="<?= e(url('dashboard')) ?>">Go to the dashboard</a>
</section>
