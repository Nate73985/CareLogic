# GitHub Pages deployment and custom domain migration

Production target: https://carelogichealth.com/ (domain root).
The migration changes must be approved before pushing to main or deploying. DNS is managed separately; no DNS records were changed as part of this update.

## Build and verify locally

```powershell
node scripts/build-pages.mjs
node scripts/verify-pages.mjs
pnpm typecheck
pnpm test:application
```

The builder stages source in ignored `.pages-build/`, excludes server endpoints, and exports to ignored `out/`. It explicitly sets an empty `NEXT_PUBLIC_BASE_PATH` and `NEXT_PUBLIC_SITE_URL=https://carelogichealth.com`. Next.js uses an empty `basePath`; no asset prefix is needed. CSS, JavaScript, fonts, media and navigation resolve from `/`. Local development remains unchanged.

`public/CNAME` contains only `carelogichealth.com`. The builder also writes `out/CNAME` after export, ensuring every published artifact includes it. `.nojekyll` is included. Legacy URLs use root-relative static redirects and custom-domain canonical URLs. Sitemap, robots and structured data use the custom domain.

The verifier checks all service pages, internal links and static assets, generated CSS font/image references, legacy redirects, the careers form, sitemap/robots, CNAME, API exclusion, and stale `/CareLogic` paths across generated HTML, CSS and JavaScript.

## Existing workflow and approval

`.github/workflows/pages.yml` remains the GitHub Actions build/upload/deploy workflow. It runs the builder and verifier, uploads `out/`, then deploys with `actions/deploy-pages`. Every push to main automatically deploys: **do not push this migration to main until the owner approves deployment**.

After approval:

1. Review and push the changes, then confirm the Pages workflow succeeds.
2. In repository Settings → Pages, retain GitHub Actions as the source and set Custom domain to `carelogichealth.com`. A CNAME file in an Actions artifact records the intended domain but does not replace this repository setting.
3. Have the domain administrator confirm DNS separately. Do not change records without approval. Enable Enforce HTTPS once GitHub offers a valid certificate.
4. Verify https://carelogichealth.com/ and direct visits to `/about/`, `/services/`, each service detail, `/careers/`, `/contact/`, and `/privacy-policy/`. Test refresh, mobile navigation, images, video playback, Google Maps, phone/email links and legacy redirects.
5. Check browser Network for missing CSS/JS/fonts/images and Console for errors. GitHub's project URL may redirect to the custom domain once configured; the root-domain build is intentionally no longer a `/CareLogic/` build.

## Forms and static hosting

GitHub Pages cannot execute backend code. Contact details and Maps remain static. Careers retains its separate email-only endpoint and POST behavior; the frontend enable flag is true for the owner-approved controlled production test. Hosted backend delivery was confirmed by the owner; the direct browser test and unrestricted public release remain gated by verification and approval.

The separate backend now uses PHP 8.3 on Namecheap and authenticated Network Solutions SMTP. NEXT_PUBLIC_APPLICATION_ENABLED=true was approved for controlled production testing after the owner confirmed backend SMTP/inbox/attachment tests. Retain the temporary backend IP restrictions until explicit final public-release approval. Set NEXT_PUBLIC_APPLICATION_ENDPOINT=https://forms.carelogichealth.com/. See NAMECHEAP_INSTALLATION.md and PHP_MIGRATION_CHECKLIST.md. No Turnstile key is used; PHP provides signed tokens, honeypot and rate limiting.

Pages does not execute Next.js response headers or server redirects. Static legacy redirect pages remain included; images are unoptimized static files or external CDN photos. Private environment files, credentials, resumes and applicant data must never be included in the uploaded artifact.
