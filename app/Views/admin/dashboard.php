<?php $isAdmin = auth()['role'] === 'admin'; ?>
<h1><?= $isAdmin ? 'Dashboard' : 'EC dashboard' ?></h1>
<div class="stat-tiles">
    <?php if ($isAdmin): ?>
    <a class="tile<?= $stats['pending'] ? ' tile-attention' : '' ?>" href="<?= url('/admin/members?status=pending') ?>">
        <strong><?= $stats['pending'] ?></strong><span>Accounts waiting for approval</span>
    </a>
    <a class="tile<?= $stats['payments'] ? ' tile-attention' : '' ?>" href="<?= url('/admin/payments') ?>">
        <strong><?= $stats['payments'] ?></strong><span>Payments to verify</span>
    </a>
    <?php endif; ?>
    <a class="tile<?= $stats['jobs'] ? ' tile-attention' : '' ?>" href="<?= url('/admin/jobs?status=pending') ?>">
        <strong><?= $stats['jobs'] ?></strong><span>Job posts to review</span>
    </a>
    <a class="tile" href="<?= url('/admin/events') ?>">
        <strong><?= $stats['events'] ?></strong><span>Upcoming events</span>
    </a>
    <?php if ($isAdmin): ?>
    <a class="tile" href="<?= url('/admin/members?status=active&plan=subscribed') ?>">
        <strong><?= $stats['subscribed'] ?></strong><span>Subscribed members (<?= $stats['life'] ?> life)</span>
    </a>
    <a class="tile" href="<?= url('/admin/members?status=active') ?>">
        <strong><?= $stats['approved'] ?></strong><span>Approved accounts (incl. guests)</span>
    </a>
    <a class="tile" href="<?= url('/admin/members?status=unverified') ?>">
        <strong><?= $stats['unverified'] ?></strong><span>Haven’t confirmed email</span>
    </a>
    <?php endif; ?>
</div>
