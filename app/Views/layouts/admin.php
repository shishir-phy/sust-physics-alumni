<?php
/** @var string $content */
$user = auth();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e(App\Core\Theme::current()) ?>" data-mode="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e(($title ?? 'Admin') . ' | Admin | ' . config('app.short')) ?></title>
    <?php App\Core\View::partial('head-theme'); ?>
    <?php App\Core\View::partial('favicons'); ?>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="brand" href="<?= url('/admin') ?>">
            <img src="<?= asset('img/favicon.svg') ?>" alt="" width="36" height="36">
            <span><strong><?= $user['role'] === 'admin' ? 'Admin' : 'EC panel' ?></strong><small>SUST Physics Alumni</small></span>
        </a>
        <div class="admin-tools">
            <?php App\Core\View::partial('mode-toggle'); ?>
            <button type="button" class="admin-nav-toggle" data-admin-nav-toggle aria-expanded="false" aria-controls="admin-nav"><?= icon('menu', 18) ?>Menu</button>
        </div>
        <nav id="admin-nav">
            <a href="<?= url('/admin') ?>"<?= current_path() === '/admin' ? ' class="active"' : '' ?>><?= icon('dashboard', 18) ?>Dashboard</a>
            <a href="<?= url('/admin/news') ?>"<?= nav_active('/admin/news') ?>><?= icon('news', 18) ?>News</a>
            <a href="<?= url('/admin/events') ?>"<?= nav_active('/admin/events') ?>><?= icon('calendar', 18) ?>Events</a>
            <a href="<?= url('/admin/jobs') ?>"<?= nav_active('/admin/jobs') ?>><?= icon('briefcase', 18) ?>Jobs</a>
            <?php $openReports = (int) App\Core\DB::value("SELECT COUNT(DISTINCT post_id) FROM feed_reports WHERE status = 'open'"); ?>
            <a href="<?= url('/admin/feed') ?>"<?= nav_active('/admin/feed') ?>><?= icon('message', 18) ?>Community<?= $openReports ? ' <span class="count-pill">' . $openReports . '</span>' : '' ?></a>
            <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= url('/admin/members') ?>"<?= nav_active('/admin/members') ?>><?= icon('users', 18) ?>Members</a>
                <a href="<?= url('/admin/payments') ?>"<?= nav_active('/admin/payments') ?>><?= icon('card', 18) ?>Payments</a>
                <a href="<?= url('/admin/bank-accounts') ?>"<?= nav_active('/admin/bank-accounts') ?>><?= icon('bank', 18) ?>Bank accounts</a>
                <a href="<?= url('/admin/committee') ?>"<?= nav_active('/admin/committee') ?>><?= icon('award', 18) ?>Committee</a>
                <a href="<?= url('/admin/advisers') ?>"<?= nav_active('/admin/advisers') ?>><?= icon('graduation', 18) ?>Advisers</a>
                <a href="<?= url('/admin/homepage') ?>"<?= nav_active('/admin/homepage') ?>><?= icon('image', 18) ?>Homepage photos</a>
                <a href="<?= url('/admin/settings') ?>"<?= nav_active('/admin/settings') ?>><?= icon('settings', 18) ?>Settings</a>
            <?php endif; ?>
            <hr>
            <a href="<?= url('/') ?>"><?= icon('external', 18) ?>View site</a>
            <form method="post" action="<?= url('/logout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="link-button"><?= icon('logout', 18) ?>Log out (<?= e($user['full_name']) ?>)</button>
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
