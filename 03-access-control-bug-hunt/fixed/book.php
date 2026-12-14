<?php
require __DIR__ . '/app/boot.php';

$user = require_role('patient');

$doctors = many("SELECT id, full_name FROM users WHERE role = 'doctor' AND is_active = 1 ORDER BY full_name");
$doctorIds = array_map('intval', array_column($doctors, 'id'));
$tomorrow = new DateTime('tomorrow');
$lastDay = new DateTime('today +60 days');

$form = ['doctor_id' => '', 'date' => $tomorrow->format('Y-m-d'), 'time' => CLINIC_SLOTS[0], 'reason' => ''];
$errors = [];

if (is_post()) {
    csrf_check();
    foreach (array_keys($form) as $field) {
        $form[$field] = post($field, 200);
    }
    $day = DateTime::createFromFormat('!Y-m-d', $form['date']);

    if (!in_array((int) $form['doctor_id'], $doctorIds, true)) {
        $errors[] = 'Choose a doctor from the list.';
    }
    if (!$day || $day->format('Y-m-d') !== $form['date'] || $day < $tomorrow || $day > $lastDay) {
        $errors[] = 'Choose a date from tomorrow up to 60 days ahead.';
    } elseif ($day->format('N') === '7') {
        $errors[] = 'The clinic is closed on Sundays.';
    }
    if (!in_array($form['time'], CLINIC_SLOTS, true)) {
        $errors[] = 'Choose one of the clinic hours.';
    }
    if (mb_strlen($form['reason']) < 3) {
        $errors[] = 'Tell the doctor briefly why you are coming.';
    }

    if (!$errors) {
        try {
            run('INSERT INTO appointments (patient_id, doctor_id, scheduled_at, reason, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$user['id'], (int) $form['doctor_id'], $form['date'] . ' ' . $form['time'] . ':00', $form['reason'], 'booked', now(), now()]);
            flash('ok', 'Booked: ' . when($form['date'] . ' ' . $form['time']) . '.');
            redirect('appointments.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $errors[] = 'That doctor is already booked at that time. Please choose another hour.';   // unique key on (doctor, time)
        }
    }
}

page_top('Book a visit', 'book.php');
?>
<section class="card narrow">
    <h1>Book a visit</h1>
    <p class="dim">Monday to Saturday, 9 AM to 5 PM.</p>
    <?php if ($errors): ?><div class="msg msg-bad"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="form" method="post" action="book.php">
        <?= csrf_field() ?>
        <label>Doctor
            <select name="doctor_id" required>
                <option value="">Choose…</option>
                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= (int) $doctor['id'] ?>"<?= (string) $doctor['id'] === $form['doctor_id'] ? ' selected' : '' ?>><?= e($doctor['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="row2">
            <label>Date <input type="date" name="date" value="<?= e($form['date']) ?>" min="<?= $tomorrow->format('Y-m-d') ?>" max="<?= $lastDay->format('Y-m-d') ?>" required></label>
            <label>Time
                <select name="time">
                    <?php foreach (CLINIC_SLOTS as $slot): ?>
                        <option value="<?= $slot ?>"<?= $slot === $form['time'] ? ' selected' : '' ?>><?= e(date('g:i A', strtotime($slot))) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label>Reason for the visit <input name="reason" value="<?= e($form['reason']) ?>" maxlength="200" required></label>
        <button class="btn btn-main" type="submit">Book</button>
    </form>
</section>
<?php page_end();
