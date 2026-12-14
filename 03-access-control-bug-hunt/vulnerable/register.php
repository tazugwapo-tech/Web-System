<?php
require __DIR__ . '/app/boot.php';

if (current_user()) {
    redirect('dashboard.php');
}

$form = ['full_name' => '', 'email' => '', 'birthdate' => '', 'phone' => ''];
$errors = [];

if (is_post()) {
    csrf_check();
    foreach (array_keys($form) as $field) {
        $form[$field] = post($field, $field === 'email' ? 255 : 100);
    }
    $form['email'] = strtolower($form['email']);
    $password = post_secret('password');
    // ⚠ BUG-03: the new account's role is read from the form (a hidden field), so the visitor decides it.
    $role = post('role', 20) ?: 'patient';

    if (mb_strlen($form['full_name']) < 2) {
        $errors[] = 'Enter your full name.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    $birth = DateTime::createFromFormat('!Y-m-d', $form['birthdate']);
    if (!$birth || $birth->format('Y-m-d') !== $form['birthdate'] || $birth > new DateTime('today') || $birth < new DateTime('1900-01-01')) {
        $errors[] = 'Enter your date of birth.';
    }
    if ($form['phone'] !== '' && !preg_match('/^[0-9 +()-]{7,20}$/', $form['phone'])) {
        $errors[] = 'Enter a valid mobile number, or leave it empty.';
    }
    $length = mb_strlen($password);
    if ($length < PASSWORD_MIN || $length > PASSWORD_MAX) {
        $errors[] = 'Use a password of ' . PASSWORD_MIN . ' to ' . PASSWORD_MAX . ' characters. A short sentence is long enough and easy to remember.';
    } elseif (preg_match('/^(.+?)\1+$/us', preg_replace('/\s+/u', '', mb_strtolower($password)))) {
        $errors[] = 'Avoid a password that only repeats the same piece (like "abcabcabc…").';
    } elseif (!hash_equals($password, post_secret('password_again'))) {
        $errors[] = 'The two passwords are different.';
    }
    if (!$errors && scalar('SELECT 1 FROM users WHERE email = ?', [$form['email']])) {
        $errors[] = 'That email already has an account. Sign in instead.';
    }

    if (!$errors) {
        run('INSERT INTO users (full_name, email, password_hash, role, birthdate, phone, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$form['full_name'], $form['email'], hash_password($password), $role, $form['birthdate'], $form['phone'] ?: null, now()]);
        flash('ok', 'Your account is ready. Sign in to book your first visit.');
        redirect('login.php');
    }
}

page_top('Create an account');
?>
<section class="card narrow">
    <h1>Create a patient account</h1>
    <p class="dim">Staff accounts are made by the clinic's administrator.</p>
    <?php if ($errors): ?><div class="msg msg-bad"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="form" method="post" action="register.php" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="patient">
        <label>Full name <input name="full_name" value="<?= e($form['full_name']) ?>" autocomplete="name" required></label>
        <label>Email <input type="email" name="email" value="<?= e($form['email']) ?>" autocomplete="email" required></label>
        <div class="row2">
            <label>Date of birth <input type="date" name="birthdate" value="<?= e($form['birthdate']) ?>" required></label>
            <label>Mobile number <span class="dim small">(optional)</span> <input name="phone" value="<?= e($form['phone']) ?>" autocomplete="tel"></label>
        </div>
        <label>Password <span class="dim small"><?= PASSWORD_MIN ?>+ characters</span> <input type="password" name="password" autocomplete="new-password" required></label>
        <label>Password again <input type="password" name="password_again" autocomplete="new-password" required></label>
        <button class="btn btn-main" type="submit">Create account</button>
    </form>
    <p class="dim small">Already registered? <a href="login.php">Sign in</a></p>
</section>
<?php page_end();
