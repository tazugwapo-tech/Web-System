<?php
require __DIR__ . '/app/boot.php';

if (current_user()) {
    redirect('dashboard.php');
}

$email = '';
$error = '';
if (is_post()) {
    csrf_check();
    $email = strtolower(post('email', 255));
    $result = check_login($email, post_secret('password'));
    if (is_array($result)) {
        sign_in($result);
        redirect('dashboard.php');
    }
    $error = $result;
}

$demo = [
    ['Kiko Mendoza', 'Patient · attacker', 'kiko@lunasbook.test', 'patient'],
    ['Lea Bautista', 'Patient · victim', 'lea@lunasbook.test', 'patient'],
    ['Dr. Liza Tan', 'Doctor', 'dr.tan@lunasbook.test', 'doctor'],
    ['Dr. Mark Cruz', 'Doctor', 'dr.cruz@lunasbook.test', 'doctor'],
    ['Rhea Gonzales', 'Administrator', 'admin@lunasbook.test', 'admin'],
];

page_top('Sign in');
?>
<section class="signin">
    <div class="signin-side">
        <span class="logo logo-big">L</span>
        <h1><?= APP_NAME ?></h1>
        <p>Book a visit, read your doctor's notes and download your lab results.</p>
        <ul>
            <li><b>Patients</b> book and cancel visits and see their own records.</li>
            <li><b>Doctors</b> see the visits booked with them and write the consultation notes.</li>
            <li><b>Administrators</b> manage accounts.</li>
        </ul>
    </div>
    <form class="signin-form form" method="post" action="login.php" novalidate>
        <h2>Sign in</h2>
        <?php if ($error !== ''): ?><div class="msg msg-bad"><?= e($error) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <label>Email <input id="email" type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required></label>
        <label>Password <input id="password" type="password" name="password" autocomplete="current-password" required></label>
        <button class="btn btn-main btn-wide" type="submit">Sign in</button>
        <p class="dim small">New patient? <a href="register.php">Create an account</a></p>
        <div class="demo">
            <p class="label">Demo accounts · password <code>kape at pandesal</code></p>
            <?php foreach ($demo as [$name, $what, $address, $role]): ?>
                <button class="demo-btn" type="button" data-email="<?= e($address) ?>" data-password="kape at pandesal">
                    <span class="role role-<?= e($role) ?>"><?= e(ucfirst($role)) ?></span> <?= e($name) ?> <span class="dim small"><?= e($what) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </form>
</section>
<?php page_end();
