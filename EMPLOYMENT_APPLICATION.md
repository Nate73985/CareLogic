# Email-only employment application

**Status: frontend publication approved by the owner. The separate Worker and live email delivery remain unconfigured and unverified.** The Pages workflow publishes pushes to `main`. Backend deployment and activation require approved provider configuration and real inbox verification.

## Architecture and source application

The existing website is Next.js 16 / React / TypeScript. The site is a static export on GitHub Pages, with the production build targeting https://carelogichealth.com/ (migration requires approval; see GITHUB_PAGES.md). GitHub Pages cannot execute the application backend.

The five-step client form lives in `src/components/employment-application.tsx`. A separate Cloudflare Worker at `serverless/index.ts` exposes `POST /apply`. Cloudflare and Resend are infrastructure providers; owners receive applications in their existing inbox and do not need a recruitment dashboard, applicant database, or file-storage account.

The six-page `Application Form-Carelogic (1).pdf` supplied by the client was reviewed. The public form carries over relevant personal, education, work history, reference, and availability information. It excludes the PDF's SSN, birth date, driver's-license details, conviction/background authorization, medical/drug-screening consents, and employer-only evaluation sections. Those office/background workflows remain separate; the source PDF is not published or attached to applicants' emails.

## Data flow

1. Applicants complete five steps in browser memory. There is no localStorage/sessionStorage persistence or draft database. Navigating away may lose progress. Fields remain disabled until JavaScript is ready, and the form uses POST rather than falling back to a GET query containing personal data.
2. The browser sends one bounded multipart request over HTTPS to the configured Worker. The Worker checks the exact Origin, trusted Cloudflare client IP, honeypot, global/IP/email rate counters, and a server-validated Turnstile token including hostname and action.
3. Shared strict Zod schemas validate the entire application, electronic signature, consents, and availability. Unknown screening fields are rejected. Current-employer permission is recorded; no automatic hiring decision is made.
4. Resume bytes are held in memory. Validation checks extension, MIME type, size, container/signature, PDF parsing, Word container markers, DOCX central-directory sizes, and common macro/active-content markers. This is defense in depth, **not an antivirus guarantee**. Authorized owners should open documents in protected viewers. The app never executes documents or extracts them to disk.
5. The Worker generates a branded, paginated PDF with an embedded, open-license Noto Sans font. The original text is retained, with Unicode coverage checked rather than silently dropping characters. Unsupported characters return an accessible alternative-method message. Certification, consent texts/version, applicant-entered signature date, and typed signature are included. The provider receipt timestamp supplies the actual delivery processing record; client-entered date is not an independently authenticated time or identity proof.
6. Resend receives the PDF and resume as base64 attachments addressed **only to info@carelogichealth.com**. The subject includes the applicant's name and position. Reply-To uses the validated applicant email. No public resume URLs are created.
7. Only after Resend accepts the owners' message is an acknowledgment attempted. Confirmation says “accepted for delivery,” not “delivered to the inbox.” An acknowledgment failure does not make the applicant resend an already accepted application.

The Worker creates no database records, applicant dashboard, durable queue, object-store files, or permanent server files. Request bodies, PDF bytes and resumes exist temporarily in request memory and become eligible for collection when processing ends. Only salted hashes are used as short-lived rate-counter keys. Worker observability is disabled; code does not log application contents, original filenames, tokens, raw IPs, or provider payloads.

## Limits and failure handling

- Resume: 2 MiB, PDF/DOC/DOCX only; unencrypted and without identified active content/macros.
- Entire multipart request: 3 MiB, enforced while reading, including requests without Content-Length.
- Application JSON: 90,000 characters, with individual field/array limits.
- Employers: up to six; no previous employment is supported. References: one to three, with a contact method each.
- Availability: all seven days / four named shifts, unique selections; weekly hours 1–80. Availability is not an eligibility score.
- DOCX: at most 1,500 archive entries / 8 MiB expanded total / 4 MiB per entry; encrypted files, macros and embedded objects are rejected before decompression.
- PDF resumes: unencrypted, up to 100 pages, with common script/launch/embedded-file markers rejected.
- Email budget: `MAX_EMAIL_BYTES`, default 5 MiB after base64 expansion plus 64 KiB reserved MIME overhead; configuration is capped at 8 MiB. Oversize submissions return 413 before email transmission, with a message to reduce the resume. There is no file-link fallback.
- Rate limits: 3 attempts per minute per protected IP/email key, 30 total per minute per Cloudflare location. Cloudflare's rate binding is per-location/eventually consistent, not a strict global quota. Configure account-level spend/abuse protections before launch.
- Provider requests time out. A provider rejection or network ambiguity does not trigger a false success. Only safe transient HTTP errors receive one immediate retry with the same idempotency key.
- An unchanged application and resume generate deterministic attachment bytes and provider idempotency keys. Resend documents a 24-hour window. This protects retries after an uncertain response without maintaining a local applicant database. Changing data, choosing a different resume, refreshing the application, or retrying after the window can constitute a new submission. Contact owners before starting a new application if uncertain.

## Configure frontend (public values only)

Use `.env.local` for local preview. For Pages, set **repository variables** used by the workflow:

```dotenv
NEXT_PUBLIC_APPLICATION_ENDPOINT=https://carelogic-applications.<account>.workers.dev/apply
NEXT_PUBLIC_TURNSTILE_SITE_KEY=<public site key>
```

Both values are intentionally public. Blank values render all five steps but disable final submission and explain that delivery is not configured. Never put a Resend API key, Turnstile secret, salt, or Cloudflare API token in a `NEXT_PUBLIC_*` variable or repository variable consumed by frontend code. Next.js inlines public values at build time; rebuild the frontend when either changes.

## Configure Worker (after approval)

`serverless/wrangler.jsonc` is the deployment configuration. Use a Cloudflare Workers plan supporting the configured 10-second CPU budget for PDF generation (typically Workers Paid); no service has been purchased. The dry run bundles only; it is not a deployment. There are no KV, D1, R2, or durable-storage bindings.

Set non-secret values in Wrangler:

| Variable | Purpose |
|---|---|
| `ALLOWED_ORIGINS` | Exact comma-separated frontend origins: `https://carelogichealth.com,https://nate73985.github.io` for the domain migration. Origins have no path or trailing slash. Deploy the Worker configuration only after approval and add the custom hostname to the Turnstile widget before enabling submissions. |
| `MAIL_FROM` | Verified authenticated sender, e.g. `CareLogic Careers <careers@carelogichealth.com>` |
| `MAX_EMAIL_BYTES` | Conservative combined encoded email budget; default `5242880` |

Store secrets using Wrangler's prompts, never shell arguments or source files:

```powershell
pnpm exec wrangler secret put RESEND_API_KEY --config serverless/wrangler.jsonc
pnpm exec wrangler secret put TURNSTILE_SECRET_KEY --config serverless/wrangler.jsonc
pnpm exec wrangler secret put RATE_LIMIT_SALT --config serverless/wrangler.jsonc
```

Generate a random salt of at least 32 characters with a password manager. Restrict API-key scope and account access. Keep rate-binding namespace IDs unique within the account. Review Cloudflare operational logs/traces and external error trackers so that no request body or application content is captured. Do not enable payload logging.

Create a Turnstile managed widget for the actual approved frontend hostname(s). The client sets `action: employment`; the Worker requires this action and a matching hostname. Do not use testing site/secret keys in production. Turnstile tokens are single-use and expire after five minutes; the widget resets after errors/retries.

After owner approval and infrastructure configuration:

```powershell
pnpm exec wrangler deploy --config serverless/wrangler.jsonc
```

Record the HTTPS endpoint, set the two public frontend variables, complete synthetic live tests below, and publish frontend changes only after approval. No DNS or custom-domain changes are necessary for a `workers.dev` endpoint.

## Resend domain verification and mailbox security

1. Create/use an authorized Resend account and a domain the business controls. Keep the existing destination inbox as `info@carelogichealth.com`.
2. Add the sending domain in Resend. Copy the exact SPF and DKIM DNS records Resend provides into the domain's DNS after approval. Never invent records or overwrite the business's existing mail configuration. Avoid duplicate SPF records; consult the current mail/DNS administrator when necessary.
3. Wait until Resend reports the sending domain verified. Configure an aligned MAIL_FROM address. Configure and review DMARC with the domain owner/mail administrator. The applicant email belongs only in Reply-To, never From.
4. Use a sending-only API key scoped to the approved domain where supported. Keep it in Worker secrets.
5. Restrict the receiving mailbox to authorized owners/hiring staff, enable MFA, review forwarding/delegation rules, and use protected document viewing. Agree a retention/deletion procedure for application emails, attachments, provider records and mailbox backups before collecting real applications.

## Provider retention and privacy

No permanent storage in the Worker does **not** mean no third-party retention. Resend's current standard-plan documentation states 30-day email/log retention and seven-day backups; enterprise settings differ. Its idempotency records persist for 24 hours. Receiving mailbox retention/backups are separately controlled by the business/mail provider. The inline applicant notice and privacy page disclose these differences and that email is not end-to-end encrypted. Review provider agreements/regions and the applicant notice with the business before launch. The form must not collect sensitive screening data; background screening is a separate process.

## Local tests and preview

```powershell
pnpm install --frozen-lockfile
pnpm test:application
pnpm typecheck
pnpm worker:check
pnpm build:pages
node scripts/verify-pages.mjs
pnpm dev
```

`pnpm-workspace.yaml` explicitly allows only esbuild/workerd package build scripts. Tests use synthetic applicants and mocked external providers; they never send real email. The generated test PDF is under ignored `tmp/pdfs/`. Do not move any actual applicant data or resumes into this repository.

For local Worker testing, copy `serverless/.dev.vars.example` to ignored `serverless/.dev.vars`, configure approved **test** credentials and exact local origins, then run `pnpm worker:dev`. Turnstile offers documented local test keys; use them only in a protected test environment. The deployed Worker relies on Cloudflare's trusted `CF-Connecting-IP`; do not expose a custom direct-origin server that trusts visitor-supplied versions of this header. The test suite supplies a synthetic header intentionally.

## End-to-end launch checklist (synthetic data only)

- [ ] Owner approves deployment, DNS work if needed, notices, mailbox access and retention.
- [ ] Navigate all five steps, use keyboard-only controls, Back, add/remove employers and references, select every availability day/shift; review on 390/768/1440 px screens.
- [ ] Confirm required fields, invalid email/dates/signature, no selected availability, missing contact methods, missing agreements, and no resume all prevent submission. Invalid fields should be announced and linked from the error summary.
- [ ] Confirm forms never place applicant details in URL queries; no-JavaScript fields and submit buttons remain disabled and provide an alternative-method notice.
- [ ] Test PDF, DOC, DOCX, empty/malformed/wrong-MIME documents, encrypted PDFs, identified scripts/macros, oversize resumes, decompression limits, and combined encoded attachment budgets.
- [ ] Verify a real synthetic submission through the deployed Worker: Resend acceptance **and delivery event**, actual receipt at info@carelogichealth.com, correct Reply-To and subject, readable PDF, correct complete data, signature/consents, and a usable attached resume.
- [ ] Confirm the applicant acknowledgment arrives only after owners' acceptance, has no resume or personal application attachment, and contains an opaque reference. Check spam/quarantine.
- [ ] Expire/replay Turnstile tokens, use a wrong origin/hostname/action, fill the honeypot, exceed rate counters, and invalidate provider credentials. No false success or acknowledgment should follow a rejected owners' email.
- [ ] Simulate an uncertain response and retry unchanged data: provider idempotency should prevent duplicate owners' emails inside 24 hours. If only the acknowledgment fails, UI should preserve success and advise against resubmitting.
- [ ] Check logs, analytics, GitHub history, browser storage, public export and URLs contain no applicant content, resumes or credentials. Inspect provider and mailbox policies separately.
- [ ] Confirm no old Supabase storage endpoint or private-file-link workflow remains active. `/api/careers` now returns 410; use only the new endpoint.

**Real inbox delivery has not been tested or certified.** No live credentials are bundled, and no account, domain, Worker, or frontend deployment is created by the tests.

## Authoritative references

- https://developers.cloudflare.com/turnstile/get-started/server-side-validation/
- https://developers.cloudflare.com/workers/runtime-apis/bindings/rate-limit/
- https://resend.com/docs/dashboard/emails/attachments
- https://resend.com/docs/dashboard/domains/introduction
- https://resend.com/security/gdpr
- https://resend.com/changelog/batch-idempotency-keys
