<?php
use App\Core\Payments;
use App\Core\View;
$tabs = ['pending' => 'To verify', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'];
$badge = ['pending' => 'badge-warning', 'approved' => 'badge-success', 'rejected' => 'badge-rejected'];
?>
<div class="admin-head">
    <h1>Payments</h1>
    <div class="btn-row">
        <a class="btn btn-sm" href="<?= url('/admin/bank-accounts') ?>">Bank accounts</a>
        <a class="btn btn-sm" href="<?= e(query_url(['format' => 'csv', 'page' => null])) ?>">Download CSV</a>
    </div>
</div>
<nav class="tabs">
    <?php foreach ($tabs as $k => $l): ?>
        <a href="<?= url('/admin/payments?status=' . $k) ?>"<?= $f['status'] === $k ? ' class="active"' : '' ?>><?= $l ?><?= isset($counts[$k]) ? ' (' . $counts[$k] . ')' : '' ?></a>
    <?php endforeach; ?>
</nav>
<form method="get" action="<?= url('/admin/payments') ?>" class="card filter-bar form" data-live role="search">
    <input type="hidden" name="status" value="<?= e($f['status']) ?>">
    <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Name, email or transaction ID">
    <select name="purpose">
        <option value="">Everything</option>
        <?php foreach (Payments::PURPOSES as $k => $l): ?><option value="<?= $k ?>"<?= $f['purpose'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select>
    <label class="inline-label small">Paid from <input type="date" name="from" value="<?= e($f['from']) ?>"></label>
    <label class="inline-label small">to <input type="date" name="to" value="<?= e($f['to']) ?>"></label>
    <button class="btn btn-sm" type="submit">Filter</button>
</form>
<div data-live-results aria-live="polite">
<p class="muted small"><?= $p['total'] ?> payment<?= $p['total'] === 1 ? '' : 's' ?> · total <?= e(money($total)) ?></p>
<?php if ($rows): ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Submitted</th><th>From</th><th>For</th><th>Amount</th><th>Transaction</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td class="small"><?= e(format_date($r['created_at'], 'j M Y')) ?><br><span class="muted">paid <?= e(format_date($r['transfer_date'])) ?></span></td>
            <td><strong><?= $r['user_name'] ? member_link($r['user_id'], $r['user_name']) : e($r['sender_name']) ?></strong><br><span class="muted small"><?= e($r['user_email'] ?: ($r['payer_email'] ? $r['payer_email'] . ' (no account)' : '')) ?></span></td>
            <td class="small"><?= e(Payments::describe($r)) ?></td>
            <td><strong><?= e(money($r['amount'])) ?></strong></td>
            <td class="small"><span class="mono"><?= e($r['transaction_ref']) ?></span><br><span class="muted"><?= e(trim(($r['sender_bank'] ?? '') . ' → ' . ($r['to_bank'] ?? ''), ' →')) ?></span></td>
            <td><span class="badge <?= $badge[$r['status']] ?>"><?= e(ucfirst($r['status'])) ?></span></td>
            <td><a class="btn btn-sm<?= $r['status'] === 'pending' ? ' btn-accent' : '' ?>" href="<?= url('/admin/payments/' . $r['id']) ?>"><?= $r['status'] === 'pending' ? 'Review' : 'View' ?></a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php View::partial('pager', ['p' => $p]); ?>
<?php else: ?>
    <p class="empty">No payments here.</p>
<?php endif; ?>
</div>
