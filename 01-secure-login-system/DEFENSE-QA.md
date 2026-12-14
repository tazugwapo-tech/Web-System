# Defense Q&A — Secure Login System

Short answers to the questions you're most likely to be asked. File names point to the code that does it.

---

### Passwords

**1. Why 15 characters minimum, and why no "must have a symbol and a number" rule?**
That is what **NIST SP 800-63B-4** (the 2025 version of the U.S. government's digital identity guideline) requires: at least 15 characters when the password can be the only factor, and verifiers *shall not* impose composition rules. Symbol rules push people to `Password1!`, which attackers try early. Length helps more: `sunny jeepney mango` is long, easy to remember and hard to guess. (`src/Security/PasswordPolicy.php`)

**2. So what *does* get refused?**
Passwords on a list of ~9,700 common ones, including when only the main word is common (`Password2026!` → `password`). Also keyboard or alphabet runs (`qwerty`, `123456`), one piece repeated (`hahaha…`, `passwordpassword`), the site's own name, and your own name or email. This is the blocklist screening NIST requires.

**3. Why Argon2id and not MD5, SHA-256 or plain bcrypt?**
MD5 and SHA-256 are designed to be *fast*, so a stolen database can be guessed billions of times per second. Argon2id is designed to be *slow* and to need **memory** (19 MiB per guess here), which makes graphics-card cracking expensive. Argon2 won the 2015 Password Hashing Competition, and its Argon2id variant is the OWASP Password Storage Cheat Sheet's first choice. We use OWASP's minimum settings: 19 MiB, 2 iterations, 1 thread. bcrypt is still acceptable and is used as a fallback.

**4. The demo user had a bcrypt hash. What happens to it?**
At the next correct sign-in, `password_needs_rehash()` sees the old algorithm, and the password (which we have in hand at that moment) is re-hashed with Argon2id. The Security page logs it: "Password hash upgraded". Users never notice. (`src/Security/PasswordHasher.php`)

**5. Is the password ever stored or logged in plain text?**
No. Only the hash is stored. The log records *that* a sign-in failed, never what was typed. Password fields are read without trimming, so spaces at the ends count.

---

### Stopping guessing

**6. How does the lockout work? Can someone lock me out on purpose?**
It isn't a hard lockout but an **exponential backoff**: after f failed attempts, the next one must wait min(2^(f−2), 900) seconds, so 2 s, 4 s, 8 s… up to 15 minutes. f counts the failures of the last 24 hours since your last successful sign-in. A bot is held to about **97 guesses a day**, nowhere near enough to find a 15-character passphrase. A second limit per IP address (30 failures in 15 minutes) stops one machine from trying many accounts. (`src/Security/Throttle.php`)
Honest limit: someone who keeps typing wrong passwords for *your* email can make each next attempt wait up to 15 minutes, yours included. But they can't lock the account for good, which a hard "locked after 5 tries" rule would allow. Big sites add "device cookies" so a browser that signed in successfully before skips the wait.

**Why a 24-hour window, not 1 hour?** I simulated a bot that always tries as soon as it's allowed. With a 1-hour window, old failures drop out, f falls back, the wait shrinks, and the bot gets about **233** guesses a day. With any window of 3 hours or more (12 failures × 15 min), f stays high and it's held to about **97**.

**7. Why the same error for "wrong password" and "no such email"?**
So the sign-in page can't be used to find out who has an account (account enumeration). It also runs the same hashing work for unknown emails, against a dummy hash, so the *response time* doesn't give it away either.

---

### Two-factor

**8. How do the 6-digit codes work?**
TOTP (RFC 6238). The phone and server share a secret. Every 30 seconds both compute HMAC-SHA1(secret, current time step) and turn the result into 6 digits. They never talk to each other; they just compute the same number. We accept the current step and one step either side (±30 s of clock difference). (`src/Security/Totp.php`)

**9. What stops someone from reusing a code they saw over my shoulder?**
The server stores the last time step that was used and refuses that step and any earlier one (replay protection). Also, after 5 wrong codes the sign-in starts over from the password.

**10. Where is the 2FA secret stored? What if the database leaks?**
Encrypted with **AES-256-GCM**. The key is in `storage/app.key`, which is outside the database and never committed to Git, or in an environment variable. A database dump alone isn't enough to generate codes. Recovery codes are stored only as HMAC-SHA256 hashes, like passwords, so they can be checked but not read back. (`src/Security/Crypto.php`, `RecoveryCodes.php`)

**11. What if I lose my phone?**
Use one of the 10 recovery codes shown when 2FA was turned on. Each works once, and you can make a new set any time on the Two-factor page.

**12. How does "don't ask again on this device" stay safe?**
The cookie holds a *selector* (to find the record) and a *validator* (the secret part). The database keeps only a hash of the validator, so a leaked database can't be turned into working cookies. It expires after 30 days, appears on the Devices page, and is removed when you change your password.

---

### Sessions

**13. What's session fixation, and how is it prevented?**
An attacker plants a session ID in your browser before you sign in, then uses the same ID after you do. We generate a **new session ID at sign-in**, and again every 10 minutes, so a planted or leaked ID stops working. (`src/Auth/SessionGuard.php`)

**14. How can the Devices page sign out another device instantly?**
Every session also has a row in the `user_sessions` table, keyed by a random token. Every request checks that its row still exists. "Sign out" deletes the row, so that device's very next click finds nothing and is signed out. Changing the password deletes all rows except the current one.

**15. What do HttpOnly, Secure and SameSite do?**
- `HttpOnly`: JavaScript can't read the cookie, so an XSS bug can't steal it.
- `Secure`: the cookie is only sent over HTTPS (switched on automatically when the site runs on HTTPS).
- `SameSite=Lax`: other websites' forms don't carry the cookie, which is a second layer against CSRF.

---

### Web attacks

**16. How is CSRF prevented?**
Every form includes a random token tied to your session, and the server compares it with `hash_equals()`. We also check that the browser's `Origin` header matches this site. Sign-out is a POST form too, because a GET link could sign you out from another site. (`src/Security/Csrf.php`)

**17. How is XSS prevented?**
Every value is escaped when it's printed. The Content-Security-Policy also allows scripts only from our own files (`script-src 'self'`), so even an injected `<script>` wouldn't run. That's why the project has no inline `onclick=` or `<script>` blocks; all JavaScript is in `public/assets/app.js`.

**18. And SQL injection?**
Every query is a prepared statement. Values travel separately from the SQL text, and emulated prepares are switched off, so MySQL itself does the separation. (`src/Database.php`)

---

### Going further

**19. What would you add for a real deployment?**
HTTPS with HSTS; sending sign-in alerts and password-reset links by email (with expiring one-time tokens); passkeys (WebAuthn), which can't be phished; checking new passwords against the Have I Been Pwned breach list; and central log monitoring with alerts.

**20. Why only `public/` on the web?**
Config, classes, templates and the encryption key must never be downloadable. Under XAMPP each private folder has a `.htaccess` with `Require all denied`. On a real server you point the document root at `public/`, so the other folders aren't on the web at all.
