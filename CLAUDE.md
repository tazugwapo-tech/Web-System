# CLAUDE.md — project memory

Three finals activities for an Information Assurance & Security course, all themed on **LunasCare**, a fictional clinic.
Plain **PHP 8.0+ + MySQL/MariaDB**, made to run on **XAMPP** (Windows). No frameworks, no Composer, no CDNs. Avoid PHP 8.1+ features (`never`, enums, readonly) so older XAMPP still works.

| Folder | Database | Style | Notes |
|---|---|---|---|
| `01-secure-login-system/` | `lunas_portal_db` | OOP, namespace `Lunas\`, autoloader in `src/bootstrap.php` | Only `public/` is web-facing. Argon2id, NIST 800-63B-4 policy, backoff throttle, TOTP + recovery codes + trusted devices, DB-backed sessions, `security_events` log |
| `02-role-based-dashboard/` | `lunas_clinic_db` | Front controller `index.php?r=…`, route table `app/routes.php` | users → user_roles → roles → role_permissions → permissions; deny by default; SoD; privacy wall; `audit_log` |
| `03-access-control-bug-hunt/vulnerable/` | `lunas_hunt_vulnerable` | Procedural pages + `app/` helpers | **8 intentional bugs — keep them** |
| `03-access-control-bug-hunt/fixed/` | `lunas_hunt_fixed` | same | the same app with the 8 fixes |

## ⚠ Never fix `03-access-control-bug-hunt/vulnerable/`

Its bugs are the point of the activity. They are marked `⚠ BUG-0X` and match `✅ FIX BUG-0X` in `fixed/` and the sections of `BUG-REPORT.md`.
Change shared behavior in `fixed/` first, then copy the same change into `vulnerable/` without touching the bug lines. After any change to either build:

```bash
cd 03-access-control-bug-hunt
git diff --no-index --no-color vulnerable fixed > fixes.diff     # exits 1 when files differ; that's expected
php tools/exploit-check.php http://127.0.0.1:8003                 # must end with PASS (8/8 worked, 8/8 blocked)
```

If line numbers of a bug move, update the "Location" rows in `BUG-REPORT.md`. Visit #3 in `database.sql` is seeded a few hours after import (needed for BUG-07).

## Conventions

- Each project is self-contained: its own helpers, assets and `database.sql`. Shared code is copied, not linked.
- **SQL:** prepared statements only, emulated prepares off. Never put input into SQL text. Dynamic column names only from a fixed allow-list in code.
- **Output:** escape every value (`e()`). No inline `<script>`, `onclick=` or `style=` — the CSP blocks them. JS and CSS live in each project's `assets/`.
- **Forms:** every form prints the CSRF field and every POST checks it. Field names: `_csrf` (01), `csrf` (02), `_token` (03).
- **Input:** read through the helpers (they turn arrays into `''`). Passwords are never trimmed.
- **Time:** `Asia/Manila` in PHP; each DB connection runs `SET time_zone = '+08:00'`; each `database.sql` too. Seed dates are relative to `NOW()`/`CURDATE()`.
- **Passwords:** Argon2id `['memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1]`; 15+ characters, no composition rules; never store or log plain passwords.
- **02:** check permissions with `can($user, 'code')`, never role names. Every route lists its permission in `app/routes.php`; object-level checks (ownership) live in the controllers; someone else's record = 404 + `access_denied` audit row.
- **03 fixed:** roles come from the database on every request (`current_user()`); ownership goes in the SQL `WHERE`; someone else's record returns the same 404 as a missing one.
- **Private folders** (`01/config|src|templates|resources|storage`, `02/app`, `03/*/app`, `03/fixed/storage`) have `.htaccess` with `Require all denied`. For `php -S`, use `-t public` (01) or the `tools/dev-router.php` scripts (02, 03).
- `01-secure-login-system/storage/app.key` is generated on first run and git-ignored. Never commit it.

## Run locally (without XAMPP)

```bash
for f in */database.sql; do mysql -u root < "$f"; done
php -S 127.0.0.1:8001 -t 01-secure-login-system/public
(cd 02-role-based-dashboard && php -S 127.0.0.1:8002 -t . tools/dev-router.php)
(cd 03-access-control-bug-hunt && php -S 127.0.0.1:8003 -t . tools/dev-router.php)   # then /vulnerable/ and /fixed/
```

## Demo accounts

- 01: `maria@example.com` / `sunny jeepney mango` (seeded as bcrypt on purpose: upgraded to Argon2id at first sign-in)
- 02 (all `malinis na kamay`): `admin@`, `dr.villanueva@`, `dr.tan@`, `nurse.ramirez@` (Nurse + Patient), `maria@`, `pedro@`, `ana@` — all `@lunascare.test`
- 03 (all `kape at pandesal`): `kiko@` (attacker), `lea@` (victim), `nonoy@`, `dr.villanueva@`, `dr.tan@`, `dr.cruz@`, `admin@` — all `@lunasbook.test`
