# Email-only employment application

The active local implementation uses the existing five-step Next.js form on GitHub Pages and a PHP 8.3 endpoint on Namecheap, with authenticated Network Solutions SMTP. The owner confirmed hosted backend SMTP delivery, PDF fields, attachment integrity and cleanup. The PHP-compatible frontend is deployed and enabled for a controlled production browser test; temporary backend IP restrictions remain in place. Unrestricted public release still requires explicit approval.

See [Namecheap installation guide](NAMECHEAP_INSTALLATION.md) for private/public paths, credentials, SMTP checks, cPanel installation without SSH, retention, cleanup and activation gates. See [migration checklist](PHP_MIGRATION_CHECKLIST.md) for retained and retired files.

Application fields and validation remain in src/lib/employment-schema.ts; PHP validation mirrors them in backend-php/src/Validation.php. PDF sections preserve all personal details, qualifications, employers, current-employer permission, seven-day availability, references, consents and typed signature. No SSN, birth date, medical disclosure, driver's-license number or screening authorization is collected.

Applicants' notifications go only to info@carelogichealth.com. The permitted SMTP sender/username are explicit private settings. Applicant email is Reply-To, never From. Acknowledgment follows owner SMTP acceptance; acceptance does not guarantee inbox delivery. No dashboard, database or public resume URLs exist.

Limits: 2 MiB resume, 3 MiB request, 5 MiB default encoded email budget (maximum configured 8 MiB); PDF/DOC/DOCX content checks; DOCX expanded limit 8 MiB and 1,500 entries; PDF up to 100 pages. Checks are defense in depth, not an antivirus guarantee. Open attachments in protected viewers.

Private temporary uploads/PDF workspaces are deleted after processing; a 15-minute cron clears abandoned files older than one hour. Protected HMAC identifiers/counters/delivery states expire within 24 hours. Hosting backups and Network Solutions/mailbox retention require business review before launch. No applicant details or SMTP transcripts are logged.

Public configuration: NEXT_PUBLIC_APPLICATION_ENDPOINT=https://forms.carelogichealth.com/ and NEXT_PUBLIC_APPLICATION_ENABLED=true for the approved controlled production test. Local preview defaults remain false; retain backend IP restrictions until the final public-release approval. Server configuration: /home/carehihn/carelogic-private/config.php, outside all public document roots. Never commit credentials or private runtime material.
