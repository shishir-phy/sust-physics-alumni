<?php
$headings = [
    400 => 'Bad request', 403 => 'You don’t have access to this page', 404 => 'Page not found',
    405 => 'Not allowed', 413 => 'Too large', 419 => 'Session expired', 500 => 'Something went wrong',
];
?>
<section class="container narrow error-page">
    <p class="error-code"><?= e($code) ?></p>
    <h1><?= e($headings[$code] ?? 'Error') ?></h1>
    <p class="muted"><?= e($message ?: ($code === 404 ? 'The page you were looking for doesn’t exist, or it may have moved.' : '')) ?></p>
    <a class="btn" href="<?= url('/') ?>">Back to home</a>
</section>
