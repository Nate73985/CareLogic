# Controlled CareLogic application test — cPanel without Terminal

**Authenticated testing update:** Before any test-mode activation, use [AUTHENTICATED_TEST_INSTALLATION.md](AUTHENTICATED_TEST_INSTALLATION.md). Its independent short-lived tester credential is now required; earlier email/IP-only testing instructions are superseded.

## What is verified, and what this phase will prove

The owner confirmed PHP 8.3.37, HTTPS, private upload-directory settings, SMTP authentication and actual setup-email receipt. This guide does not reclassify a setup email as a completed application test. We still need to prove multipart uploads, field completeness, attachment integrity, cleanup and failure behavior on the hosted endpoint.

No deployment, public activation, DNS change or new service has been performed by preparing this guide. Do not publish the local frontend changes without approval. No SMTP password, HMAC secret or issued security token belongs in GitHub, deployed JavaScript, query strings, screenshots, HAR exports or public logs.

**Two separate tests are possible now:** fill and review all five steps of the existing disabled Careers form; and run a private CLI diagnostic through Cron to submit a complete synthetic application to the real PHP endpoint. They are not the same as a connected five-step browser-to-SMTP test. The current Next.js enable flag is compiled into JavaScript. The disabled live form cannot submit to PHP until a controlled preview is explicitly approved and built with the new PHP integration. Do not remove a disabled button, edit live JS or put a bypass token in the frontend to get around that gate.

## 1. Make the test endpoint genuinely restricted

In private `/home/carehihn/carelogic-private/config.php`, keep `enabled=false`. The existing `test_mode` checks only the applicant email address; an email allowlist is **not authentication**. Before turning it on, restrict access to **the forms subdomain only** to the tester's current public IP and the hosting account's outbound IP as observed by the forms web server. Ask Namecheap to confirm the latter; do not assume that the inbound hosting IP 198.54.116.232 is also the outbound address. Include the relevant IPv6 address if your requests use IPv6. Avoid broad IP ranges.

Have Namecheap apply/verify a temporary `.htaccess` IP allowlist compatible with LiteSpeed. A standard Apache 2.4 pattern, added to the existing forms `.htaccess` without deleting its other protections, is:

```apache
# EXAMPLE ONLY: replace both documentation addresses with confirmed real IPs.
<RequireAny>
    Require ip 192.0.2.10
    Require ip 198.51.100.20
</RequireAny>
```

Never paste the example addresses literally into production. Back up the original `.htaccess` **outside the document root** first. Do not use cPanel IP Blocker as an allowlist: it normally creates deny rules. Test from another network (for example a phone on mobile data not using the tester Wi-Fi); requests to forms must return 403. The main carelogichealth.com site must remain available. If Namecheap cannot verify this isolation, leave test_mode=false and stop. Do not disable HTTPS or CORS to make a test pass. IP restrictions are temporary test infrastructure, not DNS or email changes. A shared outbound IP is not a substitute for a dedicated test login, but narrowing it plus the private known test email substantially limits this test window.

An address-bar 403 alone does **not** prove the IP rule, because PHP also rejects a missing Origin. From Windows PowerShell on both the permitted network and a different, non-permitted network, use this status-only request (response body/token is discarded):

```powershell
curl.exe --silent --show-error --output NUL --write-out "%{http_code}\n" --header "Origin: https://carelogichealth.com" "https://forms.carelogichealth.com/?action=challenge"
```

Before test_mode is enabled, expect 503 on the permitted network (the application is disabled) versus 403 on the non-permitted network. After restricted test mode is enabled, expect 200 versus 403. Have Namecheap verify the hosting outbound IP is permitted as well. Do not use curl -k or a verbose transcript. Testing the denied network from the same Wi-Fi is not a valid isolation check.

Once restriction is verified, set:

```php
'enabled' => false,
'test_mode' => true,
'test_applicant' => 'YOUR_CONTROLLED_TEST_MAILBOX',
```

Use an inbox you control, different from info@carelogichealth.com. Preserve existing SMTP credentials and secret; do not send them to anyone. Do not set NEXT_PUBLIC_APPLICATION_ENABLED=true. Do not change the website or deploy anything. The test email setting is private server configuration, not a security token.

## 2. Use one-run Cron commands safely

All examples use the PHP 8.3 path already used successfully. If the verified path differs, replace it consistently. Never put credentials in command text.

In cPanel → Cron Jobs, add a job scheduled once a minute temporarily (`* * * * *`). Use the **guarded command below**, not an unguarded every-minute send. The guard directory remains after execution and prevents subsequent runs. The `umask` makes new output private. Remove the Cron Job as soon as its output file appears. Do not remove an existing guard to retry an uncertain mail delivery.

For the actual application test:

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/e2e-once.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php e2e > /home/carehihn/carelogic-private/runtime/logs/e2e-test.log 2>&1; fi'
```

Read `/home/carehihn/carelogic-private/runtime/logs/e2e-test.log` using File Manager. Its expected lines contain CONFIG_OK, E2E_SMTP_ACCEPTED, an opaque reference and a SHA-256 hash. They never print the challenge token, applicant payload, password or secret. If the log says SETUP_FAILED, stop; ask the maintainer to diagnose the private setup, not to enable debugging publicly. Do not publish logs; share only redacted status lines when needed. Cron email should be disabled so even these private results are not forwarded automatically.

One-run guards are directories, not applicant data. Keep them until results are reviewed. A repeated `manage.php e2e` run changes submittedAt and generates a new resume; it is a **new synthetic application**, not an idempotency test.

## 3. Prepare synthetic data and complete the five-step UI

Create a small, unencrypted, macro-free `CareLogic-Test-Resume.pdf` locally using Word/LibreOffice or another existing editor. Contents: “SYNTHETIC TEST ONLY — CareLogic Setup Test. No real applicant information. Experience: demonstration home-care support. Education: demonstration certificate.” Do not merely rename a text file to PDF. Keep it under 2 MiB. Record its SHA-256 locally with PowerShell:

```powershell
Get-FileHash -Algorithm SHA256 -LiteralPath 'C:\path\CareLogic-Test-Resume.pdf'
```

Visit https://carelogichealth.com/careers/ and complete:

| Step | Synthetic entries |
|---|---|
| 1 — Personal | CareLogic Setup Test; the same controlled test mailbox; 617-555-0101; 100 Example Street, Braintree, MA 02184; position `TEST ONLY - Home Health Aide`; Part-time; 2027-01-02 |
| 2 — Qualifications | Example College, demonstration certificate, 2025; CPR demonstration certification; care coordination/communication skills; mobility support equipment; select the dummy PDF |
| 3 — Employment | Example Community Care; Care assistant; supported daily routines; May 2024–January 2026; Morgan Example; morgan@example.net; 617-555-0102; seeking another role; current employer permission Not applicable |
| 4 — Availability | 24 weekly hours; Monday Morning, Wednesday Afternoon, Saturday Overnight; arranged rides; Taylor Example, former colleague, Example Community Care, taylor@example.net, 617-555-0103 |
| 5 — Review | Verify every earlier value and resume filename; select all three consent checkboxes; signature `CareLogic Setup Test` |

Test Back/Continue, required-field errors, add/remove a second employer and reference, keyboard focus, mobile layout and the horizontally scrollable availability grid. The final button must remain disabled on the current live site. This proves the UI/review only, not browser-to-PHP delivery.

The private Cron `e2e` runner uses `bin/synthetic-application.json`, not the entries you just typed into the disabled browser form. Review that private JSON in File Manager; it already contains equivalent synthetic fields. You may change its position to `TEST ONLY - Home Health Aide` for easy inbox identification. Keep names/signature matching, valid dates, noticeVersion and all required keys. The runner replaces email with private test_applicant and adds the current UTC submission timestamp. It creates a genuine synthetic PDF resume itself, so its printed resume hash refers to that generated file—not your locally created dummy PDF.

## 4. Execute the real multipart/SMTP test

Run the guarded Cron command in section 2 once. It connects over verified HTTPS to the actual forms endpoint, sends Origin=https://carelogichealth.com, obtains an IP/origin-bound token in memory, waits four seconds, uploads the complete application JSON and a genuine PDF via multipart/form-data, and invokes the hosted PDF and SMTP processing. It does not weaken certificate verification or store/print its token.

Expected result is E2E_SMTP_ACCEPTED. Confirm **actual receipt** at info@carelogichealth.com. The subject contains the synthetic name and position. Check the configured From, Reply-To equal to your controlled test mailbox, opaque reference, server UTC timestamp and both attachments:

1. `Completed Employment Application.pdf` — inspect all personal fields, qualifications, each employer and supervisor, current-employer permission, every day/shift, hours, transportation, each reference, all consent text, signature, notice version, and applicant timestamp. Check every page for readable text, pagination and no clipping. Compare with the private JSON, accounting for the runner's email/time replacement.
2. `resume.pdf` — download locally and compute SHA-256 with Get-FileHash. It must exactly match synthetic_resume_sha256 printed in the private Cron log. Open it in a protected viewer.

Confirm the acknowledgment arrives in your controlled mailbox, with the same reference and no application or resume attached. SMTP acceptance alone is not evidence of final inbox receipt. Check spam/quarantine and provider delivery tracing if anything is missing. Do not rerun an uncertain send until the mailbox is checked.

## 5. HTTPS, CORS, validation and abuse controls

For repeatable negative tests without exposing tokens, a new **private CLI-only helper** is prepared locally at `backend-php/bin/test-controls.php`. It is not yet on Namecheap. After you choose to run these diagnostics, upload only that file to `/home/carehihn/carelogic-private/bin/test-controls.php`, permission 0600. Never put it in the forms document root. No replacement frontend or endpoint is required. It loads the existing private config, creates synthetic artifacts privately, never prints bodies/tokens, never requests a successful mail submission and deletes its workspace afterward.

Wait at least 65 seconds after any previous tests. With test_mode=true, enabled=false and the IP restriction still active, add this guarded one-time Cron Job:

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/controls-once.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/test-controls.php checks > /home/carehihn/carelogic-private/runtime/logs/controls-test.log 2>&1; fi'
```

Remove the Cron Job once the log appears. Expected results:

| Check | Expected HTTP result / observation |
|---|---|
| HTTPS challenge with allowed Origin | 200, certificate verification succeeds; token never printed |
| OPTIONS for carelogichealth.com and www | 204 and exact matching Access-Control-Allow-Origin; no credential allowance |
| Unapproved Origin | 403 and no Access-Control-Allow-Origin header |
| Wrong typed signature | 400 from PHP, even though frontend validation was bypassed |
| Extra SSN-like field | 400; strict schema rejects unsupported keys |
| Honeypot filled | 400 |
| Forged or expired token | 400 |
| PDF renamed .exe / wrong declared MIME | 400 |
| Resume 2,097,153 bytes | 413, even with PHP's 10M allowance |
| Whole multipart request greater than 3 MiB | 413, possibly from LiteSpeed before PHP |
| Repeated deliberately invalid requests | 429; no valid email submissions are used to trigger it |

Origin headers are spoofable by non-browser clients. CORS is not authentication; retain IP isolation during testing. The CLI preflight checks prove response headers, not browser enforcement; that final check belongs to the approved connected preview. A normal address-bar visit to forms sends no Origin and may correctly return 403. It is not a health check.

On unexpected status, stop and inspect only fixed private event categories/provider status lines. An unexpected 202 during a negative test is a failed safety test; check the inbox and do not activate. Wait 65 seconds after the rate-limit test before any other test. The per-IP/per-email send limit is three attempts/minute; successful unchanged retries may be deduplicated before that limiter. Do not use repeated `e2e` sends just to exercise throttling.

## 6. Attachment budgets and PHP limits

| Layer | Current requirement |
|---|---|
| Effective web PHP upload / POST | Owner-verified 10M / 16M; these exceed application caps |
| Application resume | Maximum 2,097,152 bytes (2 MiB) |
| Application request and supplied server rule | Maximum 3,145,728 bytes (3 MiB), including multipart overhead |
| Default application encoded email budget | 5,242,880 bytes (5 MiB), PDF + resume with MIME base64 expansion and 65,536-byte overhead allowance |

The larger PHP values do not raise application limits. The bundled .user.ini requests 2M/3M, but LiteSpeed may apply account-level values instead. Keep application caps unchanged. Confirm the supplied LimitRequestBody rule is enforced by LiteSpeed using the 3 MiB negative test. Parsing before PHP can consume uploads up to the server limit, so do not deliberately upload huge files.

For an email-budget rejection without asking SMTP to send an oversized email: while restricted test mode remains active, temporarily change private max_email_bytes from 5242880 to **1024**, wait 65 seconds, and run the helper's budget mode as a guarded one-time Cron:

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/budget-once.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/test-controls.php budget > /home/carehihn/carelogic-private/runtime/logs/budget-test.log 2>&1; fi'
```

Expect EMAIL_BUDGET PASS HTTP=413. Restore **5242880 immediately** and remove the Cron Job. Do not change SMTP passwords or disrupt the business mailbox to simulate an outage. SMTP refusal/acknowledgment failure/uncertain acceptance are already covered in local mocked tests; a live fault-injection test needs a separately approved isolated configuration, not invalidating real credentials.

The exact account-specific SMTP message-size and per-attachment limits have **not** been established merely by AUTH_OK or a small setup email. Ask Network Solutions to confirm both, including MIME/base64 overhead for this authenticated sender. Keep the configured budget below the lower applicable account limit. Do not assume public plan documentation applies to this account. During the approved connected browser test, use a valid near-2-MiB dummy PDF and confirm intact receipt; repeat supported PDF/DOC/DOCX uploads. Do not change mail DNS records to troubleshoot limits.

## 7. Verify cleanup and no public data exposure

After each completed diagnostic, inspect File Manager:

- `runtime/uploads/` must be empty.
- `runtime/tmp/` must have no job-* directories after processing. Cron e2e has its own temporary workspace while running; check only after completion.
- `runtime/fonts/` may remain; it contains static font/cache data only.
- `runtime/controls.json` and controls.lock may remain; controls contain HMAC identifiers, counts, expiry times and delivery status, not applicant fields, raw IPs, resumes or credentials. Do not publish them.
- Private logs must contain only fixed statuses/phases/categories, opaque references and test hashes. No exception traces, SMTP AUTH transcript, config values or request bodies.

Ensure the cleanup Cron runs every 15 minutes. It can safely be run once for verification with private output:

```sh
/bin/sh -c 'umask 077; if mkdir /home/carehihn/carelogic-private/runtime/cleanup-once.guard 2>/dev/null; then /opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php cleanup > /home/carehihn/carelogic-private/runtime/logs/cleanup-test.log 2>&1; fi'
```

Remove that one-time job afterward. CLEANUP_OK does not prove immediate deletion by itself: inspect the directories after each success/rejection too. Crash leftovers are removed after one hour. Do not delete controls.json to retry an uncertain delivery; that discards duplicate protection. Hosting backup deletion/retention is separate from filesystem deletion.

Check URLs such as `/config.php`, `/runtime/`, `/vendor/`, `/.user.ini` and `/.htaccess` on the **forms** domain from a permitted network. They must never return file contents or directory listings; 403/404 are acceptable. The private config is a sibling directory, not a URL. Verify there are no diagnostic PHP/info pages or uploaded ZIPs left in any document root. In File Manager remove only known temporary diagnostic files, keeping index.php/.htaccess/.user.ini. Ask Namecheap to confirm raw request-body logging is off. Do not publish Network/HAR captures, which can contain tokens and synthetic—and later real—application payloads.

The source repository must ignore backend-php/config.php, backend-php/runtime and .env.local. Any access review can verify filenames/status without printing secrets. No new token is built into client JavaScript; the short-lived runtime token delivered to an approved browser is a normal per-request anti-abuse value, not a persistent test bypass or SMTP/HMAC secret.

## 8. Finish testing and return to disabled state

After recording receipt, integrity, cleanup and negative-test results, set private enabled=false **and test_mode=false**. Leave the frontend enable flag unset/false. Remove one-time diagnostic Cron Jobs and the private test-controls.php helper if no longer needed; keep the scheduled cleanup job. Keep the test IP restriction until the production activation window. Do not remove normal TLS/CORS/upload protections.

Report only: opaque application reference; owner email received yes/no; both attachment names/hashes match yes/no; acknowledgment received yes/no; temporary folders empty yes/no; negative-test status summary. No credentials, secrets or token values are needed.

## Production activation checklist — only after successful tests and approval

- [ ] Real hosted synthetic application and acknowledgment received; all PDF fields and resume bytes verified.
- [ ] PHP/LiteSpeed request caps, provider message limits, cleanup, privacy/backup/mailbox access review complete.
- [ ] HTTPS/CORS and each negative test pass; no public diagnostic file or credential exposure.
- [ ] A separately approved preview using the new PHP frontend integration passes an actual five-step browser-to-PHP submission (desktop/mobile, PDF/DOC/DOCX, validation/errors). Retain backend test_mode and IP isolation throughout this test. Do not call the present split tests equivalent to that connected test.
- [ ] Preview assets/settings and any temporary origin/access rules are removed or returned to the approved production values.
- [ ] Owner explicitly approves public activation. Only then set private enabled=true/test_mode=false, remove temporary test IP restriction and deploy the approved frontend with NEXT_PUBLIC_APPLICATION_ENDPOINT=https://forms.carelogichealth.com/ and NEXT_PUBLIC_APPLICATION_ENABLED=true.
- [ ] Smoke-test the live flow once, keep the cleanup Cron, and monitor authorized mailbox receipt. No DNS, nameserver, MX or business-email changes are needed.

## Rollback

1. Immediately set private enabled=false and test_mode=false in File Manager. This blocks new submissions without waiting for a frontend rebuild.
2. Keep HTTPS, private files, CORS, cleanup and delivery-state controls intact. Check the inbox for any in-flight or uncertain deliveries before retries.
3. Leave/set frontend NEXT_PUBLIC_APPLICATION_ENABLED=false and rebuild only after approval; do not reintroduce the Worker or expose credentials as a fallback.
4. Restore a known-good forms-only .htaccess if its test access rule caused a problem. Do not alter the root website DNS or mail records.
5. Stop diagnostic Cron Jobs; keep the cleanup job. Retain redacted incident references and provider timestamps privately.

## References

- Namecheap forms-only IP restrictions: https://www.namecheap.com/support/knowledgebase/article.aspx/9536/29/how-to-block-ips-from-accessing-your-website/
- cPanel Apache IP allowlist: https://support.cpanel.net/hc/en-us/articles/1500001553741-How-to-restrict-access-to-a-website-by-IP
- Network Solutions public plan comparison (not account-specific confirmation): https://www.networksolutions.com/email-account/popup-email-comparison.jsp
