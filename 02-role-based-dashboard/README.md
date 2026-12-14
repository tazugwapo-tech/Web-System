# Role-Based Dashboard — LunasCare Clinic

> Finals activity · PHP 8 + MySQL · runs on XAMPP

The staff and patient dashboard of **LunasCare**, a fictional clinic. Four roles share one system, and each person sees only what their job needs:

| Role | Can do | Can't do |
|---|---|---|
| **Patient** | Book and cancel their own visits (until 24 h before); read their own records; see **who opened their record** | See anyone else's data |
| **Nurse** | See the whole day's schedule, check patients in, record vital signs | Read diagnoses or prescriptions |
| **Doctor** | See visits booked with them, write diagnosis and prescription, read the history of patients they treat | Open other doctors' patients |
| **Administrator** | Create accounts, assign roles, edit the permission matrix, read the audit log, see the schedule | Read any medical note (privacy wall), or also be a Doctor (separation of duties) |

A person can have **several roles**. Joy is a nurse *and* a patient of the clinic, and her permissions are the union of both.

## How the access control works

**1. Permissions, not role names.** Code never asks "is this an admin?". It asks "can this user do `users.manage`?" Roles are bundles of permissions stored in the database (`users → user_roles → roles → role_permissions → permissions`), so the matrix can change without touching code.

**2. One front controller, deny by default.** Every request enters through `index.php?r=…` and is checked against one route table (`app/routes.php`) **before** any page code runs:

| Request | Result |
|---|---|
| Route not in the table | **404**, even if a function with that name exists |
| Wrong method (GET on a POST-only action) | **405** |
| Any POST | **CSRF token checked** centrally, no exceptions |
| Not signed in | Sent to the sign-in page |
| Missing permission | **403**, written to the audit log |
| Temporary password not changed yet | Only the profile page is allowed |

**3. Object-level checks inside each page.** Having `appointment.view_own` lets you open *an* appointment page, but the SQL still checks `patient_id = you`. Someone else's record gets **404** (the same as a missing one) and is logged as `ACCESS DENIED`.

**4. Rules that can't be switched off from the matrix**
- **Privacy wall:** the Administrator role can never be given `consultation.write`, `records.view_patient`, `vitals.record` or `records.view_own`. Health data is *sensitive personal information* under the Data Privacy Act (RA 10173).
- **No lock-out:** the Administrator always keeps `users.manage`, `roles.manage` and `audit.view`, and an admin can't remove their own roles or switch themselves off.
- **Separation of duties:** nobody can be both Administrator and Doctor (`ROLE_CONFLICTS` in `app/config.php`). Otherwise an admin could create patients' medical records *and* control the audit trail.

**5. Changes apply on the next click.** Permissions are read from the database on every request, never cached in the session. Switching an account off (or resetting its password) signs it out on its next click.

**6. Accountability.** Every sign-in, denied attempt, role change and **every opening of a medical record** is logged. Patients see their own "who opened my record" list; admins read the full log.

## Screenshots

| | |
|---|---|
| ![Patient](docs/screenshots/02-patient-home.png) Patient: next visit, **who opened my record**, own permissions | ![Nurse](docs/screenshots/03-nurse-who-is-also-a-patient.png) Joy has two roles: clinic widgets **and** her own visits |
| ![Doctor](docs/screenshots/04-doctor-visit.png) Doctor: vitals from the nurse, writes diagnosis and prescription | ![Admin](docs/screenshots/05-admin-sees-no-medical-notes.png) Admin opens the same kind of page: **clinical details hidden** |
| ![Matrix](docs/screenshots/06-permission-matrix.png) Permission matrix: grey = locked, red = privacy wall | ![SoD](docs/screenshots/07-separation-of-duties.png) Making a doctor an admin is **refused** |
| ![404](docs/screenshots/08-patient-gets-403-and-404.png) A patient opening someone else's visit → **404** | ![Audit](docs/screenshots/09-audit-log.png) Audit log: denied attempts and record views |

## Run it on XAMPP

1. Put the repository in `C:\xampp\htdocs\` so this folder is `C:\xampp\htdocs\Web-System\02-role-based-dashboard\`.
2. Start **Apache** and **MySQL**.
3. phpMyAdmin → **Import** → `database.sql` → **Go**. This creates `lunas_clinic_db`. Appointment dates are relative to the moment you import, so there is always a "today". Re-import to reset.
4. Open http://localhost/Web-System/02-role-based-dashboard/

**Demo accounts** (passphrase for all: **`malinis na kamay`**, and the sign-in page has buttons that fill it in):

| Email | Role(s) |
|---|---|
| admin@lunascare.test | Administrator (Carmen Dela Rosa) |
| dr.villanueva@lunascare.test | Doctor |
| dr.tan@lunascare.test | Doctor |
| nurse.ramirez@lunascare.test | Nurse **+** Patient (Joy Ramirez) |
| maria@lunascare.test | Patient |
| pedro@lunascare.test, ana@lunascare.test | Patients |

**Try this:** sign in as Maria and open `index.php?r=admin/users` (403), then `index.php?r=appointments/show&id=2` (Pedro's visit: 404). Sign in as the admin and look at the audit log: both attempts are there.

**Without XAMPP** (PHP 8 + MySQL/MariaDB):
```bash
mysql -u root < database.sql
php -S 127.0.0.1:8002 -t . tools/dev-router.php     # run inside this folder; the router blocks app/ like .htaccess does
```

Settings are in `app/config.php`. The XAMPP default is `root` with no password.

## How it's built

```
02-role-based-dashboard/
├── index.php            front controller: route → method → CSRF → sign-in → permission → page
├── app/                 (.htaccess: Require all denied)
│   ├── routes.php       THE list of pages and the permission each needs
│   ├── config.php       settings, clinic hours, role conflicts
│   ├── lib/             db, http (escaping, CSRF), auth (sessions, lockout), rbac (can(), ownership), audit
│   ├── controllers/     appointments, clinical (vitals, consultations, records), admin, profile
│   └── views/           HTML templates
├── assets/              app.css, app.js (no inline JS/CSS — strict Content-Security-Policy)
└── database.sql         roles, 15 permissions, users, appointments, vitals, consultations, audit log
```

Security basics: Argon2id password hashes, 15+ character passphrases, 5 wrong passwords → account locked for 15 minutes, new session ID at sign-in, 30-minute idle timeout and a 10-hour maximum (one clinic shift), prepared statements, escaped output, CSRF tokens on every form, and a strict CSP.
