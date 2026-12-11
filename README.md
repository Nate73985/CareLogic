# CareLogic Health

Next.js 16, React, TypeScript and Tailwind website. Hosting is GitHub Pages. The production build targets https://carelogichealth.com/ at the domain root; see GITHUB_PAGES.md for the approval-gated migration from the original GitHub project URL.

## Employment application update

The review branch feat/email-employment-application contains a five-step employment application, a separate Cloudflare email-only endpoint, and the supplied homepage image. The owner approved merging and publishing the frontend changes. The separate application backend remains unconfigured and undeployed; final submission stays disabled until its approved setup and real email verification are complete.

See EMPLOYMENT_APPLICATION.md for the complete architecture, provider setup, environment variables, privacy/retention notes, limits, local tests, and real inbox verification checklist.

Applications are generated as PDFs in memory and emailed with resumes to info@carelogichealth.com. No applicant database, dashboard, permanent file storage, or public resume URL is used. The old Supabase/Upstash flow was removed; the retired /api/careers endpoint returns 410. Live email delivery has not been tested with real credentials.

## Local setup

Requires Node.js 22+ (Node 24 used here) and pnpm 11.25.0.

```powershell
cd C:\Users\natha\Desktop\CareLogic\CareLogicHealth
pnpm install --frozen-lockfile
# Copy only if .env.local does not already exist:
Copy-Item .env.example .env.local
pnpm dev
```

Open http://127.0.0.1:3000/careers. Leave the two public application values blank to review the form safely with final submission disabled. For the separate local endpoint, see serverless/.dev.vars.example and run pnpm worker:dev.

```powershell
pnpm test:application
pnpm typecheck
pnpm worker:check
pnpm build:pages
node scripts/verify-pages.mjs
```

The normal server build remains available via pnpm build / pnpm start. All secrets belong only in Worker secrets or ignored serverless/.dev.vars; never use NEXT_PUBLIC_ for a secret. Tests use synthetic data and mocked providers, never actual applicants or email delivery.

## Structure

- src/config/site.ts: company settings and supplied contact details.
- src/config/media.ts: all logos, photographs, video, poster and caption paths.
- src/config/application.ts: public endpoint and Turnstile site key.
- src/components/employment-application.tsx: five-step form and inline applicant privacy notice.
- src/lib/employment-schema.ts: shared client/server validation and consent text.
- serverless/: email-only Cloudflare Worker, PDF generation, resume validation, and configuration.
- tests/employment.test.ts: validation, PDF, attachment, retry, rate-limit, and failure tests.
- MEDIA_REPLACEMENT_GUIDE.md and ASSET_CHECKLIST.md: client media instructions and remaining approvals.
- GITHUB_PAGES.md / DEPLOYMENT.md: hosting details.

Keep .env.local, .dev.vars, resumes, applicant samples and generated PDFs out of GitHub. Local synthetic artifacts under tmp/ and output/ are ignored. The website still uses clearly labeled stock photography; its logo and organization video were supplied by the client.
