# Secure Login System — LunasCare Patient Portal

> Finals activity · PHP 8 (object-oriented) + MySQL · runs on XAMPP

The sign-in system of **LunasCare**, a fictional clinic's patient portal: create an account, sign in, two-factor codes, trusted devices, sessions you can sign out remotely, and a log of every security event. Patients see their upcoming appointments after signing in.

It follows the current standards rather than old habits. Passwords follow **NIST SP 800-63B-4** (2025): long passphrases, no "must contain a symbol" rules, and a blocklist of common passwords. Storage uses the **OWASP** baseline for **Argon2id**.

## What it protects against

| Threat | Defense | Code |
|---|---|---|
| Weak passwords | 15–128 characters; **no composition rules**; refused if common (blocklist of ~9,700 passwords), a keyboard run (`qwerty`, `123456`), one piece repeated (`passwordpassword`), the site's name, or your own name/email. A live length meter helps. | `src/Security/PasswordPolicy.php`, `resources/common-passwords.txt` |
| Stolen database | **Argon2id** with 19 MiB memory, 2 passes, 1 thread. Older bcrypt hashes are **upgraded automatically** at the next sign-in. | `src/Security/PasswordHasher.php` |
| Password guessing | Per account: after f failures (counted over the last 24 h) the next try must wait **min(2^(f−2), 900) seconds** (2 s, 4 s, 8 s … up to 15 min), which holds a bot to about 97 guesses a day. Per IP address: 30 failures in 15 minutes and that address is paused. | `src/Security/Throttle.php` |
| Finding out which emails have accounts | Same message, and the same password-hashing work, whether the email exists or not. | `src/Auth/AuthService.php` |
| Stolen password | **Two-factor codes** (TOTP, RFC 6238) from any authenticator app. A code can't be used twice. 5 wrong codes and you start over. **10 one-time recovery codes**. Optional "don't ask again on this device" for 30 days. | `src/Security/Totp.php`, `RecoveryCodes.php`, `TrustedDevices.php` |
| Stolen session | New session ID at sign-in and every 10 minutes; signed out after 20 minutes idle or 12 hours total. Cookies are `HttpOnly`, `SameSite=Lax`, and `Secure` on HTTPS. Sessions are stored in the database, so **Devices** can sign out any other device instantly. Changing your password signs out everything else. | `src/Auth/SessionGuard.php`, `public/devices.php` |
| Secrets in the database | The 2FA secret is encrypted with **AES-256-GCM**. Recovery codes are stored only as **HMAC-SHA256** hashes. The key lives in `storage/app.key` (created on first run, never committed) or the `LUNAS_APP_KEY` environment variable. | `src/Security/Crypto.php` |
| Forged requests (CSRF) | A secret token in every form, plus a check that the request's `Origin` is this site. | `src/Security/Csrf.php` |
| XSS / clickjacking | Every value escaped on output, a strict **Content-Security-Policy** (no inline scripts), and `frame-ancestors 'none'`. | `src/App.php`, `templates/` |
| SQL injection | Only prepared statements, with emulation off. | `src/Database.php` |
| Not noticing an attack | A **security log** the user can read (sign-ins, failures, new devices, 2FA changes), and a "new device signed in" notice. | `src/SecurityLog.php`, `public/security.php` |

## Screenshots

| | |
|---|---|
| ![Refused](docs/screenshots/02-register-weak-password-refused.png) `passwordpassword` is refused (one piece repeated) | ![Meter](docs/screenshots/03-register-length-meter.png) A passphrase: no symbols needed, just length |
| ![Wait](docs/screenshots/04-wait-after-failed-attempts.png) 3 wrong passwords → wait 2 s, then 4 s, 8 s… | ![Dashboard](docs/screenshots/05-dashboard.png) Home: appointments, security checklist, new-device notices |
| ![QR](docs/screenshots/06-two-factor-qr.png) Turning on two-factor: scan the QR code | ![Codes](docs/screenshots/07-recovery-codes.png) 10 recovery codes, shown once |
| ![Code](docs/screenshots/08-sign-in-code-prompt.png) Sign-in asks for the 6-digit code | ![Devices](docs/screenshots/09-devices-and-sessions.png) Every signed-in device, each with **Sign out** |
| ![Log](docs/screenshots/10-security-log.png) Security log: note the automatic bcrypt → Argon2id upgrade | ![Sign in](docs/screenshots/01-sign-in.png) Sign-in page |

## Run it on XAMPP

1. Put the repository in `C:\xampp\htdocs\` so this folder is `C:\xampp\htdocs\Web-System\01-secure-login-system\`.
2. Start **Apache** and **MySQL**.
3. phpMyAdmin → **Import** → `database.sql` → **Go**. This creates `lunas_portal_db`. Re-import any time to reset.
4. Open http://localhost/Web-System/01-secure-login-system/
5. Sign in with the demo account: **`maria@example.com`** / **`sunny jeepney mango`**, or create your own.

To try two-factor, install Google Authenticator, Microsoft Authenticator, Authy or 2FAS on your phone, then go to **Two-factor** → scan → type the code.

Settings (database, time limits) are in `config/app.php`. The XAMPP default is `root` with no password.

**Without XAMPP** (PHP 8 + MySQL/MariaDB):
```bash
mysql -u root < database.sql
php -S 127.0.0.1:8001 -t public        # serve ONLY the public/ folder
```

> Only `public/` is meant to be reachable from the web. Under Apache, the `.htaccess` files in `config/`, `src/`, `templates/`, `resources/` and `storage/` block the rest. On a real server, make `public/` the document root.

## How it's built

```
01-secure-login-system/
├── public/          the only web-facing folder: one small PHP file per page + assets/
├── src/             classes (namespace Lunas\), loaded by a small autoloader
│   ├── App.php              wires everything together, sends the security headers
│   ├── Auth/                AuthService (sign-in steps), SessionGuard (sessions)
│   └── Security/            PasswordPolicy, PasswordHasher, Throttle, Totp, Crypto,
│                            RecoveryCodes, TrustedDevices, Csrf
├── templates/       HTML for each page (escaped output, no inline JS/CSS)
├── config/app.php   all settings in one place
├── resources/       common-passwords.txt (from the zxcvbn project, MIT licence)
├── storage/         app.key (created automatically, git-ignored)
└── database.sql     tables + the demo user
```

Requirements: PHP 8.0+ with `pdo_mysql`, `openssl` and `mbstring` (all on by default in XAMPP). If PHP was built without Argon2, it falls back to bcrypt (cost 12) automatically.

## Demo data

The demo user's password is stored as an **old bcrypt hash** on purpose. Sign in once and the **Security** page shows the hash being upgraded to Argon2id: the "Password hash upgraded" event. This is how a real site moves to a stronger algorithm without forcing everyone to reset.
