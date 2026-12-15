<?php
/**
 * Make an existing registered member an active, verified admin.
 * Usage (cPanel Terminal or SSH):  php bin/make-admin.php someone@example.com
 * No terminal? Run this in phpMyAdmin instead:
 *   UPDATE users SET role='admin', status='active', email_verified_at=NOW(), approved_at=NOW() WHERE email='someone@example.com';
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/app/bootstrap.php';

$email = strtolower(trim($argv[1] ?? ''));
if ($email === '') {
    exit("Usage: php bin/make-admin.php email@example.com\n");
}
$n = App\Core\DB::query(
    "UPDATE users SET role = 'admin', status = 'active', email_verified_at = COALESCE(email_verified_at, NOW()), approved_at = NOW() WHERE email = ?",
    [$email]
)->rowCount();
echo $n ? "$email is now an admin.\n" : "No member found with email $email. Register on the website first.\n";
