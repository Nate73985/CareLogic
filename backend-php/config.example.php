<?php
declare(strict_types=1);
// Copy to /home/carehihn/carelogic-private/config.php, NEVER to the public folder.
return [
    'enabled' => false, // Enable only AFTER actual inbox/attachment/cleanup verification.
    'test_mode' => false, // Temporarily allow only test_applicant while enabled is false.
    'test_applicant' => '', // A real email address controlled by the tester; no real applicant data.
    'secret' => '', // At least 32 random bytes, hex encoded (64 characters). See bin/manage.php init.
    'allowed_origins' => ['https://carelogichealth.com', 'https://www.carelogichealth.com'],
    'smtp' => [
        'host' => 'netsol-smtp-oxcs.hostingplatform.com',
        'port' => 587,
        'encryption' => 'starttls', // Alternative: 465 and 'smtps', only after verification.
        'username' => '', // Confirm the exact SMTP username with Network Solutions.
        'password' => '', // Enter only in this private server file.
        'from' => '', // Confirm this sender is permitted by the authenticated account.
        'name' => 'CareLogic Careers',
    ],
    'max_resume_bytes' => 2097152,
    'max_email_bytes' => 5242880,
    'acknowledgment' => true,
];
