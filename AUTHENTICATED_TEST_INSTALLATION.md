# CareLogic authenticated backend test — cPanel File Manager and Cron Jobs

This guide supersedes earlier email/IP-only test-mode instructions. Infrastructure and SMTP setup-email receipt were confirmed by the owner; a completed application with attachments is still unverified on the hosted endpoint. No files have been uploaded, frontend deployed, production activated or DNS/email settings changed while preparing this update.

## Security and scope

Keep private `enabled=false`. The new test endpoint requires an independent 256-bit random tester credential on **both** challenge GETs and multipart POSTs. The credential is generated on the hosting account, expires after two hours, and lives only in `/home/carehihn/carelogic-private/runtime/tester-auth.json` (0600 inside 0700). It is not the existing HMAC signing secret or SMTP password. Private CLI tools read it and send it in `X-CareLogic-Test-Authorization` over verified HTTPS. No token value is printed, placed in a URL, committed, included in the ZIP, or built into JavaScript. The custom header is deliberately absent from browser CORS allowed headers. The endpoint does not provide a browser login page or credential-discovery route.

The existing IP rules for 172.59.204.26 and 198.54.116.232 remain an extra layer. The shared hosting IP grants no tester identity. Correct IP, Origin and applicant email without the credential must return HTTP 401 while restricted test mode is on. Missing/expired/revoked credential storage fails closed (503). Wrong authentication attempts are throttled. OPTIONS can return 204 without authentication; it cannot issue a token or send mail. The original short-lived anti-abuse `securityToken` is still required in addition to tester authentication.

TLS protects the bearer credential in transit. Ask Namecheap to keep request-header/body tracing off or redact this custom header; do not enable cURL verbose output, SMTP debug, public phpinfo or request dumps. A cPanel account compromise is outside this credential's protection: secure cPanel and mailbox access with MFA and authorized users only. No new account, subscription, service, database or dashboard is added.

This phase tests the **real HTTP/PHP/PDF/SMTP path through private Cron tools**. It does not enable the disabled Careers frontend. An actual connected five-step browser submission still requires a separately approved preview/integration approach that does not put the tester credential in client code. Do not edit a disabled button, publish a credential, or set the production frontend flag to true for this test.

## 1. Download and upload only the update

Use `CareLogic-Authenticated-Test-Update.zip`, not the older full backend ZIP. The update includes no `config.php`, `.htaccess`, `.user.ini`, vendor folder, existing runtime state or credentials. It contains these exact application files:

| Archive file | Final cPanel destination |
|---|---|
| `carelogic-private/src/TestAuth.php` | `/home/carehihn/carelogic-private/src/TestAuth.php` (new) |
| `carelogic-private/bootstrap.php` | `/home/carehihn/carelogic-private/bootstrap.php` |
| `carelogic-private/bin/manage.php` | `/home/carehihn/carelogic-private/bin/manage.php` |
| `carelogic-private/bin/test-controls.php` | `/home/carehihn/carelogic-private/bin/test-controls.php` |
| `carelogic-private/bin/synthetic-application.json` | `/home/carehihn/carelogic-private/bin/synthetic-application.json` |
| `carelogic-private/bin/dummy-resume.pdf` | `/home/carehihn/carelogic-private/bin/dummy-resume.pdf` (new) |
| `forms.carelogichealth.com/index.php` | `/home/carehihn/forms.carelogichealth.com/index.php` |

1. Open cPanel File Manager; enable Show Hidden Files. Confirm `enabled=false` and `test_mode=false` in the existing private config before replacing anything.
2. Back up just the files being replaced into a mode-0700 folder **outside every document root**, for example `/home/carehihn/carelogic-test-backup/`. Do not create public `.bak` copies. Preserve the existing config, SMTP settings, secret, runtime, dependencies, IP-protected `.htaccess` and `.user.ini`.
3. Upload/extract the update in a private staging folder such as `/home/carehihn/carelogic-test-staging/`, mode 0700. Do not extract into `public_html` or the forms document root.
4. Copy the individual files to the exact destinations in the table. Do **not** replace whole existing folders with the partial archive folders. Install private files first and the public index.php last. Composer's existing PSR-4 autoloader picks up the new TestAuth class; no hosting Composer/Terminal is needed.
5. Set private directories to 0700 and the uploaded private files to 0600. Public index.php remains 0644. Confirm the public directory still contains its existing `.htaccess` and `.user.ini` unchanged.
6. The ZIP's SHA256SUMS.txt lists file hashes, including the dummy resume. It contains no authentication material. Delete the uploaded ZIP/staging copies after verifying placement; keep the private backup until the test is complete. If PHP opcode caching delays the update, wait/reload as advised by Namecheap; do not weaken the security gate.

## 2. Private config: keep production off

In `/home/carehihn/carelogic-private/config.php`, initially leave:

```php
'enabled' => false,
'test_mode' => false,
'test_applicant' => 'YOUR_REAL_CONTROLLED_TEST_EMAIL',
```

Use a mailbox you control, different from info@carelogichealth.com. Keep the existing `secret`, SMTP hostname/587/STARTTLS, authenticated username, permitted sender, password and other configuration unchanged. Keep `max_resume_bytes=2097152` and `max_email_bytes=5242880` unless the provider confirms a lower applicable cap. **Do not paste a tester key into config.php.** The CLI generates it separately.

Do not edit GitHub variables, push the pending frontend changes, or enable NEXT_PUBLIC_APPLICATION_ENABLED. The backend rejects the contradictory combination enabled=true/test_mode=true.

## 3. One-time Cron pattern

In cPanel → Cron Jobs, use the verified PHP 8.3 CLI path `/opt/alt/php83/usr/bin/php` (substitute only if your previously successful path differs). Temporarily schedule each diagnostic every minute: `* * * * *`. Each full command below creates a distinct guard directory atomically before it runs. That guard remains afterward so the minute schedule cannot repeatedly initialize credentials or send applications. New logs use private permissions via `umask 077`.

Remove the Cron Job as soon as its log appears. Do not delete a guard merely to retry an uncertain email send. Disable Cron email forwarding; read logs only through private File Manager. Never add a command with a password/token argument or run these tools through a browser URL.

### A. Generate the two-hour tester credential (test_mode still false)

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/auth-init-v2.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php tester-init > /home/carehihn/carelogic-private/runtime/logs/auth-init-v2.log 2>&1; fi'
```

Read `runtime/logs/auth-init-v2.log`. Expect `TESTER_AUTH_READY: expires_utc=...; credential stored privately, not printed.` Remove this Cron Job. **Do not open, download, screenshot or share tester-auth.json.** Its existence/mode 0600 are sufficient checks. Re-running init while a credential is active neither rotates nor extends it. After expiry, a deliberately scheduled new init can create a new two-hour credential; do not configure automatic renewal.

Optional status-only one-time Cron (no secret printed):

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/auth-status-v2.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php tester-status > /home/carehihn/carelogic-private/runtime/logs/auth-status-v2.log 2>&1; fi'
```

Expect TESTER_AUTH_ACTIVE. A generic SETUP_FAILED at this stage means stop and check private file placement, modes and credential expiry without publishing its contents.

### B. Turn on authenticated test mode only

After A succeeds, change only:

```php
'enabled' => false,
'test_mode' => true,
'test_applicant' => 'THE_SAME_CONTROLLED_TEST_EMAIL',
```

Your IP rules remain active. An HTTP 403 from a direct browser visit with no Origin is expected and does not prove application readiness. A request using the approved Origin but without tester authentication now receives 401, even from the shared hosting IP. Do not add the credential to the address bar, browser console or deployed JS to make it work. The private tools supply both Origin and independent authentication correctly.

### C. Verify authentication, validation, CORS, uploads and rate limits first

Allow at least 65 seconds without earlier tests. Run:

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/auth-controls-v2.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/test-controls.php checks > /home/carehihn/carelogic-private/runtime/logs/auth-controls-v2.log 2>&1; fi'
```

Expected log lines include:

| Test | Expected |
|---|---|
| TESTER_AUTH_MISSING / TESTER_AUTH_WRONG | PASS HTTP=401, despite valid Origin and allowed shared server IP |
| HTTPS_AUTHENTICATED_CHALLENGE | PASS HTTP=200 with certificate validation on; token body withheld |
| CORS_ALLOWED (root and www Origin) | PASS HTTP=204 with exact matching Origin and no credential allowance |
| CORS_FORBIDDEN | PASS HTTP=403, no allow-origin header |
| SERVER_SIGNATURE_VALIDATION / UNKNOWN_SCREENING_FIELD | PASS HTTP=400 |
| HONEYPOT / FORGED_TOKEN / EXPIRED_TOKEN | PASS HTTP=400 |
| UNSUPPORTED_EXTENSION / WRONG_UPLOAD_MIME | PASS HTTP=400 |
| RESUME_SIZE_LIMIT / REQUEST_SIZE_LIMIT | PASS HTTP=413 |
| RATE_LIMIT | PASS HTTP=429 using invalid honeypot requests, not successful emails |
| Completion | CONTROL_TESTS_PASSED |

The helper never requests a valid email send during checks. An unexpected 202 is a failed safety test; stop and inspect the synthetic-test mailbox receipt. If 401 appears for authenticated challenge, the web server may have stripped the custom header: ask Namecheap to pass `X-CareLogic-Test-Authorization` to PHP as `HTTP_X_CARELOGIC_TEST_AUTHORIZATION`, without logging it. Do not bypass authentication or place the key in a URL. On any unexpected result, leave production disabled and share only status codes, not logs containing request data. Remove this Cron Job and wait 65 seconds after its rate-limit test.

### D. Run one complete authenticated synthetic application

The private JSON fixture contains:

- CareLogic Setup Test; 617-555-0101; 100 Example Street, Braintree, MA 02184.
- Home Health Aide, Part-time, 2027-01-02 available start.
- Example College certificate, CPR demonstration training, communication/care coordination and mobility-equipment experience.
- Example Community Care, Care assistant, May 2024–January 2026; fictional supervisor Morgan Example with example.net email and 555 phone; not currently employed; permission Not applicable.
- 24 weekly hours; Monday Morning, Wednesday Afternoon, Saturday Overnight; arranged rides.
- Taylor Example, former colleague, Example Community Care, fictional example.net email and 555 phone.
- All three agreements true; typed signature CareLogic Setup Test; preserved notice version.

The runner replaces the email with private test_applicant and timestamp with server UTC. No real applicant data is required. You can mark the private fixture's position `TEST ONLY - Home Health Aide`; keep valid keys, matching fullName/signature, and dates. The included `dummy-resume.pdf` is a real, small, unencrypted one-page synthetic PDF, not a renamed text file. The runner uploads those exact bytes and prints their SHA-256 after SMTP acceptance.

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/auth-e2e-v2.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php e2e > /home/carehihn/carelogic-private/runtime/logs/auth-e2e-v2.log 2>&1; fi'
```

Expect CONFIG_OK followed by E2E_SMTP_ACCEPTED, an opaque reference and synthetic_resume_sha256. The runner makes authenticated verified-HTTPS requests, gets the separate short-lived anti-abuse token, waits four seconds, sends actual multipart JSON/PDF fields, generates the application PDF on the hosted backend, and sends both attachments using the existing authenticated SMTP account. It does not print either token, the SMTP password or application payload.

`E2E_HTTP_NOT_ACCEPTED: HTTP=...` means no success was confirmed; a following generic SETUP_FAILED does not justify blindly retrying. A 401 suggests header/authentication mismatch; 503 may mean expiry or private configuration; 403 can mean IP/Origin rules; 413 is a size cap; 429 needs a pause; 502/409 requires checking inbox/provider evidence before any retry because a previous SMTP outcome can be uncertain. Do not delete controls.json to retry. Each new e2e run changes submittedAt and is a new application, not a duplicate-delivery test.

## 4. Confirm receipt, fields, attachments and acknowledgment

At info@carelogichealth.com, verify actual receipt, not just SMTP acceptance. Check spam/quarantine if necessary.

1. Subject includes the synthetic applicant and position. From is the already verified permitted sender; Reply-To is the controlled test email. The reference matches the private Cron log.
2. `Completed Employment Application.pdf` opens in a protected viewer. Compare every fixture field: personal details, education/licenses/skills/equipment, employers and responsibilities/dates/supervisor contacts/reason, contact permission, weekly hours, each day and selected shift, transportation, references, all consent text, signature, notice version, applicant timestamp. Check every page for complete content and readable wrapping.
3. `resume.pdf` opens and contains the fictional dummy resume. Download it locally and compare SHA-256 to the private Cron log or the archive's SHA256SUMS entry for dummy-resume.pdf:

```powershell
Get-FileHash -Algorithm SHA256 -LiteralPath 'C:\path\resume.pdf'
```

4. The controlled applicant mailbox receives the acknowledgment with the same reference. It has no application/resume attachments. A failed acknowledgment does not undo owner SMTP acceptance or justify resending. Record inbox receipt/time privately.

You may fill/review all five steps at the existing Careers page with the same synthetic data and select the dummy resume, but the live Submit button stays disabled. That is a separate UI test, not a connected browser-to-SMTP test. A later approved preview must preserve tester authentication without exposing the key in JavaScript; no such frontend deployment is authorized here.

## 5. Size limits and security/cleanup checks

The owner-verified PHP limits 10M upload / 16M POST exceed the application's 2 MiB resume and 3 MiB whole-request caps. The size checks above verify those lower caps. The default email budget is 5 MiB **after base64/MIME expansion**, with 64 KiB reserved overhead. **Network Solutions' account-specific maximum remains unconfirmed.** A successful small synthetic email does not prove near-limit delivery. Keep application limits unchanged until the provider confirms the applicable total-message and per-attachment limits; lower max_email_bytes if required. Do not change mail records or increase limits based solely on a successful small test.

After every completed test, inspect private File Manager:

- runtime/uploads and runtime/tmp must be empty. Test helper workspaces can exist while the Cron is still running; check afterward.
- runtime/fonts may persist (static fonts only); controls.json/controls.lock may persist (HMAC counters/status/expiry, no applicant content or raw IPs).
- tester-auth.json exists only during the two-hour test window, mode 0600. **Do not inspect its contents.** There is no copy in public files, config template, source archive or deployed JavaScript.
- Logs contain only fixed status/phase categories, opaque references and hashes. No passwords, keys, SMTP transcripts, bodies or filenames derived from real applicants. Verify request tracing is disabled with Namecheap.
- Public URLs /php.ini, /.user.ini, /.htaccess, /config.php, /runtime/ and /vendor/ must not expose contents or listings. A 403/404 is acceptable; remove temporary browser diagnostic pages and public ZIP copies, preserving application files.

Keep the existing recurring cleanup Cron. For a one-time cleanup verification with private output:

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/auth-cleanup-v2.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php cleanup > /home/carehihn/carelogic-private/runtime/logs/auth-cleanup-v2.log 2>&1; fi'
```

Expect CLEANUP_OK, but also verify immediate folder emptiness after success and rejection. Cleanup removes abandoned workspaces/uploads older than one hour; hosting backup retention is a separate issue. Do not delete delivery controls or rotate the existing HMAC secret during this test.

## 6. End the test and roll back safely

First set private enabled=false **and test_mode=false**. This blocks new requests; a request already authenticated/in flight can still finish, so check the mailbox before retries. Leave the frontend disabled. Remove every one-time diagnostic Cron Job. Then revoke the temporary credential:

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/auth-revoke-v2.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php tester-revoke > /home/carehihn/carelogic-private/runtime/logs/auth-revoke-v2.log 2>&1; fi'
```

Expect TESTER_AUTH_REVOKED and absence of runtime/tester-auth.json; remove the revoke Cron too. If the CLI is unavailable, disabling both flags immediately closes submissions, and you can delete just the private tester-auth.json through File Manager after ensuring no diagnostic jobs remain. Do not delete config.php, the existing HMAC secret, SMTP credentials, or delivery controls.

The new code is backward compatible with disabled mode; no need to restore the old unauthenticated test gate. If an update file is broken, keep both flags false and restore backed-up application files privately. Preserve your original IP-protected .htaccess, PHP settings, TLS, cleanup Cron, DNS and email configuration. If a credential was exposed, revoke it before continuing; never post it for troubleshooting.

## Results to report (no sensitive values)

- Missing/wrong tester authentication: 401; authenticated challenge: 200.
- Negative-control summary: PASS/FAIL and HTTP codes only.
- Actual owner email received; reference; both attachments readable; resume hash matches.
- Applicant acknowledgment received; temporary folders empty after completion.
- Both flags returned to false; tester credential revoked; diagnostic jobs removed.

Do not claim final production readiness until the account-specific SMTP size limit and connected approved browser test are also complete. Public activation and any frontend deployment still require owner approval. No subscriptions, services, dashboards or DNS/email changes are needed for this test.
