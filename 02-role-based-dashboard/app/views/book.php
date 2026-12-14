<?php $title = 'Book a visit'; ?>
<section class="head">
    <div>
        <h1>Book a visit</h1>
        <p class="dim">Monday to Saturday, tomorrow up to 60 days ahead. You can cancel online until <?= CANCEL_HOURS_BEFORE ?> hours before.</p>
    </div>
</section>
<section class="card narrow">
    <?php if ($errors): ?><div class="msg msg-bad" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" action="<?= e(url('appointments/book')) ?>" class="form" novalidate>
        <?= csrf_field() ?>
        <label>Doctor
            <select name="doctor_id" required>
                <option value="">Choose…</option>
                <?php foreach ($doctors as $d): ?>
                    <option value="<?= (int) $d['id'] ?>"<?= (string) $d['id'] === (string) $form['doctor_id'] ? ' selected' : '' ?>><?= e($d['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Date <input type="date" name="date" value="<?= e($form['date']) ?>" min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" max="<?= e(date('Y-m-d', strtotime('+60 days'))) ?>" required></label>
        <label>Time
            <select name="time"><?php foreach (CLINIC_HOURS as $slot): ?><option<?= $slot === $form['time'] ? ' selected' : '' ?>><?= e($slot) ?></option><?php endforeach; ?></select>
        </label>
        <label>Reason for the visit <input name="reason" value="<?= e($form['reason']) ?>" maxlength="200" placeholder="e.g. Cough for 3 days" required></label>
        <button class="btn btn-main" type="submit">Book</button>
    </form>
</section>
