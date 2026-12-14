# Defense Q&A — Role-Based Dashboard

Short answers to the questions you're most likely to be asked. File names point to the code.

---

### RBAC basics

**1. What is RBAC?**
Role-Based Access Control: permissions are given to **roles** (Doctor, Nurse…), and people get roles. When someone changes jobs you change their role, not dozens of individual permissions. The standard reference is the NIST RBAC model (ANSI INCITS 359), and this project uses its main parts: users, roles, permissions, many-to-many assignments, and **constraints** (separation of duties).

**2. Why check permissions instead of role names?**
`if ($role === 'admin')` scattered through the code breaks the day you add a role like "Head nurse", because you'd have to find and edit every check. Here the code asks `can($user, 'appointment.checkin')`, and which roles have that permission is data in `role_permissions`. Admins can change it on the **Roles** page without touching code. (`app/lib/rbac.php`)

**3. A user has two roles. Which one wins?**
Neither: permissions are the **union** of all their roles. Joy (Nurse + Patient) can check patients in *and* book her own visit. Object-level checks still apply to each action: as a patient she sees only her own records, and as a nurse she still can't read diagnoses.

---

### Deny by default

**4. What does "deny by default" mean in this project?**
Nothing is reachable unless it is listed in `app/routes.php` with the permission it needs. An unknown route gets 404, even if a PHP function with that name exists (the tests check exactly this). A wrong method gets 405, and a missing permission gets 403. A page can't "forget" its check, because the check happens in `index.php` before the page code runs.

**5. If the router checks permissions, why do pages check again?**
The router answers "may this user use **this kind of page**?" (function level). The page answers "may this user see **this particular record**?" (object level). A patient may open appointment pages, but only appointments where `patient_id` is theirs. Missing object-level checks (IDOR) are the most common access-control bug, so both levels are needed.

**6. Why 404 and not 403 for someone else's appointment?**
A 403 confirms the record exists, and for medical data even that leaks something. 404 gives the same answer for "not yours" and "doesn't exist". It is still logged as `ACCESS DENIED`, so the attempt is visible to the admin.

---

### Constraints

**7. What is separation of duties, and why Admin vs. Doctor?**
It means splitting tasks so that no single person can both do something and hide it. An administrator controls accounts and the audit log. A doctor writes medical records. One person with both could falsify a record *and* cover the trail, so the combination is refused when roles are assigned (`ROLE_CONFLICTS`). This is *static* separation of duties, checked when roles are assigned.

**8. What is the "privacy wall"?**
Four clinical permissions can never be given to the Administrator role, even by an admin on the Roles page: `consultation.write`, `records.view_patient`, `vitals.record` and `records.view_own`. Admins run the system; they don't need medical data to do it. This is **least privilege** plus the Data Privacy Act idea that sensitive personal information (health) should be accessed only for the purpose it was collected for. (`app/controllers/admin.php`)

**9. Could an admin lock everyone out by unticking boxes?**
No. `users.manage`, `roles.manage` and `audit.view` are locked on for Administrators, `dashboard.view` and `profile.manage_own` are locked on for every role, and an admin can't change their own roles or switch themselves off.

---

### Sessions and changes

**10. If the admin removes a permission, when does it take effect?**
On the user's **next click**. Permissions are loaded from the database on every request, never stored in the session. Switching an account off or resetting its password increases its `session_version`, so its existing sessions end immediately. (`app/lib/auth.php`)

**11. Why must new accounts change their password first?**
The admin creates accounts with a temporary password, so the admin knows it. Until the user picks their own, the router allows only the profile page. Afterwards, the admin doesn't know the password, and the sign-in really is that person.

**12. 5 wrong passwords lock the account for 15 minutes. Can't an attacker lock users out on purpose?**
For 15 minutes at a time, yes. That's the trade-off of a simple lockout, acceptable for a small internal staff system. The Secure Login System project uses the more refined approach (exponential backoff plus a per-IP limit).

---

### Accountability and design

**13. What's in the audit log, and who sees it?**
Sign-ins and failures, every `ACCESS DENIED`, role and permission changes, account changes, vitals recorded, and every time staff **open a medical record** (`record_viewed`). Admins see the whole log, filterable. Each patient sees who opened *their* record, which builds trust and discourages snooping. (`app/lib/audit.php`)

**14. Why can a nurse record vitals but not see the diagnosis?**
Least privilege. Checking in and measuring blood pressure doesn't require knowing the diagnosis. Each role gets the minimum it needs for its tasks.

**15. Why can patients cancel only until 24 hours before?**
Clinic policy: late cancellations waste a doctor's hour. The rule is checked **on the server**: the Cancel button disappears, and a forced request is refused anyway. A rule that only lives in JavaScript can be switched off by anyone.

**16. How do you prevent the usual web attacks here?**
Prepared statements (SQL injection), `e()` escaping plus a strict Content-Security-Policy with no inline scripts (XSS), a CSRF token checked centrally for every POST, Argon2id password hashes, and a new session ID at sign-in.

**17. How did you test it?**
I signed in as every role and tried both what it **should** and **shouldn't** be able to do:
- a patient opening admin pages (403) and another patient's visit (404);
- a nurse writing a diagnosis (403), and a doctor opening another doctor's patient (404);
- an unknown route (404), a GET to a POST-only action (405), and a form sent without its CSRF token (400);
- giving a doctor the admin role (refused), and ticking a clinical permission for the Administrator (stays off);
- cancelling inside 24 hours with the request sent by hand (refused);
- deactivating a user who is signed in (out on the next click), and removing a permission (gone on the next click).

Every denied attempt then showed up in the audit log.

**18. What would you add for a real clinic?**
Dynamic separation of duties (e.g. nobody approves their own request), time-limited "break-glass" emergency access that is heavily logged, alerts when a staff member opens an unusual number of records, two-factor sign-in for staff (as in the Secure Login System project), and HTTPS everywhere.
