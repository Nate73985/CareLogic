# CareLogic Health

Next.js 16, React, TypeScript and Tailwind website. Hosting is GitHub Pages. The production build targets https://carelogichealth.com/ at the domain root; see GITHUB_PAGES.md for the approval-gated migration from the original GitHub project URL.

## Employment application update

The existing five-step form now has a PHP 8.3 / PHPMailer backend prepared for Namecheap Stellar and Network Solutions SMTP. The PHP backend and frontend have been enabled for the owner-approved controlled production test while temporary backend IP restrictions remain in place. The owner confirmed hosted backend delivery, attachment integrity and cleanup; the final direct browser test and unrestricted public release remain separate gates. No database, dashboard, Cloudflare or new subscription is needed.

See NAMECHEAP_INSTALLATION.md for the cPanel package and safe SMTP tests; PHP_MIGRATION_CHECKLIST.md lists retained/retired files. EMPLOYMENT_APPLICATION.md describes the active architecture.

## Local setup

Requires Node.js 22+ (Node 24 used here) and pnpm 11.25.0.

```powershell
cd C:\Users\natha\Desktop\CareLogic\CareLogicHealth
pnpm install --frozen-lockfile
# Copy only if .env.local does not already exist:
Copy-Item .env.example .env.local
pnpm dev
```

Open http://127.0.0.1:3000/careers. Keep NEXT_PUBLIC_APPLICATION_ENABLED=false to review the form safely with final submission disabled. For backend installation and isolated testing, see NAMECHEAP_INSTALLATION.md.

```powershell
pnpm test:application
pnpm typecheck
node scripts/package-php.mjs
pnpm build:pages
node scripts/verify-pages.mjs
```

The normal server build remains available via pnpm build / pnpm start. All SMTP secrets belong only in the private Namecheap config.php outside public document roots; never use NEXT_PUBLIC_ for a secret. Tests use synthetic data and mocked providers, never actual applicants or email delivery.

## Structure

- src/config/site.ts: company settings and supplied contact details.
- src/config/media.ts: all logos, photographs, video, poster and caption paths.
- src/config/application.ts: public endpoint and explicit enable flag.
- src/components/employment-application.tsx: five-step form and inline applicant privacy notice.
- src/lib/employment-schema.ts: shared client/server validation and consent text.
- backend-php/: active PHP validation, PDF, upload and SMTP implementation. serverless/ remains an undeployed historical reference.
- tests/application-php.test.ts and tests/php-http-smoke.mjs: PHP/schema, PDF, attachment, rate-limit, failure and HTTP boundary tests.
- MEDIA_REPLACEMENT_GUIDE.md and ASSET_CHECKLIST.md: client media instructions and remaining approvals.
- GITHUB_PAGES.md / DEPLOYMENT.md: hosting details.

Keep .env.local, .dev.vars, resumes, applicant samples and generated PDFs out of GitHub. Local synthetic artifacts under tmp/ and output/ are ignored. The website still uses clearly labeled stock photography; its logo and organization video were supplied by the client.
