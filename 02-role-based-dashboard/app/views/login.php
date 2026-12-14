<?php
$title = 'Sign in';
$demo = [
    ['admin@lunascare.test',          'Administrator',    'admin',   'Carmen Dela Rosa'],
    ['dr.villanueva@lunascare.test',  'Doctor',           'doctor',  'Dr. Ramon Villanueva'],
    ['nurse.ramirez@lunascare.test',  'Nurse + Patient',  'nurse',   'Joy Ramirez'],
    ['maria@lunascare.test',          'Patient',          'patient', 'Maria Santos'],
];
?>
<section class="signin">
    <div class="signin-side">
        <span class="cross big" aria-hidden="true"></span>
        <h1>LunasCare Clinic</h1>
        <p>Staff and patient dashboard. What you see depends on your role:</p>
        <ul>
            <li><b>Patients</b> book visits and read their own records</li>
            <li><b>Nurses</b> check patients in and record vital signs</li>
            <li><b>Doctors</b> see their own patients and write the notes</li>
            <li><b>Administrators</b> manage accounts and roles — but can't read medical notes</li>
        </ul>
    </div>
    <div class="signin-form">
        <h2>Sign in</h2>
        <?php if ($notice): ?><div class="msg msg-<?= e($notice[0]) ?>"><?= e($notice[1]) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="msg msg-bad" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('login')) ?>" class="form" novalidate>
            <?= csrf_field() ?>
            <label>Email <input id="email" name="email" type="email" value="<?= e($email) ?>" autocomplete="username" required autofocus></label>
            <label>Password <input id="password" name="password" type="password" autocomplete="current-password" required></label>
            <button class="btn btn-main btn-wide" type="submit">Sign in</button>
        </form>
        <?php if (DEMO_MODE): ?>
            <div class="demo">
                <p class="dim small">Demo accounts · passphrase <code>malinis na kamay</code> · tap to fill</p>
                <?php foreach ($demo as [$demoEmail, $label, $roleName, $person]): ?>
                    <button type="button" class="demo-btn" data-email="<?= e($demoEmail) ?>" data-password="malinis na kamay">
                        <span class="role role-<?= e($roleName) ?>"><?= e($label) ?></span> <?= e($person) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
