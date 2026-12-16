<?php
$status = ['current' => ['badge-success', 'Current'], 'draft' => ['badge-warning', 'Being prepared'], 'past' => ['badge', 'Past']];
?>
<div class="admin-head">
    <h1>Executive committees</h1>
    <div class="row-actions">
        <a class="btn" href="<?= url('/admin/committee/positions') ?>">List of posts</a>
        <a class="btn" href="<?= url('/admin/advisers') ?>">Advisers</a>
        <a class="btn" href="<?= url('/admin/committee/new?past=1') ?>">Add a past committee</a>
        <a class="btn btn-accent" href="<?= url('/admin/committee/new') ?>"><?= $current ? 'Prepare the next committee' : 'Create a committee' ?></a>
    </div>
</div>
<p class="muted small">Members of the <strong>current</strong> committee with an active subscription can post news and events and approve job posts. Prepare the next committee while the current one is still serving; when you start it, the current one moves to past committees.</p>
<?php if ($rows): ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Term</th><th>Dates</th><th>Status</th><th>People</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): [$cls, $txt] = $status[$r['status']]; ?>
        <tr>
            <td><strong><a href="<?= url('/admin/committee/' . $r['id']) ?>"><?= e($r['term']) ?></a></strong></td>
            <td class="small"><?= $r['starts_on'] ? e(format_date($r['starts_on'])) : '…' ?> to <?= $r['ends_on'] ? e(format_date($r['ends_on'])) : '…' ?></td>
            <td><span class="badge <?= $cls ?>"><?= $txt ?></span></td>
            <td><?= (int) $r['people'] ?></td>
            <td class="nowrap"><a class="btn btn-sm" href="<?= url('/admin/committee/' . $r['id']) ?>">Manage</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else: ?>
    <p class="empty">No committees yet. Create the current committee to show it on the website and give its members EC access.</p>
<?php endif; ?>
