# Defense Q&A — Access Control Bug Hunt

Questions an instructor is likely to ask, with short answers you can say out loud. Bug details are in [`BUG-REPORT.md`](BUG-REPORT.md).

---

### Basics

**1. What is "access control", and how is it different from authentication?**
Authentication answers *who are you?* (sign-in). Access control, or authorization, answers *what are you allowed to do, and to which records?* Every one of the 8 bugs happens **after** a successful sign-in, or doesn't involve signing in at all. A perfect login page would not have stopped any of them.

**2. Which bugs are horizontal and which are vertical privilege escalation?**
- **Horizontal**, the same role reaching another user's data: BUG-01 (patient → other patients' visits), BUG-02 (anyone → other patients' PDFs), BUG-04 (doctor → another doctor's patients).
- **Vertical**, getting a higher role: BUG-03 (stranger → admin), BUG-05 (patient → admin), BUG-06 (patient → admin powers).
- BUG-07 breaks a **business rule**, and BUG-08 keeps a role that was **already taken away**.

**3. Why do the fixed pages answer 404 for someone else's record, not 403?**
A 403 says "this exists, but it isn't yours". That confirms which IDs exist, and with medical records even that is information. A 404 gives the same answer for "not yours" and "not there", so an attacker counting IDs learns nothing. 403 is still used for whole *pages* your role can't open (like `admin/users.php`), where there is nothing to hide.

**4. Why not just use random IDs (UUIDs) instead of checking the owner?**
Random IDs make guessing harder, but they are not an access check. IDs leak through browser history, shared links, logs and screenshots, and once one leaks, anyone can use it. The rule is: **check the owner on every request.** Random IDs can be added on top, never instead.

---

### About specific bugs

**5. BUG-01: the appointments page was already correct. Why was the API still vulnerable?**
Because the browser decides which API calls to make, and the attacker controls the browser. The page only ever *asked* for your own visit IDs, but nothing on the server *refused* other IDs. Every endpoint, including the "invisible" ones that pages call in the background, has to do its own check. The fix also returns fewer fields: the panel never showed birth date or phone, so the API no longer sends them (data minimization).

**6. BUG-02: if the fixed build gives files random names, why also move them and add a download script?**
A random name alone would be "security through obscurity": anyone who gets the link keeps access forever. The real fix is the **owner check** in `lab-result.php`. The files moved to `storage/` with `Require all denied` so that the only way to reach them is through that check. The random names are an extra layer.

**7. BUG-03: the field was hidden. How can a user change it?**
"Hidden" only means *not displayed*. In DevTools → Elements anyone can edit it, and with curl or a proxy any field can be added to any request. This is called **mass assignment**. The fix: the server decides the role, `'patient'`, and staff roles can only be given by an admin.

**8. BUG-05: how would a tester even find `view_as`?**
By guessing common debug names (`debug`, `test`, `as`, `impersonate`, `view_as`), reading the JavaScript and page source, or using tools that try thousands of parameter names. The OWASP testing guide (WSTG-BUSL-02) specifically says to look for hidden debug features. Prevention: no debug shortcuts in code that ships, and search the code for them before every release.

**9. BUG-06: the form has a CSRF token. Doesn't that stop the attack?**
No. A CSRF token proves the request came from *the user's own session*, which protects users from *other websites*. Here the attacker **is** the user: Kiko reads his own valid token from the page and sends it along. CSRF protection and authorization are different checks. You need both.

**10. BUG-06: browsers set the Referer header themselves. How can it be faked?**
From the browser, `fetch()` has a `referrer` option that can be set to any same-origin page. Outside the browser, `curl -e` or a proxy like Burp writes any header at all. Anything sent by the client is under the client's control.

**11. BUG-07: why isn't the JavaScript check enough?**
JavaScript runs on the user's computer, and the user can switch it off, edit it, or skip the page completely and send the POST directly. Client-side checks are for **convenience** (a friendly greyed-out button). The rule itself must be on the server, which is the fix in `cancel.php`.

**12. BUG-08: doesn't loading the user from the database on every request slow the site down?**
It is one lookup by primary key. That takes well under a millisecond, which is negligible next to everything else a page does. The alternative, trusting a copy in the session, means a stolen or fired account keeps working, which costs far more. Large systems use a short cache or a "session version" number, but they still re-check.

**13. Why does BUG-01 (patients' diagnoses leaking) score only Medium?**
CVSS scores technical severity: BUG-01 needs an account (PR:L) and can only *read* (I:N, A:N), so the formula gives 6.5. But **priority** also depends on the data: health information is *sensitive personal information* under the Data Privacy Act (RA 10173). In a real clinic I would fix BUG-01 and BUG-02 first, even though BUG-03 scores higher.

---

### Method and evidence

**14. How did you find the bugs?**
I wrote an access matrix first (who should be able to do what), then attacked every page and request as a patient, a doctor and a stranger. The six techniques: change IDs, open files directly, edit forms, look for hidden parameters, skip the browser's rules, and change roles mid-session. These follow the OWASP Web Security Testing Guide authorization tests (WSTG-ATHZ-02, -03, -04), plus WSTG-BUSL-02 and WSTG-INJT-20.

**15. How do you know your fixes work, and didn't break anything?**
`tools/exploit-check.php` runs all 8 attacks against both builds. It resets the databases before each one and then checks the **database**, not just the page, to see if the attack really changed something. Result: 8/8 worked on `vulnerable/`, 8/8 blocked on `fixed/`. I also re-tested normal use: booking, cancelling early enough, opening your own PDF, a doctor saving notes, the admin changing roles. `fixes.diff` shows that nothing else changed between the builds.

**16. Explain one CVSS score.**
BUG-03: Network attack, Low complexity, **no account needed**, no user interaction, and full impact on confidentiality, integrity and availability, because you become the admin.
ISS = 1 − (1 − 0.56)³ = 0.9148 → Impact = 6.42 × 0.9148 = 5.8731.
Exploitability = 8.22 × 0.85 × 0.77 × 0.85 × 0.85 = 3.8870.
Base = round up (5.8731 + 3.8870) = round up (9.7601) = **9.8, Critical**.

**17. Why can't the administrator read medical records?**
**Least privilege.** The admin's job is accounts, not treatment, so the fixed API answers 404 to admins. Under the Data Privacy Act, access to health data should be limited to people who need it for the purpose it was collected for.

---

### Going further

**18. What would you add before putting this on a real server?**
- HTTPS everywhere (the session cookie then becomes `Secure` automatically).
- Logging and alerts for denied access, e.g. one account getting many 404s on IDs it doesn't own.
- Rate limiting on sign-in and on the API.
- A confirmation email on sign-up, so it doesn't reveal which emails exist.
- The exploit check running automatically on every code change.
- One central authorization function per resource, so no page can forget the check.

**19. Why two databases and two different session cookies?**
So the builds can't affect each other. An attack on `vulnerable/` (demoting the admin, say) doesn't change `fixed/`, and you can be signed in to both at once in the same browser for a side-by-side demo.

**20. If the bugs were planted, how is this a "hunt"?**
The vulnerable build is a realistic app where each bug is a common real-world mistake: an unprotected API, public uploads, a trusted hidden field, a missing ownership check, leftover debug code, header trust, a client-side rule and a stale session. The report shows the full process for each one: how to find it, prove it, rate it, fix it and re-test the fix.
