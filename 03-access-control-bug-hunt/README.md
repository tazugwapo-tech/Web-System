# Access Control Bug Hunt — LunasCare Booking

> Finals activity · PHP 8 + MySQL · runs on XAMPP

**LunasCare Booking** is a small (fictional) clinic portal. Patients book visits, read their doctor's notes and download lab results; doctors write consultation notes; an administrator manages accounts. This folder has two copies of it:

| Folder / file | What it is |
|---|---|
| [`vulnerable/`](vulnerable) | The app with **8 access-control bugs** planted in it (red striped banner). Each bug is marked `⚠ BUG-0X` in the code. |
| [`fixed/`](fixed) | The same app with all 8 bugs fixed (green banner). Each fix is marked `✅ FIX BUG-0X`. |
| [`BUG-REPORT.md`](BUG-REPORT.md) | **The findings report:** steps to reproduce, impact, root cause, fix and CVSS 3.1 score (with the formula) for every bug. |
| [`DEFENSE-QA.md`](DEFENSE-QA.md) | Questions you may be asked while presenting, with answers. |
| [`fixes.diff`](fixes.diff) | Every line that changed between the two builds. |
| [`tools/exploit-check.php`](tools/exploit-check.php) | Runs all 8 attacks against both builds and prints which work and which are blocked. |
| [`tools/dev-router.php`](tools/dev-router.php) | Only for `php -S`: applies the same "deny" rules as the `.htaccess` files. |
| `database.sql` | Creates two separate databases, `lunas_hunt_vulnerable` and `lunas_hunt_fixed`, so attacking one never changes the other. |

> ⚠ `vulnerable/` is insecure **on purpose**. Run it only on your own computer, never on a real server. Every patient, doctor and record in it is invented.

## The 8 bugs

| ID | Bug | Severity |
|---|---|---|
| BUG-01 | The **Details API** (`api/appointment.php?id=`) returns *any* patient's diagnosis — the page was protected, the API behind it wasn't | Medium 6.5 |
| BUG-02 | **Lab-result PDFs** are in a public folder named `LAB-2026-0001.pdf`, `-0002`… — anyone can download them, no login needed | High 7.5 |
| BUG-03 | Sign-up has a hidden `role=patient` field — change it to `admin` and **create your own administrator** | **Critical 9.8** |
| BUG-04 | A doctor can open and **rewrite another doctor's consultation** (role checked, ownership not) | High 8.1 |
| BUG-05 | A leftover debug parameter: **`?view_as=1` makes you the admin** | High 8.8 |
| BUG-06 | Account changes are authorized by the **Referer header**, which the client writes | High 8.8 |
| BUG-07 | The **24-hour cancellation rule** exists only in JavaScript | Medium 5.4 |
| BUG-08 | A **demoted or switched-off** account keeps its old access until it signs out (role cached in the session) | Medium 6.8 |

All of them fall under **OWASP Top 10:2025 A01 — Broken Access Control**. Together they cover the places access checks are most often forgotten: a background API, stored files, a hidden form field, an ownership check, leftover debug code, a trusted header, a client-side business rule and a stale session.

## Screenshots

| Vulnerable build | Fixed build |
|---|---|
| ![API leak](docs/screenshots/02-vulnerable-api-shows-lea.png) Kiko opens `api/appointment.php?id=1` → **Lea's** diagnosis, birth date and phone (BUG-01) | ![404](docs/screenshots/03-fixed-api-404.png) Same URL → **404** |
| ![Tan](docs/screenshots/09-vulnerable-tan-opens-lea.png) Dr. Tan opens Dr. Villanueva's patient and can edit the diagnosis (BUG-04) | ![404](docs/screenshots/10-fixed-tan-gets-404.png) Same page → **404** |
| ![Late cancel](docs/screenshots/06-vulnerable-late-cancel-accepted.png) `disabled` removed in DevTools → a visit 5 hours away is cancelled (BUG-07) | ![Refused](docs/screenshots/07-fixed-late-cancel-refused.png) The server refuses, and no button is shown |
| ![Cruz](docs/screenshots/12-vulnerable-cruz-still-doctor.png) Dr. Cruz was made a Patient, but his open session still has the doctor pages (BUG-08) | ![403](docs/screenshots/13-fixed-cruz-403.png) His next click → **403**, patient menu |
| ![view_as](docs/screenshots/04-vulnerable-view-as-admin.png) Kiko adds `?view_as=1` → *Hello, Rhea Gonzales* (BUG-05) | ![Details](docs/screenshots/08-details-dialog.png) Normal use still works: the Details panel shows your own visit |

## Run it on XAMPP

1. Put the repository in `C:\xampp\htdocs\` so this folder is `C:\xampp\htdocs\Web-System\03-access-control-bug-hunt\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. phpMyAdmin → **Import** → choose `database.sql` → **Go**. This creates both databases. Re-import it any time to reset the demo.
4. Open both builds, side by side:
   - http://localhost/Web-System/03-access-control-bug-hunt/vulnerable/
   - http://localhost/Web-System/03-access-control-bug-hunt/fixed/
5. Run the exploit check (from this folder, in a terminal):
   ```bat
   C:\xampp\php\php.exe tools\exploit-check.php http://localhost/Web-System/03-access-control-bug-hunt
   ```
   It must end with `vulnerable/: 8/8 attacks worked   fixed/: 8/8 attacks blocked   =>  PASS`.

Settings (MySQL user and password) are in `vulnerable/app/config.php` and `fixed/app/config.php`. The XAMPP default is `root` with no password.

**Without XAMPP** (PHP 8 + MySQL/MariaDB installed):
```bash
mysql -u root < database.sql
php -S 127.0.0.1:8003 -t . tools/dev-router.php      # run inside this folder
php tools/exploit-check.php http://127.0.0.1:8003
```

> Kiko's next visit is set a few hours after the moment you import `database.sql`, so it is always inside the 24-hour window for BUG-07. If you demo it the next day, re-import first.

## Demo accounts

Password for every account: **`kape at pandesal`** (the sign-in page has buttons that fill it in).

| Account | Role | In the bug hunt |
|---|---|---|
| kiko@lunasbook.test | Patient | **Attacker** |
| lea@lunasbook.test | Patient | **Victim** (diabetes diagnosis, 2 lab results) |
| nonoy@lunasbook.test | Patient | Dr. Cruz's patient |
| dr.villanueva@lunasbook.test | Doctor | Lea's doctor |
| dr.tan@lunasbook.test | Doctor | Attacker for BUG-04 |
| dr.cruz@lunasbook.test | Doctor | Gets demoted for BUG-08 |
| admin@lunasbook.test | Administrator | Target of BUG-05 / BUG-06 |

## A 5-minute live demo

Do each step in `vulnerable/`, then repeat it in `fixed/`:

1. **BUG-02** — in a private window (not signed in) open `uploads/lab-results/LAB-2026-0001.pdf`. Lea's lab result opens.
2. **BUG-01** — sign in as Kiko, open `api/appointment.php?id=1`. Lea's diagnosis appears.
3. **BUG-05** — still as Kiko, open `dashboard.php?view_as=1`. You are now the administrator.
4. **BUG-07** — as Kiko, **My appointments** → DevTools → remove `disabled` from the grey Cancel button → click it.
5. **BUG-08** — Dr. Cruz in one window, the admin in a private window. The admin sets Dr. Cruz to *Patient*, then Dr. Cruz clicks **My schedule**.
6. Finish with the exploit check: 8/8 and 8/8, **PASS**.

The exact steps for all eight, including the console snippet for BUG-06 and the hidden-field edit for BUG-03, are in [`BUG-REPORT.md`](BUG-REPORT.md).

## How it's built

```
vulnerable/ and fixed/ (same layout)
├── app/            config, database helpers, auth checks, page layout  (.htaccess: Require all denied)
├── api/            appointment.php — JSON for the Details panel
├── doctor/         schedule.php, consult.php
├── admin/          users.php, update-user.php
├── assets/         app.css, app.js  (no inline JS/CSS — the CSP blocks it)
├── *.php           login, register, dashboard, appointments, book, cancel, lab-results
├── uploads/        (vulnerable only) public lab-result PDFs  ← BUG-02
└── storage/        (fixed only) private PDFs + lab-result.php serves them after an owner check
```

Both builds share the same secure basics, so the 8 bugs are the *only* differences (see `fixes.diff`): prepared statements everywhere, output escaped with `e()`, CSRF tokens on every form, a strict Content-Security-Policy, Argon2id password hashes, session ID regenerated at sign-in, and a 30-minute idle timeout.
