# Controlled connected Careers preview — prepared, not deployed

The owner confirmed the hosted PHP authenticated application test passed: generated application PDF fields, both emails, resume SHA-256 and temporary cleanup were verified; credentials/secret were rotated; SMTP delivery was revalidated. Do not repeat infrastructure setup or overwrite those private settings. Network Solutions' confirmed limits are 500 outgoing messages/hour, 5,000/day and a 32 MB attachment allowance/email. The app's conservative encoded email budget remains 5 MiB. One application normally sends two messages; provider quotas must also leave room for existing business mail.

## What this preview does

The actual existing five-step Careers component is built into a **separate, temporary static preview**, protected by PHP at:

`https://forms.carelogichealth.com/controlled-preview/careers/`

The build uses the same interface, field definitions, validation, CSS, review, consents and signature. Only its two submission/challenge fetch calls are patched in an ignored staging copy to use an authenticated same-origin PHP relay. The source component, normal `out/`, GitHub Pages workflow and public website configuration are not changed by this preview build. It includes no SMTP credentials, server tester key, login password or existing signing secret. The temporary package is **not** a public GitHub Pages artifact and must never be uploaded to GitHub Pages.

The browser signs in once with a random single-use preview password generated privately by Cron. PHP stores only its password hash, an expiry and generation marker. A Secure/HttpOnly/SameSite=Strict cookie authenticates the browser; sessions are stored in the private runtime folder, expire after 20 minutes idle and cannot outlive the two-hour test window. No cookie domain is broadened. Login, session API, assets and relay all fail closed when preview/tester credentials expire, are revoked, or private config leaves enabled=false/test_mode=true.

The browser receives a normal session CSRF nonce and the normal short-lived anti-abuse challenge token. **Neither is the backend tester credential.** The relay reads the independent tester credential from the existing private server file, adds it to a fixed HTTPS request to the canonical PHP endpoint and returns only approved response fields. It never forwards credential headers to the browser, accepts arbitrary target URLs or records applicant data in sessions. Browser-to-relay POST requires the exact forms Origin plus the session's CSRF nonce. PHP upload files on both relay and canonical processing are removed after requests.

## Scope and remaining blockers

1. No deployment is authorized by preparing this package. The owner must approve the **temporary cPanel preview installation** before anyone uploads it or runs the credential-creation Cron. Public activation and GitHub frontend deployment are separate, still unauthorized actions.
2. Namecheap must allow PHP session creation in `/home/carehihn/carelogic-private/runtime/preview-sessions` and the supplied child-directory rewrite rules under LiteSpeed. Preserve all existing parent IP restrictions and PHP settings. A failure here must be fixed without relaxing those protections.
3. This exercises the real browser → authenticated relay → canonical PHP → SMTP flow. Browser → relay is same-origin; relay → canonical is server HTTPS with the existing approved Origin. It does **not** prove a direct cross-origin browser multipart upload from GitHub Pages. A safe browser-readable 401 and CORS preflight can be checked separately below; final direct multipart CORS remains an approved activation/preview-origin test. Do not report the relay test as proof of that final production path.
4. An end-to-end success, confirmation text, both inbox receipts, attachment completeness/integrity, and cleanup must still be observed on hosting. Local tests used a mocked sender.

No Cloudflare, new subscription, database, owner dashboard, external portal, DNS change or email-service change is introduced. The login page exists only to protect the temporary preview.

## Files and approved installation boundary

Use `output/deployment/CareLogic-Connected-Preview.zip`. It contains:

- `carelogic-private/preview-site/`: the compiled preview HTML/JS/CSS/fonts/images, kept **outside all document roots**. Careers is the test target; large organization videos are intentionally omitted from this test package.
- `carelogic-private/src/BrowserPreview.php` (new) and `src/TestAuth.php` (updated).
- `carelogic-private/preview/bootstrap.php` (new) and `bin/manage.php` (updated).
- `forms.carelogichealth.com/controlled-preview/`: router.php, session.php, submit.php, logout.php and its own child `.htaccess`.
- Dummy PDF resume, this guide and a file checksum manifest.

The ZIP excludes config.php, private runtime, credentials, vendor dependencies, the forms root index.php, the **parent** `.htaccess`, `.user.ini` and normal frontend build. Existing dependencies already suffice. Composer's PSR-4 loader finds the new private class.

### After the owner approves temporary installation

1. Confirm private `enabled=false` and `test_mode=false`. Keep the public website's submission flag disabled. Do not push to main.
2. In cPanel File Manager, back up only the two existing private files being replaced (`src/TestAuth.php`, `bin/manage.php`) into a mode-0700 private backup folder. Preserve config.php, signing secret, rotated SMTP credentials, runtime/delivery controls, PHP settings and the root IP-protected `.htaccess`.
3. Upload/extract the ZIP into a mode-0700 private staging folder under `/home/carehihn/`, not public_html or the forms document root. Move the listed **individual updated files** and new preview folders to their matching paths. Do not replace a whole existing src/bin folder with a partial package folder.
4. Set private directories 0700, private files 0600, the new public `controlled-preview` directory 0755, and its public PHP/child `.htaccess` files 0644. The compiled preview-site folder stays private. Do not copy its static assets directly to the public folder, which would bypass authentication.
5. The parent forms `.htaccess` keeps the existing allowed computer/server IPs. The child `.htaccess` adds only routing and request limits for controlled-preview; it introduces no new IP/Require grants and must not replace the parent rules.
6. If LiteSpeed returns 500 or cannot route the preview, stop and ask Namecheap to verify the child RewriteBase/RewriteRule handling. Do not remove the existing deny rules or expose private static files as a workaround.

## Private configuration and one-time Cron

Use a controlled applicant inbox different from info@carelogichealth.com, and keep:

```php
'enabled' => false,
'test_mode' => false,
'test_applicant' => 'YOUR_CONTROLLED_TEST_EMAIL',
```

No new persistent config fields, SMTP settings or DNS changes are needed. The CLI generates a new temporary tester credential if the previous one was revoked/expired; an active credential is reused without extending it.

### Create the preview password privately

After approved installation, add this temporary cPanel Cron Job with schedule `* * * * *`. The guard prevents repeated execution. It contains no credential values:

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/connected-preview-init.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php preview-init > /home/carehihn/carelogic-private/runtime/logs/connected-preview-init.log 2>&1; fi'
```

Expect BROWSER_PREVIEW_READY and SINGLE_USE_PREVIEW_PASSWORD in the **private** log, plus its expiry time. Remove the Cron Job immediately. Read the password privately in File Manager, use it only in the HTTPS login password field, then delete the password log. Never paste it into chat, browser console, a URL, source code, GitHub variables or screenshots. Do not record login request bodies or export a HAR. Other logs remain status-only; this deliberately private one-time delivery of the login password is the exception.

Preview-init creates only runtime/preview-auth.json (password hash), private PHP sessions, and the temporary server tester credential if needed. It never changes enabled or test_mode. Set **only** test_mode=true after initialization, retaining enabled=false and the controlled test_applicant. This opens authenticated test requests only; public Careers stays disabled. Do not set NEXT_PUBLIC_APPLICATION_ENABLED or deploy a GitHub build.

## Browser sign-in and test data

Open `https://forms.carelogichealth.com/controlled-preview/careers/` from the authorized computer. You should see a temporary login page. Enter the single-use preview password. After one successful login it cannot sign in another session. Reloading in the same signed-in browser works until idle/absolute expiry; a lost/expired session requires an explicitly scheduled fresh preview-init with a new guard after confirming no uncertain send. Reinitialization invalidates the previous preview session.

In browser developer tools, verify cookie name __Secure-CareLogicPreview has Secure, HttpOnly, SameSite=Strict, host-only scope and path /controlled-preview/. Do not copy its value. Do not enable console request dumps, screen recording of the login, or HAR export. Session.php returns only an anti-CSRF nonce; no SMTP/tester/login credential should appear in HTML, JS, URLs or API responses.

Complete the unchanged five steps:

| Step | Synthetic input |
|---|---|
| Personal | CareLogic Setup Test; the exact private test_applicant inbox; 617-555-0101; 100 Example Street, Braintree, MA 02184; position `TEST ONLY - Home Health Aide`; Part-time; valid future start date |
| Education | Example College, demonstration home-care certificate, 2025; fictional CPR training; communication/care coordination skills; mobility support equipment; select the ZIP's dummy-resume.pdf |
| Employment | Example Community Care; Care assistant; supported daily routines; May 2024–January 2026; Morgan Example; morgan@example.net; 617-555-0102; reason seeking another role; not currently employed; permission Not applicable |
| Availability | 24 hours/week; Monday Morning, Wednesday Afternoon, Saturday Overnight; arranged rides; Taylor Example, former colleague, Example Community Care, taylor@example.net, 617-555-0103 |
| Review | Compare every value and selected filename; select all three agreements; type CareLogic Setup Test exactly as the signature |

Before successful submission, test empty required fields and bad email/signature, Back/Continue, add/remove employers/references, no-previous-employment handling, keyboard focus, mobile grid scrolling and resume rejection for empty/unsupported/over-2-MiB files. Avoid adding real personal/reference information.

## Observe the connected transaction

At step 5, the staged transport obtains a session nonce, then requests submit.php?action=challenge. Expect 200 with the normal challenge token; after the existing short wait the final button can enable. No X-CareLogic-Test-Authorization header must appear in the browser's requests. Only the same-origin session cookie and ordinary X-CareLogic-Preview-CSRF nonce are used there. Do not print token values in the console.

Submit once and keep the page open. Expect a multipart request to the preview submit.php with application JSON, resume, empty website honeypot and normal securityToken. The private relay forwards the bytes to the fixed canonical backend; the latter authenticates the server tester, validates the fields/file, generates the PDF, applies size/rate controls, sends the owner email and then attempts acknowledgment.

Expected browser response: HTTP 202, accepted=true, an opaque reference, acknowledgmentAccepted=true when successful, and the existing thank-you panel. SMTP acceptance is not a claim of final inbox delivery. If there is a timeout/502/409, check both inboxes/provider evidence before retrying; do not delete delivery controls or start a new application blindly. A 401/503 may mean expired/revoked preview authentication; do not disable protections to bypass it.

At info@carelogichealth.com verify actual receipt, correct permitted From, Reply-To equal to controlled applicant email, synthetic name/position subject and matching reference. Inspect every application PDF field, consent, availability selection, employer/reference, typed signature and notice version. Download the resume and compare SHA-256 with the archive manifest or original file locally:

```powershell
Get-FileHash -Algorithm SHA256 -LiteralPath 'C:\path\dummy-resume.pdf'
Get-FileHash -Algorithm SHA256 -LiteralPath 'C:\path\downloaded-resume.pdf'
```

Confirm applicant acknowledgment receipt with the same reference and no attachments. Check runtime/uploads and runtime/tmp are empty after completion: there are two PHP upload-processing hops, both must clean up. Fonts and controls may persist; private preview-sessions contain only authentication/CSRF metadata, never draft/application fields. The existing cleanup Cron now also removes preview session files older than two hours. Private logs must have no application bodies, passwords, tester keys, SMTP transcripts or request-header dumps.

## CORS verification and its limit in this preview

The browser's preview upload is same-origin. Its session API and relay deliberately send no Access-Control-Allow-Origin grants to third parties; wrong Origin or missing CSRF is rejected. The canonical endpoint's existing two-origin CORS allowlist is unchanged. Server relay sends its approved Origin and independent tester authentication; it does not add forms.carelogichealth.com to the public API allowlist.

From the main https://carelogichealth.com/ page, an optional status-only DevTools check can verify browser-readable CORS on a rejection without using any credentials:

```js
fetch('https://forms.carelogichealth.com/?action=challenge', {
  credentials: 'omit', cache: 'no-store'
}).then(r => console.log('Canonical unauthenticated status:', r.status));
```

During restricted test mode, expect browser-readable 401, not a CORS network error. Do not print the response body or supply a tester key. The existing private negative-controls Cron can verify exact OPTIONS headers and disallowed Origins. **These checks and the relay submission do not prove a direct cross-origin multipart success from the public GitHub Pages form.** That final test remains part of a separately approved integration/activation window; no such deployment is authorized here.

## Required security checks

- An unsigned/incognito browser cannot fetch protected assets, session.php or submit.php. A copied preview URL grants no access.
- A reused login password fails. Wrong password attempts are limited; do not deliberately lock yourself out before the main test.
- Missing/wrong session CSRF and a foreign Origin fail 403. The server tester header must never be sent by the browser.
- The public Careers Submit button remains disabled throughout. Wrong test_applicant remains rejected by the canonical PHP processor.
- New assets are outside all document roots; public preview files contain no credentials/config/runtime paths that expose contents. Parent IP rules, SMTP and PHP settings are unchanged.
- Revocation below invalidates an existing signed-in browser. If the server tester is revoked or expires, the preview fails closed even with a previously valid browser session.

Local tests cover these boundaries using an emulated HTTPS PHP server and mocked upstream mail callbacks. They are not evidence that the hosted preview delivered mail. Record only status/reference/hash/receipt/cleanup results; never publish credentials or HAR captures.

## Revoke and roll back

After testing, first set private test_mode=false and enabled=false. This blocks new preview/backend requests; already in-flight work may complete, so check the inbox before retries. Remove initialization/diagnostic Cron Jobs. Revoke browser sessions with this guarded one-time Cron:

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/connected-preview-revoke.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php preview-revoke > /home/carehihn/carelogic-private/runtime/logs/connected-preview-revoke.log 2>&1; fi'
```

Expect BROWSER_PREVIEW_REVOKED; remove the Cron. Then revoke the independent server tester credential as well:

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/connected-tester-revoke.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php tester-revoke > /home/carehihn/carelogic-private/runtime/logs/connected-tester-revoke.log 2>&1; fi'
```

Expect TESTER_AUTH_REVOKED; remove the Cron. Verify runtime/preview-auth.json and tester-auth.json are absent, and the previously signed-in browser can no longer load the preview/session API. Close that browser tab. Remove **only** the new public controlled-preview folder, private preview-site folder, private preview folder and remaining preview-sessions files through File Manager after confirming no test request is running. Keep the original endpoint, config, private credentials/signing secret, delivery controls, dependencies, parent .htaccess, PHP settings and scheduled cleanup intact. Delete any remaining private password-init log; don't recycle or publish it.

If an uploaded file breaks the preview, disabling both flags is the immediate rollback. Restore only the backed-up TestAuth.php/manage.php if necessary, or leave the backward-compatible code installed while the preview folders are removed. No SMTP/password rotation is needed for a successful no-exposure test; if a credential is exposed, revoke it before continuing. No DNS/email changes or public frontend rollback are needed because the normal site was not deployed by this package.

## Evidence and later production decision

Record: preview UI validations PASS; protected login/session/CSRF PASS; challenge 200; multipart submission 202/reference; owner+applicant inbox receipts; PDF fields complete; resume hashes match; both temporary folders empty; revocation verified; public submissions still off. The owner has already verified 32 MB attachments; keep the conservative application cap. Production planning must also budget two outgoing messages/application within the shared account's 500/hour and 5,000/day allowance, including existing business mail; current per-minute anti-abuse limits alone do not guarantee those account quotas.

After this hosted evidence is reviewed, seek explicit approval for the final direct-origin browser test and any public activation. Do not change GitHub variables, push to main, remove IP rules or set enabled=true as part of the controlled preview procedure.
