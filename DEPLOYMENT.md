# Deployment instructions

The live frontend is a static Next.js export on GitHub Pages. The new employment application uses a separately hosted Cloudflare Worker with Resend delivery. GitHub Pages does not execute backend code.

**The owner approved merging and publishing the frontend update. The separate Worker remains undeployed and live email delivery unverified.** The existing .github/workflows/pages.yml automatically publishes pushes to main. Backend activation still requires approved provider configuration and real inbox testing.

Follow EMPLOYMENT_APPLICATION.md for the authoritative implementation, configuration, sending-domain verification, privacy and retention review, and synthetic live-delivery checklist. There is no applicant database, object store, or recruitment dashboard. Old Supabase/Upstash deployment instructions are superseded.

## Build and review before approval

```powershell
pnpm install --frozen-lockfile
pnpm test:application
pnpm typecheck
pnpm worker:check
pnpm build:pages
node scripts/verify-pages.mjs
```

worker:check performs a local bundle dry run only. The static build stages source in .pages-build/ and outputs out/; neither directory is committed. API code and server secrets are excluded from the Pages export.

## After explicit approval

1. Verify the Resend sending domain using its exact current SPF/DKIM instructions and review DMARC with the existing domain/mail administrator. Do not change DNS without approval.
2. Configure the Cloudflare Worker plan/CPU budget, origin allowlist, Turnstile widget, rate-limit bindings, verified sender, and secrets following EMPLOYMENT_APPLICATION.md. Use wrangler's interactive secret prompts; never put credentials in command arguments or public variables.
3. Deploy the Worker after approval and record its HTTPS /apply URL.
4. Set repository variables NEXT_PUBLIC_APPLICATION_ENDPOINT and NEXT_PUBLIC_TURNSTILE_SITE_KEY. These public values are read at build time; the Pages workflow passes them into the build. Never add Resend keys, Turnstile secrets, or rate salts here.
5. Test a synthetic application through the approved test frontend and deployed endpoint. Confirm provider acceptance, delivery event, and actual receipt of both attachments at info@carelogichealth.com. Verify acknowledgment sequencing and all failure cases. Do not certify delivery based on mocked tests.
6. Publish the approved frontend changes by pushing main. Confirm the Actions deployment and repeat a synthetic submission on the actual Pages frontend.
7. Review mailbox access, MFA, forwarding, document viewing, retention, backups, and provider agreements with authorized owners. No technical hiring dashboard is needed; owners work from their existing inbox.

The provider's HTTP acceptance is not proof of inbox delivery. Real sending credentials and live inbox verification remain outstanding. No service was purchased, DNS changed, endpoint deployed, or source pushed as part of this implementation update.
