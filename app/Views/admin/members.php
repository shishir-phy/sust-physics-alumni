<?php
use App\Core\Membership;
$plans = ['' => 'Any membership', 'subscribed' => 'Subscribed (General + Life)', 'life' => 'Life', 'expired' => 'Expired', 'nonmember' => 'Non-member (never subscribed)'];
$tabs = ['pending' => 'Waiting for approval', 'unverified' => 'Email not confirmed', 'active' => 'Active', 'suspended' => 'Suspended', 'rejected' => 'Rejected', 'all' => 'All'];
?>
<div class="admin-head">
    <h1>Members</h1>
    <form method="get" action="<?= url('/admin/members') ?>" class="search-form" data-live role="search">
        <input type="hidden" name="status" value="<?= e($status) ?>">
        <select name="plan" aria-label="Membership">
            <?php foreach ($plans as $k => $label): ?>
                <option value="<?= e($k) ?>"<?= $plan === $k ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email, session, reg. no.">
        <button class="btn btn-sm" type="submit">Search</button>
    </form>
</div>
<div data-live-results aria-live="polite">
<nav class="tabs">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="<?= url('/admin/members?' . http_build_query(array_filter(['status' => $key, 'q' => $q, 'plan' => $plan]))) ?>"<?= $status === $key ? ' class="active"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<p class="muted small"><?= $total ?> member<?= $total === 1 ? '' : 's' ?></p>

<?php if ($members): ?>
<div class="table-wrap">
<table class="table">
    <thead>
        <tr><th>Name</th><th>Session</th><th>Degree</th><th>Country</th><th>Status</th><th>Membership</th><th>Registered</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($members as $m): ?>
        <tr>
            <td>
                <strong><?= member_link($m['id'], $m['full_name']) ?></strong><br>
                <span class="muted small"><?= e($m['email']) ?></span>
            </td>
            <td><?= e($m['session']) ?></td>
            <td><?= e($m['degree']) ?></td>
            <td><?= e($m['country']) ?></td>
            <td>
                <span class="badge badge-<?= e($m['status']) ?>"><?= e(ucfirst($m['status'])) ?></span>
                <?php if (!$m['email_verified_at']): ?><span class="badge">Email unconfirmed</span><?php endif; ?>
                <?php if ($m['role'] === 'admin'): ?><span class="badge">Admin</span><?php endif; ?>
            </td>
            <td class="small"><?= e(Membership::label($m)) ?><?php if ($m['member_id']): ?><br><span class="mono"><?= e($m['member_id']) ?></span><?php endif; ?></td>
            <td class="small"><?= e(format_date($m['created_at'])) ?></td>
            <td><a class="btn btn-sm" href="<?= url('/admin/members/' . $m['id']) ?>">Review</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php if ($pages > 1): ?>
    <nav class="pager">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="<?= url('/admin/members?' . http_build_query(array_filter(['status' => $status, 'q' => $q, 'plan' => $plan, 'page' => $i]))) ?>"<?= $i === $page ? ' class="active"' : '' ?>><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php else: ?>
    <p class="empty">No members here.</p>
<?php endif; ?>
</div>
