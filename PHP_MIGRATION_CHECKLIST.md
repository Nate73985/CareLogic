# Worker-to-PHP migration checklist

## Must remain

- `src/components/employment-application.tsx`: existing five-step design, review, fields, validation UI, availability grid, employers, references, upload and signature. Submission now uses signed PHP token and configurable endpoint.
- `src/lib/employment-schema.ts`: authoritative TypeScript field/validation contract. PHP mirror is `backend-php/src/Validation.php`; parity fixtures must pass when either changes.
- `src/config/application.ts`: public endpoint and explicit activation flag. No secrets.
- Existing media, homepage, services, navigation, root-domain configuration and CNAME. No visual redesign or domain changes.
- `.github/workflows/pages.yml`, `scripts/build-pages.mjs`, `scripts/verify-pages.mjs`: existing Pages build/upload/deploy pipeline; it never runs PHP. Only the public enable variable replaces the obsolete Turnstile key.
- `backend-php/` source, Composer lock, fonts/licenses and tests. Vendor dependencies ship in the local ZIP and stay out of Git.
- Updated applicant privacy notices matching Namecheap/Network Solutions and temporary processing.

## Retired from active submission

- `serverless/index.ts`, `worker.ts`, `wrangler.jsonc`, `assets.d.ts`: undeployed Cloudflare implementation; retained for historical review only. No deployed Worker needs deletion. Do not run the old deployment configuration.
- `serverless/pdf.ts` and `resume.ts`: old TypeScript implementations retained as layout/security references and offline legacy tests, not invoked by the PHP workflow.
- `serverless/.dev.vars.example`: obsolete credential template; never populate for production. Remove any unused local copies/secrets only after confirming no other task uses them.
- `wrangler` removed as a direct dependency; Worker dev/deployment scripts removed. Old transitive lockfile snapshots may remain until the next lockfile prune; they do not activate a runtime.
- Turnstile widget/script/key requirement and Cloudflare CSP sources removed from active frontend.
- `NEXT_PUBLIC_TURNSTILE_SITE_KEY`, Worker/Resend/Turnstile credentials: do not create them. Remove obsolete GitHub variables or provider tokens only after approval if any were created outside this repository.

## Local checks

```powershell
# PHP 8.3 plus Composer dependencies are required. Set PHP_BINARY if not on PATH.
node node_modules/tsx/dist/cli.mjs --test tests/application-php.test.ts
node node_modules/typescript/bin/tsc --noEmit --incremental false
node scripts/build-pages.mjs
node scripts/verify-pages.mjs
node scripts/package-php.mjs
```

`test:application` targets the new PHP integration. `test:application:legacy` is an optional offline regression suite using mocked Resend/Turnstile; passing it is not evidence that those services are used or deployed. PHP tests use synthetic records only. Generated PDFs and packages stay in ignored `tmp/` and `output/`.

## Production gate

Keep frontend `NEXT_PUBLIC_APPLICATION_ENABLED=false` or unset, private `enabled=false`, and `test_mode=false` until approved installation and controlled SMTP/inbox tests. The installation guide explains an isolated synthetic test mode and final activation. No real inbox delivery has been verified during local development. No code, credentials, infrastructure, DNS or live website changes are deployed by this migration work.
