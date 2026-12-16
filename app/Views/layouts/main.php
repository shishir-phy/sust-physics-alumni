<?php
/** @var string $content */
$user = auth();
$pageTitle = isset($title) && $title ? $title . ' | ' . config('app.short') : config('app.name');
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e(App\Core\Theme::current()) ?>" data-mode="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="Alumni association of the Department of Physics, Shahjalal University of Science and Technology (SUST).">
    <?php App\Core\View::partial('head-theme'); ?>
    <?php App\Core\View::partial('favicons'); ?>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= url('/') ?>" aria-label="SUST Physics Alumni Association: home">
            <?php App\Core\View::partial('brand', ['size' => 'header']); ?>
        </a>
        <nav class="main-nav" data-nav>
            <a href="<?= url('/about') ?>"<?= nav_active('/about') ?>><?= icon('info', 17, 'nav-icon') ?>About</a>
            <a href="<?= url('/committee') ?>"<?= nav_active('/committee') ?>><?= icon('users', 17, 'nav-icon') ?>Committee</a>
            <a href="<?= url('/events') ?>"<?= nav_active('/events') ?>><?= icon('calendar', 17, 'nav-icon') ?>Events</a>
            <a href="<?= url('/news') ?>"<?= nav_active('/news') ?>><?= icon('news', 17, 'nav-icon') ?>News</a>
            <a href="<?= url('/jobs') ?>"<?= nav_active('/jobs') ?>><?= icon('briefcase', 17, 'nav-icon') ?>Jobs</a>
            <a href="<?= url('/directory') ?>"<?= nav_active('/directory') ?>><?= icon('directory', 17, 'nav-icon') ?>Directory</a>
            <a href="<?= url('/feed') ?>"<?= nav_active('/feed') ?>><?= icon('message', 17, 'nav-icon') ?>Community</a>
            <a href="<?= url('/donate') ?>"<?= nav_active('/donate') ?>><?= icon('heart', 17, 'nav-icon') ?>Donate</a>
            <?php if (!$user): ?>
                <a href="<?= url('/login') ?>" class="nav-mobile-only<?= current_path() === '/login' ? ' active' : '' ?>"><?= icon('login', 17, 'nav-icon') ?>Log in</a>
            <?php endif; ?>
        </nav>
        <div class="header-actions">
            <?php if ($user): ?>
                <?php $unread = App\Core\Feed::unreadCount((int) $user['id']); ?>
                <a href="<?= url('/notifications') ?>" class="header-bell<?= $unread ? ' has-unread' : '' ?><?= current_path() === '/notifications' ? ' active' : '' ?>" title="Notifications" aria-label="Notifications<?= $unread ? ' (' . $unread . ' new)' : '' ?>">
                    <?= icon('bell', 19) ?>
                    <?php if ($unread): ?><span class="header-bell-count" aria-hidden="true"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
                </a>
                <?php App\Core\View::partial('user-menu', ['user' => $user]); ?>
            <?php else: ?>
                <?php App\Core\View::partial('mode-toggle'); ?>
                <a href="<?= url('/login') ?>" class="header-login<?= current_path() === '/login' ? ' active' : '' ?>"><?= icon('login', 17) ?>Log in</a>
                <a href="<?= url('/register') ?>" class="btn btn-sm btn-accent header-join"><?= icon('user-plus', 16) ?>Join</a>
            <?php endif; ?>
        </div>
        <button class="nav-toggle" aria-label="Menu" aria-expanded="false" data-nav-toggle>
            <span></span><span></span><span></span>
        </button>
    </div>
</header>

<main>
    <?php App\Core\View::partial('flash'); ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <div class="brand brand-footer">
                <?php App\Core\View::partial('brand', ['size' => 'footer']); ?>
            </div>
            <p class="muted">Connecting graduates of the Department of Physics, Shahjalal University of Science and Technology, Sylhet.</p>
        </div>
        <div>
            <h4>Explore</h4>
            <a href="<?= url('/events') ?>">Events</a>
            <a href="<?= url('/news') ?>">News</a>
            <a href="<?= url('/jobs') ?>">Job board</a>
            <a href="<?= url('/committee') ?>">Executive committee</a>
        </div>
        <div>
            <h4>Members</h4>
            <a href="<?= url('/membership') ?>">Membership &amp; fees</a>
            <a href="<?= url('/register') ?>">Create an account</a>
            <a href="<?= url('/directory') ?>">Alumni directory</a>
            <a href="<?= url('/donate') ?>">Donate</a>
            <a href="<?= url('/contact') ?>">Contact us</a>
        </div>
        <div>
            <h4>Contact</h4>
            <p class="muted footer-contact"><?= icon('map-pin', 16) ?><span><?= e(App\Core\Settings::get('contact_address')) ?></span></p>
            <?php if ($email = App\Core\Settings::get('contact_email')): ?>
                <a class="footer-contact" href="mailto:<?= e($email) ?>"><?= icon('mail', 16) ?><span><?= e($email) ?></span></a>
            <?php endif; ?>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> SUST Physics Alumni Association</span>
        <span class="mode-switch" role="group" aria-label="Appearance">
            <span class="muted">Appearance</span>
            <button type="button" data-mode-set="auto"><?= icon('monitor', 14) ?>Device</button>
            <button type="button" data-mode-set="light"><?= icon('sun', 14) ?>Light</button>
            <button type="button" data-mode-set="dark"><?= icon('moon', 14) ?>Dark</button>
        </span>
    </div>
</footer>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
