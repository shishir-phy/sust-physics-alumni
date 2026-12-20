<?php
/**
 * Copy this file to app/config.php and fill in your values.
 * app/config.php is ignored by git, so secrets never end up in the repository.
 */
return [
    'app' => [
        'name'     => 'SUST Physics Alumni Association',
        'short'    => 'SUST Physics Alumni',
        // Full URL of the site without a trailing slash, e.g. https://beta.sustphysicsalumni.org
        'url'      => 'http://localhost:8000',
        'env'      => 'production', // 'development' shows detailed errors
        'timezone' => 'Asia/Dhaka',
    ],

    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'cpaneluser_alumni',
        'user'     => 'cpaneluser_alumni',
        'pass'     => 'change-me',
        'charset'  => 'utf8mb4',
    ],

    'mail' => [
        // 'mail' uses PHP's mail() (works on most cPanel hosts).
        // 'log' writes emails to storage/logs/mail.log instead of sending (for local testing).
        'driver'    => 'mail',
        'from'      => 'no-reply@sustphysicsalumni.org',
        'from_name' => 'SUST Physics Alumni',
        // Where admin notifications (new registrations, payments) are sent.
        'admin_to'  => 'admin@sustphysicsalumni.org',
    ],

    'security' => [
        // Max failed logins per email+IP in 15 minutes before a temporary lockout.
        'max_login_attempts' => 5,
        // Set to true once the site runs on HTTPS.
        'secure_cookies'     => true,
        // "Keep me logged in" lasts this many days after the last visit.
        'remember_days'      => 60,
        // Without it, a login ends after this many hours of inactivity (or when the browser closes).
        'session_hours'      => 24,
    ],

    'uploads' => [
        'max_bytes' => 3 * 1024 * 1024, // 3 MB (images)
        'pdf_max_bytes' => 10 * 1024 * 1024, // 10 MB (PDF attachments)
    ],
];
