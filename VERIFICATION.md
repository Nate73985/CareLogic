# Verification record

Completed on November 5, 2026 (America/Phoenix).

- Production build: `node node_modules/next/dist/bin/next build --webpack` passed, including TypeScript and prerendering all pages.
- Standalone TypeScript: `node node_modules/typescript/bin/tsc --noEmit` passed.
- `node scripts/verify.mjs` passed against the production preview: 15 route/media responses, legacy permanent redirects, missing-page 404, CSP headers, wrong-origin rejection, and honest 503 responses when delivery credentials are absent.
- Browser: desktop homepage appearance reviewed; all six service photographs loaded successfully. Stock image CDN sizing and local fallback support are implemented.
- Browser: mobile menu opened and service navigation closed it; service detail navigation and FAQ expansion worked.
- Browser: video button opened “Video Coming Soon”; Escape closed the dialog and returned focus to the trigger.
- Browser: 390-pixel viewport services and contact layouts measured 375-pixel client and scroll widths (scrollbar accounted for), with no horizontal overflow after correcting image dimensions.
- Browser: contact form reviewed at 768-pixel tablet size; required labels and consent were present.
- Homepage screenshot saved as `preview.jpg`.

Not verified: actual email inbox receipt, private resume retrieval/expiration against live Supabase, provider failure/recovery, storage retention execution, real MP4/caption playback, or final client photography. These require configured external services or assets. The deployment guide records the remaining live checks. No publication, remote push, DNS changes, or real applicant submissions occurred.

Windows sandbox child-process/network isolation prevented the first default Turbopack attempt. The final webpack production build passed with approved normal process execution. Package scripts use webpack for reproducibility in this environment.

## Employment application update (November 27, 2026)

Implemented locally; not committed, pushed, or deployed. The public site remains at its prior version.

- 13 synthetic backend tests passed: strict form/signature/date validation, multiple/no employers, branded paginated Unicode PDF, valid/invalid PDF/DOC/DOCX handling, request/attachment budgets, no Content-Length protection, provider acceptance sequencing, no acknowledgment on owner failure, truthful partial acknowledgment failure, CORS/origin rejection, trusted-IP requirement, honeypot, rate/challenge failure, deterministic retry keys and email bodies.
- Final PDF newline/Unicode regression test passed after normalizing Windows line breaks and tabs.
- Worker deployment dry run passed; bundled size about 1 MiB compressed. No deployment occurred.
- TypeScript and production GitHub Pages export passed; 12 route/static asset checks passed.
- Local browser checks: required-field error summary and focus, progress through all five steps, resume selection, add/remove employer, no-history option, availability selection, reference entry, retained data on Back, review display, and disabled final submission with no provider configuration. Native date-picker automation in the in-app browser required keyboard interaction; valid-date rules were verified by automated schema tests.
- Mobile check at 390 px: no document horizontal overflow (375 px client and scroll widths including scrollbar). The availability table scrolls inside its card. Desktop form reviewed and screenshot saved under ignored tmp/screenshots/.
- Generated synthetic PDFs rendered and visually inspected for page layout, line wrapping, Unicode names, page footers, and signature/consent content. The three-page review sample is under ignored output/pdf/.

Not verified: real Cloudflare-hosted challenge behavior, live provider credentials/domain verification, actual inbox receipt or delivery event, and real applicant acknowledgment receipt. Follow EMPLOYMENT_APPLICATION.md before any launch. No applicant database, permanent file store, public resume URL, or actual applicant submission was created.

## GitHub source synchronization

All implementation updates and the supplied homepage image are committed together on feat/email-employment-application for review. That branch does not trigger the main-only Pages workflow. Deployment and live email verification remain pending approval and service configuration.
