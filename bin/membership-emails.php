<?php
/**
 * Daily membership check: emails members whose subscription status changed with time
 * (a General year ended and renewal is due, or the grace period ended and it expired).
 *
 * Set it up once in cPanel > Cron Jobs, "Once Per Hour" (it only emails each change once):
 *   php /home/CPANELUSER/public_html/bin/membership-emails.php >/dev/null 2>&1
 * (use the path where the site's files are; "which php" in cPanel Terminal gives the PHP path
 *  if plain "php" is not found, e.g. /usr/local/bin/php)
 *
 * Options:
 *   --limit=N   most emails to send in one run (default 100; the rest go on the next run)
 *   --dry-run   show who would be emailed, change nothing
 *
 * The first run only records everyone's current status; emails start with the next change.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/app/bootstrap.php';

$limit = 100;
$dryRun = false;
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $mm)) {
        $limit = max(1, (int) $mm[1]);
    } elseif ($arg === '--dry-run') {
        $dryRun = true;
    } else {
        exit("Usage: php bin/membership-emails.php [--limit=N] [--dry-run]\n");
    }
}

$r = App\Core\MembershipNotice::runDaily($limit, $dryRun);
printf(
    "%sChecked %d accounts: %d emailed, %d recorded without email (first check), %d left for the next run.\n",
    $dryRun ? '[dry run] ' : '', $r['checked'], $r['emailed'], $r['recorded'], $r['left']
);
