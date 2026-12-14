# Access Control Bug Hunt — Findings Report

| | |
|---|---|
| **Target** | LunasCare Booking, a clinic appointment portal (fictional) — the `vulnerable/` build |
| **Prepared by** | __________________ |
| **Date** | December 2026 |
| **Activity** | Finals · Access Control Bug Hunt |
| **Result** | **8 access-control bugs** found: 1 Critical, 4 High, 3 Medium. All 8 are fixed in `fixed/` and re-tested with `tools/exploit-check.php`: 8/8 attacks work on `vulnerable/`, 8/8 are blocked on `fixed/`. |

---

## 1. Summary of findings

| ID | Finding | Where | Severity · CVSS 3.1 | Weakness | Status |
|---|---|---|---|---|---|
| [BUG-01](#bug-01--the-details-api-shows-any-patients-visit) | The Details API shows any patient's visit | `api/appointment.php` | Medium · 6.5 | CWE-639, CWE-359 | Fixed |
| [BUG-02](#bug-02--lab-result-pdfs-sit-in-a-public-folder-with-guessable-names) | Lab-result PDFs sit in a public folder with guessable names | `lab-results.php`, `uploads/` | High · 7.5 | CWE-552, CWE-425 | Fixed |
| [BUG-03](#bug-03--sign-up-lets-the-visitor-choose-their-own-role) | Sign-up lets the visitor choose their own role | `register.php` | **Critical · 9.8** | CWE-915, CWE-269 | Fixed |
| [BUG-04](#bug-04--any-doctor-can-read-and-rewrite-another-doctors-consultation) | Any doctor can read and rewrite another doctor's consultation | `doctor/consult.php` | High · 8.1 | CWE-639, CWE-863 | Fixed |
| [BUG-05](#bug-05--a-leftover-debug-parameter-signs-you-in-as-anyone) | A leftover debug parameter signs you in as anyone | `app/auth.php` | High · 8.8 | CWE-489, CWE-284 | Fixed |
| [BUG-06](#bug-06--account-changes-are-authorized-by-the-referer-header) | Account changes are authorized by the Referer header | `admin/update-user.php` | High · 8.8 | CWE-293 | Fixed |
| [BUG-07](#bug-07--the-24-hour-cancellation-rule-exists-only-in-javascript) | The 24-hour cancellation rule exists only in JavaScript | `cancel.php`, `assets/app.js` | Medium · 5.4 | CWE-602 | Fixed |
| [BUG-08](#bug-08--a-demoted-or-switched-off-account-keeps-its-old-access) | A demoted or switched-off account keeps its old access | `app/auth.php` | Medium · 6.8 | CWE-863, CWE-613 | Fixed |

All eight are **OWASP Top 10:2025 A01 — Broken Access Control**, which is still #1 in the 2025 edition. Some also touch other categories: BUG-05 is a debug feature left switched on (A02:2025 Security Misconfiguration), and BUG-07 is a business rule enforced in the wrong place (A06:2025 Insecure Design).

> **About BUG-01's score.** CVSS gives it "only" Medium because the attacker needs an account and can read but not change anything. It still exposes **health information**, which the Data Privacy Act of 2012 (RA 10173) treats as *sensitive personal information*. Severity is not the same as priority: in a real clinic BUG-01 would be fixed first, together with BUG-02.

---

## 2. Scope and method

**In scope:** every page, form, API call and stored file of `vulnerable/` (PHP + MySQL on XAMPP), database `lunas_hunt_vulnerable`.

**Test accounts** (password for all: `kape at pandesal`)

| Account | Role | Used as |
|---|---|---|
| kiko@lunasbook.test | Patient (user #5): owns visits #2, #3, #4 and lab result #2 | **Attacker** |
| lea@lunasbook.test | Patient (user #6): owns visits #1, #5 and lab results #1, #4 | **Victim** |
| dr.tan@lunasbook.test | Doctor (user #3) | Attacker for BUG-04 |
| dr.cruz@lunasbook.test | Doctor (user #4), demoted during the test | Insider for BUG-08 |
| dr.villanueva@lunasbook.test | Doctor (user #2): Lea's doctor | Reference |
| admin@lunasbook.test | Administrator (user #1) | Reference / target |

**Method.** First I wrote down who *should* be able to do what (section 3). Then I attacked every page and request as the patient Kiko, as a doctor, and as a stranger with no account, using six techniques:

1. **Change the ID.** Change `?id=` in pages *and* in the API calls the pages make in the background (DevTools → Network).
2. **Open files directly.** Open file links, then change their names.
3. **Edit the form.** Change hidden fields and add extra ones (DevTools → Elements).
4. **Look for hidden switches.** Try developer-style parameters like `debug`, `test`, `as`, `view_as`.
5. **Skip the browser's rules.** Send the request without the page, re-enable disabled buttons, and write my own headers (DevTools → Console, `curl`).
6. **Change roles mid-session.** While a user is signed in, change their role or switch them off from the admin page, then keep using the old session.

These follow the OWASP Web Security Testing Guide (WSTG): bypassing the authorization schema (WSTG-ATHZ-02), privilege escalation (WSTG-ATHZ-03), insecure direct object references (WSTG-ATHZ-04), forged requests and hidden debug features (WSTG-BUSL-02), and mass assignment (WSTG-INJT-20).
**Tools:** Chrome DevTools (Elements, Network, Console), `curl`, and `tools/exploit-check.php`, which repeats all eight attacks automatically.

**Not covered here** (they are not access-control bugs, and each is handled in another activity or noted for a real deployment):
- Login throttling, two-factor sign-in and the full password blocklist: see Activity 1, the Secure Login System. Here sign-up only requires 15+ characters that are not one piece repeated.
- Sign-up says when an email is already registered. A real clinic would send a confirmation email instead, so it doesn't reveal which emails have accounts.
- An audit log of denied attempts: see Activity 2, the Role-Based Dashboard.
- HTTPS: on a real server the session cookie is marked `Secure` automatically when HTTPS is on.

---

## 3. Access matrix — expected vs. what the vulnerable build allowed

✅ allowed · ❌ must be blocked · **🔴 = the vulnerable build allowed it (bug)**

| Page / action | Not signed in | Patient | Doctor | Admin |
|---|---|---|---|---|
| `api/appointment.php?id=` — own visit | ❌ | ✅ | ✅ (visits booked with them) | ❌ |
| `api/appointment.php?id=` — someone else's visit | ❌ | ❌ 🔴 BUG-01 | ❌ 🔴 BUG-01 | ❌ 🔴 BUG-01 |
| Lab-result PDF — own | ❌ | ✅ | ❌ | ❌ |
| Lab-result PDF — someone else's | ❌ 🔴 BUG-02 | ❌ 🔴 BUG-02 | ❌ 🔴 BUG-02 | ❌ 🔴 BUG-02 |
| `register.php` — create a patient account | ✅ | — | — | — |
| `register.php` — create a doctor or admin account | ❌ 🔴 BUG-03 | — | — | — |
| `doctor/consult.php` — visit booked with you | ❌ | ❌ | ✅ | ❌ |
| `doctor/consult.php` — another doctor's visit (read / write) | ❌ | ❌ | ❌ 🔴 BUG-04 | ❌ |
| Any page with `?view_as=<id>` — become another user | ❌ | ❌ 🔴 BUG-05 | ❌ 🔴 BUG-05 | ❌ 🔴 BUG-05 |
| `admin/update-user.php` — change roles, switch accounts off | ❌ | ❌ 🔴 BUG-06 | ❌ 🔴 BUG-06 | ✅ |
| `cancel.php` — own visit, more than 24 h away | ❌ | ✅ | ❌ | ❌ |
| `cancel.php` — own visit, less than 24 h away | ❌ | ❌ 🔴 BUG-07 | ❌ | ❌ |
| Old session after the admin demotes or switches off the account | ❌ | ❌ 🔴 BUG-08 | ❌ 🔴 BUG-08 | ❌ 🔴 BUG-08 |

Pages that were already correct in the vulnerable build: `appointments.php`, `lab-results.php` (the list itself), `book.php`, `doctor/schedule.php` and `admin/users.php` all filter by the signed-in user or check the role.
The bugs are in what those pages *link to* or *rely on*. That is the main lesson of this hunt: **every request has to check access on its own.** One correct page doesn't protect the API, file or handler behind it.

---

## 4. Findings

### BUG-01 — The Details API shows any patient's visit

| | |
|---|---|
| **Severity** | Medium · **6.5** · `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N` |
| **Weakness** | CWE-639 Authorization Bypass Through User-Controlled Key · CWE-359 Exposure of Private Personal Information · OWASP API1:2023 (object level) and API3:2023 (property level) |
| **Location** | `vulnerable/api/appointment.php`, lines 11–19 (the query has `WHERE a.id = ?` only) |

**What happens.** *My appointments* lists only Kiko's own visits, which is correct. But the **Details** button loads each visit from a JSON API in the background, and that API looks the visit up by its id alone. It never asks whose visit it is. It also sends more than the panel shows: the patient's birth date and mobile number.

**Steps to reproduce**
1. Sign in as `kiko@lunasbook.test`, open **My appointments** and click **Details** on any visit.
2. In DevTools → **Network** you can see the call: `api/appointment.php?id=2`.
3. Open `api/appointment.php?id=1` in the address bar.
4. **Result:** JSON with **Lea Bautista**'s name, birth date and mobile number, her diagnosis (*Type 2 diabetes mellitus*) and her prescription. Counting `id=1, 2, 3…` downloads every visit in the clinic.

**Impact.** Any account, including one created a minute ago through sign-up, can read every patient's diagnoses and prescriptions. Under RA 10173 that is a breach of sensitive personal information.

**Root cause.** The authorization check was written in the page (`appointments.php` filters by `patient_id`) but not in the API the page calls. The browser only ever *asks* for your own ids, but nothing *stops* it from asking for others.

**Fix** — `fixed/api/appointment.php`: whose visit it is becomes part of the query, and only the fields the panel needs are returned.
```php
$ownerColumn = ['patient' => 'a.patient_id', 'doctor' => 'a.doctor_id'][$user['role']] ?? null;   // fixed list, never user input
if ($ownerColumn === null) {
    json_out(404, ['error' => 'Appointment not found.']);      // admins manage accounts, not medical records
}
$visit = one("SELECT a.id, a.scheduled_at, a.status, a.reason, d.full_name AS doctor, c.diagnosis, c.prescription, c.notes
              FROM appointments a JOIN users d ON d.id = a.doctor_id
              LEFT JOIN consultations c ON c.appointment_id = a.id
              WHERE a.id = ? AND $ownerColumn = ?", [$id, $user['id']]);
```
**Re-test:** `api/appointment.php?id=1` as Kiko → **404** `{"error": "Appointment not found."}`, the same answer as for an id that doesn't exist, so it doesn't even confirm that visit #1 exists.

---

### BUG-02 — Lab-result PDFs sit in a public folder with guessable names

| | |
|---|---|
| **Severity** | High · **7.5** · `CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N` |
| **Weakness** | CWE-552 Files or Directories Accessible to External Parties · CWE-425 Direct Request ('Forced Browsing') |
| **Location** | `vulnerable/lab-results.php`, lines 20–21, and the files in `vulnerable/uploads/lab-results/` |

**What happens.** The *Lab results* page lists only your own results, but each **Open PDF** link points straight at a file in a public folder: `uploads/lab-results/LAB-2026-0002.pdf`. The web server sends static files to anyone who asks; PHP (and its login check) is never involved. The names are a counter, so the next file is one guess away.

**Steps to reproduce**
1. Sign in as Kiko → **Lab results** → **Open PDF**. The address is `…/uploads/lab-results/LAB-2026-0002.pdf`.
2. Change `0002` to `0001`.
3. **Result:** Lea's *HbA1c and fasting blood sugar* result opens.
4. Copy the address into a private window, where nobody is signed in: it still opens. On XAMPP, opening `…/uploads/lab-results/` may even show a list of every file, because Apache's directory listing is on by default.

**Impact.** Anyone on the internet, with no account at all, can download every patient's lab results by counting.

**Root cause.** Two mistakes together. Private files were stored inside the public web folder, where access control doesn't apply. And they got predictable names. A random name alone would *not* be a fix: links leak (browser history, forwarded emails), and a secret URL is not an access check.

**Fix**
- The PDFs moved to `fixed/storage/lab-results/` under random names, and `storage/.htaccess` (`Require all denied`) stops Apache from serving that folder. `tools/dev-router.php` does the same for `php -S`.
- The only way to get a PDF is the new `fixed/lab-result.php`, which checks the owner first:
```php
$user = require_role('patient');
$lab = one('SELECT id, file_name FROM lab_results WHERE id = ? AND patient_id = ?', [id_from($_GET), $user['id']]);
if (!$lab || !is_file($path)) {
    deny(404);
}
readfile($path);   // sent with Content-Type: application/pdf and Cache-Control: private, no-store
```
**Re-test:** `uploads/lab-results/LAB-2026-0001.pdf` → **404** (the folder is gone). Opening the real file `storage/lab-results/7deb…a2db.pdf` directly → **403**. `lab-result.php?id=1` as Kiko → **404**. As Lea → her PDF.

---

### BUG-03 — Sign-up lets the visitor choose their own role

| | |
|---|---|
| **Severity** | **Critical · 9.8** · `CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H` |
| **Weakness** | CWE-915 Improperly Controlled Modification of Dynamically-Determined Object Attributes ("mass assignment") · CWE-269 Improper Privilege Management |
| **Location** | `vulnerable/register.php`, line 19 (`$role = post('role', 20) ?: 'patient';`) and line 62 (the hidden field) |

**What happens.** The sign-up form contains `<input type="hidden" name="role" value="patient">` and the server saves whatever role arrives.

**Steps to reproduce**
1. Without signing in, open **Create an account**.
2. DevTools → **Elements** → find `name="role"` and change `patient` to `admin`. (The field is hidden, but it can still be edited.)
3. Fill in the form and submit, then sign in with the new account.
4. **Result:** the new account is an **Administrator**: the *Accounts* page opens, and it can change anyone's role or switch any account off. `role=doctor` works too, and gives access to patients' records.

**Impact.** A stranger with no account becomes the administrator in one request. That means full control of every account (confidentiality, integrity and availability all High), hence 9.8.

**Root cause.** The server let the client decide a security-relevant value. "Hidden" only means *not displayed*. Every field in a request can be edited.

**Fix** — `fixed/register.php`: the role is decided by the server, and the hidden field is removed.
```php
$role = 'patient';   // sign-up always makes a patient; staff roles are given by an administrator
```
**Re-test:** sign-up with `role=admin` added → the account is created as **Patient**.

---

### BUG-04 — Any doctor can read and rewrite another doctor's consultation

| | |
|---|---|
| **Severity** | High · **8.1** · `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N` |
| **Weakness** | CWE-639 Authorization Bypass Through User-Controlled Key · CWE-863 Incorrect Authorization |
| **Location** | `vulnerable/doctor/consult.php`, lines 7–12 (`require_role('doctor')`, then `WHERE a.id = ?` only) |

**What happens.** The page checks that you are *a doctor* (function level) but not that the visit is booked with *you* (object level).

**Steps to reproduce**
1. Sign in as `dr.tan@lunasbook.test`. **My schedule** shows only her own patients. That part is correct.
2. Open `doctor/consult.php?id=1`. Visit #1 is Lea's, with **Dr. Villanueva**.
3. **Result:** Dr. Tan sees Lea's diagnosis, prescription and advice, and the form saves. She can replace *Type 2 diabetes mellitus* and the Metformin prescription with anything. The record then shows her as the author.

**Impact.** Any doctor account, or anyone who takes over one, can read every patient's record and **falsify diagnoses and prescriptions**. A wrong prescription in a medical record is a patient-safety problem, not only a privacy one.

**Root cause.** A role check was treated as an ownership check. "Is a doctor" and "is *this patient's* doctor for *this visit*" are different questions.

**Fix** — `fixed/doctor/consult.php`, line 12:
```php
WHERE a.id = ? AND a.doctor_id = ?', [$id, $user['id']]
```
**Re-test:** Dr. Tan → `consult.php?id=1` → **404** for both GET and POST, and the diagnosis is unchanged. Her own visit, `consult.php?id=2`, still works.

---

### BUG-05 — A leftover debug parameter signs you in as anyone

| | |
|---|---|
| **Severity** | High · **8.8** · `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H` |
| **Weakness** | CWE-489 Active Debug Code · CWE-284 Improper Access Control · OWASP A02:2025 Security Misconfiguration |
| **Location** | `vulnerable/app/auth.php`, lines 60–68 (inside `current_user()`, so it runs on **every** page) |

**What happens.** During development someone added a shortcut to preview the site as another user: `?view_as=<user id>`. It was never removed, and it only checks that *somebody* is signed in.

**Steps to reproduce**
1. Sign in as Kiko (patient).
2. Open `dashboard.php?view_as=1`.
3. **Result:** the page says *Hello, Rhea Gonzales*, and the menu shows **Accounts**: Kiko is now the administrator. `?view_as=6` makes him Lea, with her records and lab results.

**How to find it.** Hidden parameters don't show up in any form. Testers find them by guessing common names (`debug`, `test`, `as`, `impersonate`, `view_as`), by reading the page source and JavaScript, or with tools that try thousands of parameter names. WSTG-BUSL-02 lists "hidden debug features" as something to look for.

**Impact.** Any signed-in user becomes any other user, including the administrator.

**Root cause.** Debug code went to production, and it bypassed the normal sign-in. A real "act as user" support feature has to be admin-only, logged, visible to the user, and time-limited. This shortcut was none of those.

**Fix** — `fixed/app/auth.php`: the shortcut is deleted. `current_user()` now only reads the signed-in id from the session and loads that user from the database (see BUG-08). Nothing in a URL can change who you are.

**Re-test:** `dashboard.php?view_as=1` as Kiko → still Kiko's home page; `admin/users.php` → **403**.

---

### BUG-06 — Account changes are authorized by the Referer header

| | |
|---|---|
| **Severity** | High · **8.8** · `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H` |
| **Weakness** | CWE-293 Using Referer Field for Authentication · OWASP API5:2023 Broken Function Level Authorization |
| **Location** | `vulnerable/admin/update-user.php`, lines 5–10 |

**What happens.** The page that *shows* the account list (`admin/users.php`) correctly requires an administrator. The script that *saves* the changes reasons like this: "only the Accounts page links here, so if the request came from that page, it's an admin". It checks `$_SERVER['HTTP_REFERER']` instead of the user's role. The Referer header is written by the client, so it can say anything.

**Steps to reproduce** (no extra tools needed)
1. Sign in as Kiko and stay on the **Home** page.
2. DevTools → **Console**, paste:
   ```js
   fetch(new URL('admin/update-user.php', location.href), {
     method: 'POST',
     referrer: new URL('admin/users.php', location.href).href,   // the "proof"
     body: new URLSearchParams({ _token: document.querySelector('[name=_token]').value,
                                 user_id: 1, action: 'role', role: 'patient' })
   }).then(r => console.log(r.status, r.url));
   ```
   Or with curl: `curl -b "LUNAS_HUNT_VULN=<Kiko's session id>" -e "http://localhost/…/vulnerable/admin/users.php" -d "_token=<token>&user_id=1&action=role&role=patient" http://localhost/…/vulnerable/admin/update-user.php`
3. **Result:** the console prints `403 …/admin/users.php`. That 403 is only the Accounts page Kiko is sent back to *after* the save. The change itself went through: sign in as `admin@lunasbook.test` and you land on a patient's home page, because Rhea Gonzales is now a **Patient**. The same request can switch any account off (`action=toggle`), or make a second account of Kiko's an administrator.

**Impact.** Any signed-in user can take the administrator's rights away, lock out every doctor, or give themselves (through a second account) full control.

**Root cause.** The Referer header was used as a security check. It is useful for analytics. It is not proof of anything: the client controls it, privacy tools strip it, and `Referrer-Policy` changes it.

**Fix** — `fixed/admin/update-user.php`, line 7: the same check as the page that shows the form, with the role read from the database:
```php
$user = require_role('admin');
```
**Re-test:** the same request from Kiko → **403**, and the admin's role is unchanged. A real admin's changes still work, with or without a Referer header.

---

### BUG-07 — The 24-hour cancellation rule exists only in JavaScript

| | |
|---|---|
| **Severity** | Medium · **5.4** · `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:L` |
| **Weakness** | CWE-602 Client-Side Enforcement of Server-Side Security · OWASP A06:2025 Insecure Design |
| **Location** | `vulnerable/cancel.php`, line 16 (the check that should be there), and `vulnerable/assets/app.js`, lines 13–21 (the only place it exists) |

**What happens.** Clinic policy: patients may cancel online until 24 hours before the visit. After that they must call, so the doctor's hour can be given to someone else. `app.js` greys out the **Cancel** button for visits less than 24 hours away, but `cancel.php` never checks the time.

**Steps to reproduce**
1. Sign in as Kiko → **My appointments**. The visit a few hours from now shows a greyed-out **Cancel** button and "please call the clinic".
2. DevTools → **Elements** → select that button and delete its `disabled` attribute (or turn JavaScript off and reload).
3. Click **Cancel**.
4. **Result:** "Your visit … is cancelled".

**Impact.** Patients can cancel at the last minute without calling, and the doctor's hour is wasted. That is a small integrity and availability impact on the clinic's schedule, with no data exposed, hence Medium.

**Root cause.** A business rule was enforced only in the client. Anything the browser enforces, the user can switch off.

**Fix** — `fixed/cancel.php`, lines 16–20, plus `fixed/appointments.php` no longer prints a Cancel button the server would refuse. The JavaScript stays as a convenience only.
```php
if (strtotime($visit['scheduled_at']) - time() < CANCEL_HOURS * 3600) {
    flash('bad', 'Online cancellation closes 24 hours before the visit. Please call the clinic.');
    redirect('appointments.php');
}
```
**Re-test:** forcing the same POST → "Online cancellation closes 24 hours before the visit", and the visit stays **Booked**. Visits further away still cancel normally.

---

### BUG-08 — A demoted or switched-off account keeps its old access

| | |
|---|---|
| **Severity** | Medium · **6.8** · `CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:U/C:H/I:H/A:N` |
| **Weakness** | CWE-863 Incorrect Authorization · CWE-613 Insufficient Session Expiration |
| **Location** | `vulnerable/app/auth.php`: line 51 (role copied into the session at sign-in) and line 70 (`return $_SESSION['user'];`) |

**What happens.** At sign-in the user's role is copied into the session, and every later check reads it from there. When the administrator changes the role or switches the account off, only the database changes. The open session keeps the old role until the user signs out.

**Steps to reproduce** (two browsers, or one normal window and one private window)
1. **Window A:** sign in as `dr.cruz@lunasbook.test` → **My schedule** shows his patient Nonoy Ramos.
2. **Window B:** sign in as the admin → **Accounts** → set Dr. Mark Cruz to **Patient** (or click **Switch off**).
3. **Window A:** click **My schedule** again.
4. **Result:** still open, with the doctor menu and his patients' records. He can keep writing consultation notes for as long as he keeps the session alive.

**Impact.** Removing access does not remove access. A doctor who leaves the clinic, or an account the admin switches off because it was stolen, keeps working until it signs out. Scored AC:H because the attacker must already have been signed in when the change happened.

**Root cause.** Authorization data was cached in the session and treated as the source of truth.

**Fix** — `fixed/app/auth.php`: the session stores only *who* is signed in (`$_SESSION['user_id']`). `current_user()` loads the role and on/off status from the database on every request (one primary-key query). A switched-off account's session is ended immediately.
```php
$row = one('SELECT id, full_name, email, role, is_active FROM users WHERE id = ?', [$_SESSION['user_id']]);
if (!$row || !$row['is_active']) {
    $_SESSION = [];
    session_regenerate_id(true);
    return null;   // → "Your account was switched off" on the sign-in page
}
```
**Re-test:** Dr. Cruz demoted → his next click on **My schedule** is **403**, and the menu shows the patient pages. Switched off → his next click lands on the sign-in page.

---

## 5. How the severity scores were calculated

All scores use the **CVSS v3.1 base score** formula from the FIRST specification. Every finding has Scope = Unchanged (S:U), so:

```
ISS            = 1 − (1 − C) × (1 − I) × (1 − A)                 C/I/A:  High 0.56 · Low 0.22 · None 0
Impact         = 6.42 × ISS
Exploitability = 8.22 × AV × AC × PR × UI                        AV:N 0.85 · AC:L 0.77, AC:H 0.44
                                                                 PR:N 0.85, PR:L 0.62 · UI:N 0.85
Base score     = Roundup( min(Impact + Exploitability, 10) )     (0 if Impact ≤ 0)
Roundup        = round up to 1 decimal place  (e.g. 8.71 → 8.8, 8.70 → 8.7)
Rating         = 0.1–3.9 Low · 4.0–6.9 Medium · 7.0–8.9 High · 9.0–10.0 Critical
```

| ID | Vector (after `CVSS:3.1/`) | ISS | Impact | Exploitability | Base | Rating |
|---|---|---|---|---|---|---|
| BUG-01 | AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N | 0.5600 | 3.5952 | 2.8353 | **6.5** | Medium |
| BUG-02 | AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N | 0.5600 | 3.5952 | 3.8870 | **7.5** | High |
| BUG-03 | AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H | 0.9148 | 5.8731 | 3.8870 | **9.8** | Critical |
| BUG-04 | AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N | 0.8064 | 5.1771 | 2.8353 | **8.1** | High |
| BUG-05 | AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H | 0.9148 | 5.8731 | 2.8353 | **8.8** | High |
| BUG-06 | AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H | 0.9148 | 5.8731 | 2.8353 | **8.8** | High |
| BUG-07 | AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:L | 0.3916 | 2.5141 | 2.8353 | **5.4** | Medium |
| BUG-08 | AV:N/AC:H/PR:L/UI:N/S:U/C:H/I:H/A:N | 0.8064 | 5.1771 | 1.6201 | **6.8** | Medium |

**Worked example — BUG-03** (C:H, I:H, A:H, no account needed):
- ISS = 1 − (1 − 0.56)³ = 1 − 0.085184 = **0.914816**
- Impact = 6.42 × 0.914816 = **5.8731**
- Exploitability = 8.22 × 0.85 × 0.77 × 0.85 × 0.85 = **3.8870**
- Base = Roundup(5.8731 + 3.8870) = Roundup(9.7601) = **9.8 → Critical**

**Worked example — BUG-08** (needs an existing session at the moment of the change, so AC:H):
- ISS = 1 − (1 − 0.56)(1 − 0.56)(1 − 0) = 1 − 0.1936 = **0.8064**
- Impact = 6.42 × 0.8064 = **5.1771**
- Exploitability = 8.22 × 0.85 × 0.44 × 0.62 × 0.85 = **1.6201**
- Base = Roundup(6.7972) = **6.8 → Medium**

**Why these metric choices.** PR:N for BUG-02 and BUG-03 because they work with no account. PR:L for the rest, because they need any ordinary account, and sign-up is open to everyone. C:H when every patient's health data can be read. I:H when roles or medical records can be changed. A:H when accounts can be switched off or the admin locked out.

---

## 6. Root causes and how to prevent them

| Pattern | Bugs | Rule that prevents it |
|---|---|---|
| **Trusting what the client sends** | BUG-03 (hidden field), BUG-06 (Referer header), BUG-07 (disabled button) | The server decides. Hidden fields, headers, cookies and JavaScript checks are all under the user's control. |
| **Checking the role but not the owner** | BUG-01, BUG-04 | Put ownership in the SQL `WHERE` (`AND patient_id = ?`), and answer 404 for "not yours" as well as "not there". |
| **A side door without the check** | BUG-01 (API), BUG-02 (static files), BUG-06 (form handler) | Every request checks access on its own. A correct page doesn't protect the API, file or handler behind it. Private files go outside the public folder and are served by a script that checks. |
| **Leftover debug code** | BUG-05 | No debug shortcuts in code that ships. Search for them before release (`view_as`, `debug`, `test`). |
| **Stale authorization data** | BUG-08 | Keep only the user id in the session and load roles fresh from the database on every request. |

General rules used in the fixed build: **deny by default** (`require_login()` / `require_role()` at the top of every page), **least privilege** (admins don't see medical records), **minimum data** (the API returns only what the screen shows), and **re-test every fix** with the exploit script.

---

## 7. Verification

`tools/exploit-check.php` repeats all eight attacks against both builds. It resets both databases before each attack and then reads the database to see whether the attack really changed something. Output on this build:

```
  Bug     Attack                                               vulnerable/    fixed/
  ------------------------------------------------------------------------------------------
  BUG-01  Kiko reads Lea's diagnosis through the JSON API      EXPLOITED      blocked
  BUG-02  Lea's lab-result PDF downloads without her login     EXPLOITED      blocked
  BUG-03  A stranger signs up with role=admin                  EXPLOITED      blocked
  BUG-04  Dr. Tan rewrites Dr. Villanueva's diagnosis          EXPLOITED      blocked
  BUG-05  Kiko adds ?view_as=1 and becomes the admin           EXPLOITED      blocked
  BUG-06  Kiko sends a fake Referer and demotes the admin      EXPLOITED      blocked
  BUG-07  Kiko cancels a visit that is less than 24 h away     EXPLOITED      blocked
  BUG-08  Dr. Cruz keeps doctor access after being demoted     EXPLOITED      blocked

  vulnerable/: 8/8 attacks worked   fixed/: 8/8 attacks blocked   =>  PASS
```

I also re-tested **normal use** in both builds, so that no fix broke a legitimate feature: signing in with each role, booking (and refusing Sundays and taken hours), cancelling a visit more than 24 hours away, opening your own lab PDF, a doctor saving notes for their own visit, and an administrator changing roles. `fixes.diff` lists every line that changed between the two builds.

---

## References

- OWASP Top 10:2025 — https://owasp.org/Top10/2025/0x00_2025-Introduction/
- OWASP API Security Top 10 (2023) — https://owasp.org/API-Security/editions/2023/en/0x11-t10/
- OWASP Web Security Testing Guide — Authorization Testing (WSTG-ATHZ-02, -03, -04) — https://owasp.org/www-project-web-security-testing-guide/latest/4-Web_Application_Security_Testing/05-Authorization_Testing/
- WSTG-BUSL-02 Test Ability to Forge Requests — https://owasp.org/www-project-web-security-testing-guide/v42/4-Web_Application_Security_Testing/10-Business_Logic_Testing/02-Test_Ability_to_Forge_Requests
- WSTG-INJT-20 Testing for Mass Assignment — https://owasp.org/www-project-web-security-testing-guide/latest/4-Web_Application_Security_Testing/07-Injection_Testing/20-Testing_for_Mass_Assignment
- OWASP Authorization Cheat Sheet — https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html
- OWASP Insecure Direct Object Reference Prevention Cheat Sheet — https://cheatsheetseries.owasp.org/cheatsheets/Insecure_Direct_Object_Reference_Prevention_Cheat_Sheet.html
- CWE entries: [CWE-639](https://cwe.mitre.org/data/definitions/639.html) · [CWE-359](https://cwe.mitre.org/data/definitions/359.html) · [CWE-552](https://cwe.mitre.org/data/definitions/552.html) · [CWE-425](https://cwe.mitre.org/data/definitions/425.html) · [CWE-915](https://cwe.mitre.org/data/definitions/915.html) · [CWE-269](https://cwe.mitre.org/data/definitions/269.html) · [CWE-863](https://cwe.mitre.org/data/definitions/863.html) · [CWE-489](https://cwe.mitre.org/data/definitions/489.html) · [CWE-284](https://cwe.mitre.org/data/definitions/284.html) · [CWE-293](https://cwe.mitre.org/data/definitions/293.html) · [CWE-602](https://cwe.mitre.org/data/definitions/602.html) · [CWE-613](https://cwe.mitre.org/data/definitions/613.html)
- FIRST, CVSS v3.1 Specification — https://www.first.org/cvss/v3.1/specification-document
- Republic Act No. 10173, Data Privacy Act of 2012 — https://privacy.gov.ph/data-privacy-act/
