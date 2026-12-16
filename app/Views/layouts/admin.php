<?php
/** @var string $content */
$user = auth();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e(($title ?? 'Admin') . ' | Admin | ' . config('app.short')) ?></title>
    <?php App\Core\View::partial('favicons'); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="brand" href="<?= url('/admin') ?>">
            <img src="<?= asset('img/favicon.svg') ?>" alt="" width="36" height="36">
            <span><strong><?= $user['role'] === 'admin' ? 'Admin' : 'EC panel' ?></strong><small>SUST Physics Alumni</small></span>
        </a>
        <nav>
            <a href="<?= url('/admin') ?>"<?= current_path() === '/admin' ? ' class="active"' : '' ?>>Dashboard</a>
            <a href="<?= url('/admin/news') ?>"<?= nav_active('/admin/news') ?>>News</a>
            <a href="<?= url('/admin/events') ?>"<?= nav_active('/admin/events') ?>>Events</a>
            <a href="<?= url('/admin/jobs') ?>"<?= nav_active('/admin/jobs') ?>>Jobs</a>
            <?php $openReports = (int) App\Core\DB::value("SELECT COUNT(DISTINCT post_id) FROM feed_reports WHERE status = 'open'"); ?>
            <a href="<?= url('/admin/feed') ?>"<?= nav_active('/admin/feed') ?>>Community<?= $openReports ? ' <span class="count-pill">' . $openReports . '</span>' : '' ?></a>
            <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= url('/admin/members') ?>"<?= nav_active('/admin/members') ?>>Members</a>
                <a href="<?= url('/admin/payments') ?>"<?= nav_active('/admin/payments') ?>>Payments</a>
                <a href="<?= url('/admin/bank-accounts') ?>"<?= nav_active('/admin/bank-accounts') ?>>Bank accounts</a>
                <a href="<?= url('/admin/committee') ?>"<?= nav_active('/admin/committee') ?>>Committee</a>
                <a href="<?= url('/admin/settings') ?>"<?= nav_active('/admin/settings') ?>>Settings</a>
            <?php endif; ?>
            <hr>
            <a href="<?= url('/') ?>">View site</a>
            <form method="post" action="<?= url('/logout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="link-button">Log out (<?= e($user['full_name']) ?>)</button>
            </form>
        </nav>
    </aside>
    <div class="admin-main">
        <?php App\Core\View::partial('flash'); ?>
        <?= $content ?>
    </div>
</div>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
