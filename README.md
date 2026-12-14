# Web-System — Finals: Information Assurance & Security

Three finals activities built around **LunasCare**, a fictional clinic. Each is a separate PHP 8 + MySQL project that runs on **XAMPP**: no frameworks, no Composer, nothing downloaded from CDNs.

| # | Activity | What it shows | Open it |
|---|---|---|---|
| 1 | [**Secure Login System**](01-secure-login-system) | Patient portal sign-in: NIST SP 800-63B-4 password rules, Argon2id, exponential backoff, two-factor codes with recovery codes and trusted devices, revocable sessions, security log | [README](01-secure-login-system/README.md) · [Q&A](01-secure-login-system/DEFENSE-QA.md) |
| 2 | [**Role-Based Dashboard**](02-role-based-dashboard) | Clinic dashboard for patients, nurses, doctors and administrators: permission-based RBAC, multiple roles per person, deny-by-default router, separation of duties, privacy wall, "who opened my record" | [README](02-role-based-dashboard/README.md) · [Q&A](02-role-based-dashboard/DEFENSE-QA.md) |
| 3 | [**Access Control Bug Hunt**](03-access-control-bug-hunt) | A clinic booking app with **8 planted access-control bugs** (`vulnerable/`), the same app with all 8 fixed (`fixed/`), a findings report with CVSS 3.1 scores, and a script that proves each fix | [Report](03-access-control-bug-hunt/BUG-REPORT.md) · [README](03-access-control-bug-hunt/README.md) · [Q&A](03-access-control-bug-hunt/DEFENSE-QA.md) |

Links for the submission form:
- https://github.com/tazugwapo-tech/Web-System/tree/main/01-secure-login-system
- https://github.com/tazugwapo-tech/Web-System/tree/main/02-role-based-dashboard
- https://github.com/tazugwapo-tech/Web-System/tree/main/03-access-control-bug-hunt

## Quick start (XAMPP on Windows)

1. Clone or download this repository into `C:\xampp\htdocs\`, so you have `C:\xampp\htdocs\Web-System\`.
   ```bat
   cd C:\xampp\htdocs
   git clone https://github.com/tazugwapo-tech/Web-System.git
   ```
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. In phpMyAdmin (http://localhost/phpmyadmin), **Import** each project's `database.sql`:

   | File | Creates |
   |---|---|
   | `01-secure-login-system/database.sql` | `lunas_portal_db` |
   | `02-role-based-dashboard/database.sql` | `lunas_clinic_db` |
   | `03-access-control-bug-hunt/database.sql` | `lunas_hunt_vulnerable` and `lunas_hunt_fixed` |

4. Open:
   - http://localhost/Web-System/01-secure-login-system/
   - http://localhost/Web-System/02-role-based-dashboard/
   - http://localhost/Web-System/03-access-control-bug-hunt/vulnerable/ and `…/fixed/`

Re-importing a `database.sql` resets that project's demo data. Each project's settings (MySQL user and password) are in its own config file; the XAMPP default is `root` with no password.

## Demo accounts

| Project | Email | Password |
|---|---|---|
| 1 · Secure Login | maria@example.com | `sunny jeepney mango` |
| 2 · Dashboard | admin@lunascare.test · dr.villanueva@lunascare.test · nurse.ramirez@lunascare.test · maria@lunascare.test | `malinis na kamay` |
| 3 · Bug Hunt | kiko@lunasbook.test (attacker) · lea@lunasbook.test (victim) · dr.tan@… · dr.cruz@… · admin@lunasbook.test | `kape at pandesal` |

The sign-in pages of projects 2 and 3 have buttons that fill these in.

## Shared rules (all three projects)

- **SQL:** prepared statements only (`PDO`, emulation off). No user input ever goes into SQL text.
- **Output:** every value is escaped. No inline `<script>`, `onclick=` or `style=`, because a strict Content-Security-Policy blocks them.
- **Forms:** CSRF token on every form, checked on every POST. Sign-out is a POST.
- **Passwords:** Argon2id (19 MiB, 2 passes, 1 thread — the OWASP baseline). Passphrases of 15+ characters, no "must have a symbol" rules (NIST SP 800-63B-4).
- **Time:** Asia/Manila everywhere (PHP, and `SET time_zone = '+08:00'` in MySQL).
- **Data:** every person, record and lab result is invented. `.test` and `example.com` addresses can't receive email.

> ⚠ `03-access-control-bug-hunt/vulnerable/` is insecure **on purpose**. Run it only on your own computer.

## Requirements

PHP 8.0+ (XAMPP 8.x is fine) with `pdo_mysql`, `mbstring` and `openssl`, plus `curl` for the bug-hunt exploit check. All of these are on by default in XAMPP. MySQL 5.7+ or MariaDB 10.4+.
