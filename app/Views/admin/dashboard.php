<h1>Dashboard</h1>
<div class="stat-tiles">
    <a class="tile<?= $stats['pending'] ? ' tile-attention' : '' ?>" href="<?= url('/admin/members?status=pending') ?>">
        <strong><?= $stats['pending'] ?></strong><span>Members waiting for approval</span>
    </a>
    <a class="tile<?= $stats['payments'] ? ' tile-attention' : '' ?>" href="<?= url('/admin/payments') ?>">
        <strong><?= $stats['payments'] ?></strong><span>Payments to verify</span>
    </a>
    <a class="tile<?= $stats['jobs'] ? ' tile-attention' : '' ?>" href="<?= url('/admin/jobs') ?>">
        <strong><?= $stats['jobs'] ?></strong><span>Job posts to review</span>
    </a>
    <a class="tile" href="<?= url('/admin/members?status=active') ?>">
        <strong><?= $stats['active'] ?></strong><span>Active members</span>
    </a>
    <a class="tile" href="<?= url('/admin/members?status=unverified') ?>">
        <strong><?= $stats['unverified'] ?></strong><span>Haven’t confirmed email</span>
    </a>
</div>
