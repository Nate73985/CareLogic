# CareLogic PHP backend: Namecheap cPanel installation

**Authenticated testing update:** Before any test-mode activation, use [AUTHENTICATED_TEST_INSTALLATION.md](AUTHENTICATED_TEST_INSTALLATION.md). Its independent short-lived tester credential is now required; earlier email/IP-only testing instructions are superseded.

**Local implementation only. Do not upload, run live email tests, push to main, or activate without deployment approval.** No DNS, nameserver, root-domain, MX, SPF, DKIM, DMARC or business mailbox changes are part of this installation. The existing forms subdomain and HTTPS are already provisioned, as confirmed by the owner.

## Package and prerequisites

Use `output/deployment/CareLogic-PHP-Backend.zip`. It contains all locked production Composer dependencies, licenses, PHP source, the public entry point, private configuration template, and these guides. It has no credentials or runtime data. The Next.js frontend changes remain in this repository and require a separately approved GitHub Pages publication. Do not place the PHP package in GitHub Pages `public/` or `out/`.

Owner-verified infrastructure: PHP 8.3; public document root `/home/carehihn/forms.carelogichealth.com`; hosting IP `198.54.116.232`; HTTPS valid; outbound TCP to Network Solutions succeeds on 587 and 465. TCP reachability does **not** establish authentication, sender permission, or inbox delivery. Required extensions: OpenSSL, mbstring, fileinfo, cURL, GD, ZIP, DOM/XML. Confirm DOM/XML too, since the PDF library requires it. Use a currently patched PHP 8.3 build.

Dependencies are installed locally with Composer and included in the ZIP; hosting SSH/Composer is not required. For a developer rebuild, run `composer install --no-dev --prefer-dist --no-scripts --no-plugins` in `backend-php`, run `composer audit --no-dev`, then `node scripts/package-php.mjs` from the repository root. Commit `composer.lock`; do not commit `vendor/`, `config.php` or `runtime/`.

## 1. Extract into the correct two folders

1. After approval, open Namecheap Hosting List → Go to cPanel → File Manager → Settings → Show Hidden Files.
2. Upload the ZIP to `/home/carehihn/`, **not** `public_html` or the forms document root. Extract there. Delete the uploaded ZIP after confirming extraction.
3. Private application: `/home/carehihn/carelogic-private/` containing `bootstrap.php`, `config.example.php`, `composer.json`, `composer.lock`, `src/`, `assets/`, `vendor/`, `bin/`.
4. Public files only: `/home/carehihn/forms.carelogichealth.com/index.php`, `.htaccess`, `.user.ini`. This is the already verified subdomain document root. Do not create a replacement root domain or alter its records. The entry point loads the private bootstrap from its sibling folder.
5. Confirm the private folder is outside **every** cPanel document root. Never copy credentials into a browser-reachable folder, even with an `.htaccess` rule.

## 2. PHP settings and permissions

In Select PHP Version, choose PHP 8.3 with the required extensions. Set memory to 256M, execution time to 120 seconds, upload limit 2M, post limit 3M, max file uploads 1, and disable session upload-progress recording. The supplied `.user.ini` includes the supported per-directory settings. **Namecheap must configure the effective web-PHP `upload_tmp_dir=/home/carehihn/carelogic-private/runtime/uploads` at the account/server PHP configuration level.** This is a PHP_INI_SYSTEM setting and cannot be set by `.user.ini`; ask hosting support to configure it if PHP Selector does not expose the effective setting. The endpoint fails closed unless the effective web upload directory matches this private folder. Per-directory settings may take several minutes to reload. Do not create a public phpinfo page.

Use private directories mode **0700**, private PHP/source/dependency/config files **0600**, public directory **0755**, and public files **0644**. PHP must run as the cPanel owner. Never use 0777. Keep `display_errors`, raw PHP error logging, SMTP debugging and request-body tracing disabled. The application records only fixed phase/category codes in `runtime/logs/events.log`, not raw exceptions or SMTP transcripts.

`.htaccess` disables directory listings, restricts request size, blocks dot/config/archive/log files, and sets no-store headers. Check the root, arbitrary directory URLs, and hidden-file URLs after installation. If an Apache directive causes HTTP 500, ask Namecheap to apply the equivalent server setting; do not remove protections silently. An invalid certificate must be repaired, never bypassed.

## 3. Initialize private configuration

Prefer cPanel Terminal. Confirm the CLI PHP binary is PHP 8.3; Namecheap commonly provides `/opt/alt/php83/usr/bin/php`. Verify with `-v` or ask support for the correct path. All commands below use that path.

```sh
/opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php init
```

Without Terminal, cPanel Cron Jobs can run this as a **one-time task**, redirecting output to `/home/carehihn/carelogic-private/runtime-init.log`. Read it through File Manager and remove the one-time cron immediately. Never expose an initialization or diagnostic PHP script through a URL. Cron output contains status codes only; disable cron email to avoid accidental forwarding.

`init` creates private runtime folders and a mode-0600 `config.php` with a cryptographically random HMAC secret and **blank credentials**. It never prints the secret and never overwrites an existing config. In File Manager, edit only the private `config.php`:

```php
'enabled' => false,
'test_mode' => false,
'test_applicant' => '',
'smtp' => [
  'host' => 'netsol-smtp-oxcs.hostingplatform.com',
  'port' => 587,
  'encryption' => 'starttls',
  'username' => 'CONFIRMED SMTP USERNAME',
  'password' => 'PRIVATE SMTP PASSWORD',
  'from' => 'CONFIRMED AUTHORIZED SENDER ADDRESS',
  'name' => 'CareLogic Careers',
],
```

Keep the generated secret and all other template keys. Escape PHP single quotes/backslashes correctly when editing string values. Do not paste secrets into chat, command arguments, GitHub, browser JavaScript, support screenshots or logs. No default SMTP username/from is assumed. Confirm exact username, password/app-password requirements, authorized From address and mailbox sending limits with Network Solutions. If this account cannot authenticate or is not permitted to send, stop; use another explicitly authorized existing Network Solutions sender after owner approval. Do not substitute PHP `mail()` or another provider.

## 4. Safe SMTP authentication and sender tests

Run separately, reviewing each result before continuing:

```sh
/opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php check
/opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php auth
/opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php send-test
```

These also work as one-time cron tasks, with output redirected to a private mode-0600 file. Remove each diagnostic task afterward. `check` verifies configuration/extensions; `auth` verifies the TLS certificate, STARTTLS and SMTP authentication without sending mail. `send-test` sends a fixed synthetic message **only** to info@carelogichealth.com, proving SMTP sender acceptance if successful. It cannot take arbitrary recipients. Debugging is off; failures emit only a numeric SMTP response code, not usernames, passwords or protocol transcripts. A 535 code commonly indicates credentials/authentication; a 550/553 can indicate sender/relay restrictions; confirm the actual cause with Network Solutions. Do not retry ambiguous sends automatically.

Check actual inbox receipt and spam/quarantine. Authentication alone does not verify sender permission; SMTP acceptance does not guarantee inbox delivery. Only if required by the provider, change both port to 465 and encryption to `smtps`, then repeat tests. Never disable certificate verification or use plaintext SMTP. No mail DNS changes are assumed or authorized.

## 5. Synthetic end-to-end backend test while public submission stays off

Set private `enabled=false`, `test_mode=true`, and `test_applicant` to a real email address controlled by the tester, different from info@carelogichealth.com. Test mode rejects all other applicant email addresses. The public frontend remains disabled.

```sh
/opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php e2e
```

This command obtains the real signed token over HTTPS from the forms endpoint, waits the minimum time, submits a complete synthetic application and generated synthetic PDF resume as multipart form data, and prints only acceptance/reference and the resume SHA-256 hash. It never reads actual applicant files. Confirm at **info@carelogichealth.com**: correct subject, permitted sender, applicant Reply-To, all PDF fields/consents/availability/references, readable pagination, intact attached resume, and matching SHA-256 after download. Confirm the applicant acknowledgment arrives afterward. Verify `runtime/uploads/` and `runtime/tmp/` are empty after processing. Repeat with a real synthetic DOC and DOCX resume during the controlled form test. Record results privately; do not put mailbox credentials or applicant files into GitHub.

Document checks are defense in depth, not an antivirus guarantee; use protected viewers for incoming resumes.

Local automated tests exercise validation parity, resume rejections, PDF completeness, attachment integrity before SMTP, rate limits, token checks, duplicate handling, error responses, acknowledgment ordering and temporary cleanup. They use mocked mail callbacks and do **not** establish live SMTP delivery. The CLI `e2e` verifies the live HTTP/SMTP path; a controlled five-step browser test is still required before general availability. For that test, an approved temporary preview build may enable the frontend while backend test mode restricts acceptance to the tester. Do not advertise or accept real applications during that controlled test. Test desktop/mobile, back/forward, multiple employers, references, availability, invalid fields, malformed/oversize/unsupported uploads, failure states and intact PDF/DOC/DOCX attachments.

## 6. Schedule cleanup and review hosting retention

Add one recurring cPanel Cron Job every 15 minutes:

```sh
/opt/alt/php83/usr/bin/php /home/carehihn/carelogic-private/bin/manage.php cleanup > /dev/null 2>&1
```

Normal shutdown and `finally` remove PHP uploads and per-request PDF temp files immediately. Hard crashes/power loss can leave files: cleanup removes only generated workspaces and upload files older than one hour. It purges expired controls and bounds the diagnostic log size. Exclude `runtime/tmp` and `runtime/uploads` from backup snapshots where possible; confirm Namecheap backup/access-log retention and who can access cPanel. Deletion removes files from the filesystem; it is not a guarantee of forensic overwrite or deletion from host backups.

Runtime `fonts/` contains only the bundled static font/cache. `controls.json` contains HMAC identifiers, counters, expiry times and delivery status for up to 24 hours, never application fields/resumes/raw IPs. This is not an applicant database. An exclusive lock and atomic state writes serialize duplicate protection. Unchanged submissions accepted in the last 24 hours are not emailed again. An uncertain SMTP outcome blocks automatic retries and advises contacting the hiring team. Changed data or expiry can produce another email; this is not an exactly-once delivery guarantee. Rate limits and signed tokens reduce abuse but are not proof of a human; monitor mailbox volume and contact the maintainer if abuse increases.

## 7. Approve and activate only after all tests pass

Before activation, approve the privacy notice, authorized mailbox access/MFA, email retention, backup handling and the recorded real inbox/attachment tests. Set private `test_mode=false` and `enabled=true`. After approval, set GitHub repository variables:

```dotenv
NEXT_PUBLIC_APPLICATION_ENDPOINT=https://forms.carelogichealth.com/
NEXT_PUBLIC_APPLICATION_ENABLED=true
```

The existing Pages workflow is preserved; only its public form configuration variable changes from Turnstile to the explicit enable flag. Publishing to main rebuilds the static frontend. No SMTP credentials go into GitHub. CORS permits exactly `https://carelogichealth.com` and `https://www.carelogichealth.com`; it does not configure www DNS or redirects. Cookies and credentials are omitted. The backend rejects non-HTTPS requests and uses only the server-provided REMOTE_ADDR, not untrusted forwarding headers.

Rollback: set private `enabled=false` and `test_mode=false` immediately; set the frontend enable variable false and rebuild after approval. The main website continues on GitHub Pages. Never restore the undeployed Worker to bypass an SMTP failure.

## Acceptance record (not yet completed live)

- [ ] Approved upload/deployment and controlled testing; all existing DNS/email configuration preserved.
- [ ] Correct private/public folders, modes, effective PHP upload temp path, HTTPS and directory-listing protection verified on Namecheap.
- [ ] SMTP username/authentication and authorized From confirmed; `auth` succeeds; setup test actually received.
- [ ] Synthetic HTTP application accepted; owner PDF includes every submitted field; downloaded PDF/DOC/DOCX resumes match originals.
- [ ] Applicant acknowledgment received only after owner SMTP acceptance.
- [ ] Five-step controlled browser test passes at mobile/desktop sizes; failure/validation messages truthful and accessible.
- [ ] Wrong origins, replay/expired tokens, honeypot, rate limits, unsupported/active/oversize documents reject safely.
- [ ] Temporary files removed on success/failure; cron installed; host/mailbox backup and retention reviewed.
- [ ] Final activation/publication separately approved, then tested once more on the live Careers page.

## References

- PHPMailer: https://github.com/PHPMailer/PHPMailer
- Dompdf: https://github.com/dompdf/dompdf
- Network Solutions account-specific SMTP settings: https://www.networksolutions.com/help/article/troubleshooting-issues-connecting-to-email
- Namecheap PHP selector: https://www.namecheap.com/support/knowledgebase/article.aspx/9417/2219/how-to-change-php-version-and-update-php-extensions-on-shared-servers/
