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
            <a href="<?= url('/about') ?>"<?= nav_active('/about') ?>>About</a>
            <a href="<?= url('/committee') ?>"<?= nav_active('/committee') ?>>Committee</a>
            <a href="<?= url('/events') ?>"<?= nav_active('/events') ?>>Events</a>
            <a href="<?= url('/news') ?>"<?= nav_active('/news') ?>>News</a>
            <a href="<?= url('/jobs') ?>"<?= nav_active('/jobs') ?>>Jobs</a>
            <a href="<?= url('/directory') ?>"<?= nav_active('/directory') ?>>Directory</a>
            <a href="<?= url('/feed') ?>"<?= nav_active('/feed') ?>>Community</a>
            <a href="<?= url('/donate') ?>"<?= nav_active('/donate') ?>>Donate</a>
            <?php if (!$user): ?>
                <a href="<?= url('/login') ?>" class="nav-mobile-only<?= current_path() === '/login' ? ' active' : '' ?>">Log in</a>
            <?php endif; ?>
        </nav>
        <div class="header-actions">
            <?php if ($user): ?>
                <?php App\Core\View::partial('user-menu', ['user' => $user]); ?>
            <?php else: ?>
                <?php App\Core\View::partial('mode-toggle'); ?>
                <a href="<?= url('/login') ?>" class="header-login<?= current_path() === '/login' ? ' active' : '' ?>">Log in</a>
                <a href="<?= url('/register') ?>" class="btn btn-sm btn-accent header-join">Join</a>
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
            <p class="muted"><?= e(App\Core\Settings::get('contact_address')) ?></p>
            <?php if ($email = App\Core\Settings::get('contact_email')): ?>
                <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
            <?php endif; ?>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> SUST Physics Alumni Association</span>
        <span class="mode-switch" role="group" aria-label="Appearance">
            <span class="muted">Appearance</span>
            <button type="button" data-mode-set="auto">Device</button>
            <button type="button" data-mode-set="light">Light</button>
            <button type="button" data-mode-set="dark">Dark</button>
        </span>
    </div>
</footer>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
