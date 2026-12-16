<p><a href="<?= url('/admin/payments') ?>">&larr; Payments</a></p>
<div class="admin-head">
    <h1>Bank accounts</h1>
    <a class="btn btn-accent" href="<?= url('/admin/bank-accounts/new') ?>">Add account</a>
</div>
<p class="muted small">Active accounts are shown on every payment form (membership, events, donations). bKash or Nagad merchant numbers can be added here too.</p>
<?php if ($accounts): ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Bank</th><th>Account</th><th>Branch / routing</th><th>Shown</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($accounts as $a): ?>
        <tr<?= $a['is_active'] ? '' : ' class="muted"' ?>>
            <td><strong><?= e($a['bank_name']) ?></strong></td>
            <td><?= e($a['account_name']) ?><br><span class="mono small"><?= e($a['account_number']) ?></span></td>
            <td class="small"><?= e($a['branch']) ?><?= $a['routing_number'] ? '<br>' . e($a['routing_number']) : '' ?></td>
            <td><?= $a['is_active'] ? '<span class="badge badge-success">Active</span>' : '<span class="badge">Hidden</span>' ?></td>
            <td><a class="btn btn-sm" href="<?= url('/admin/bank-accounts/' . $a['id'] . '/edit') ?>">Edit</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else: ?>
    <p class="empty">No bank accounts yet. Add at least one so members know where to pay.</p>
<?php endif; ?>
