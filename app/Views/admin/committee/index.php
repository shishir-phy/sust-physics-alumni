<?php
$terms = array_values(array_unique(array_column($rows, 'term')));
?>
<div class="admin-head">
    <h1>Executive committee</h1>
    <a class="btn btn-accent" href="<?= url('/admin/committee/new') ?>">Add person</a>
</div>
<p class="muted small">People in the <strong>current</strong> committee who are linked to a member account (and have an active subscription) get EC access: posting news and events and approving job posts.</p>
<?php if ($terms): ?>
<form method="post" action="<?= url('/admin/committee/current') ?>" class="form inline-fields card">
    <?= csrf_field() ?>
    <span class="small">Make this term the current committee:</span>
    <select name="term"><?php foreach ($terms as $t): ?><option><?= e($t) ?></option><?php endforeach; ?></select>
    <button class="btn btn-sm" data-confirm="Switch the current committee? EC access moves to the people of that term.">Set as current</button>
</form>
<?php endif; ?>
<?php if ($rows): ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Name</th><th>Position</th><th>Term</th><th>Linked account</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr<?= $r['is_current'] ? '' : ' class="muted"' ?>>
            <td><strong><?= e($r['name']) ?></strong><?= $r['session'] ? '<br><span class="small">' . e($r['session']) . '</span>' : '' ?></td>
            <td><?= e($r['position']) ?></td>
            <td><?= e($r['term']) ?> <?= $r['is_current'] ? '<span class="badge badge-success">current</span>' : '' ?></td>
            <td class="small"><?= $r['user_email'] ? '<a href="' . url('/admin/members/' . $r['user_id']) . '">' . e($r['user_email']) . '</a>' : '<span class="muted">not linked: no EC access</span>' ?></td>
            <td class="nowrap">
                <a class="btn btn-sm" href="<?= url('/admin/committee/' . $r['id'] . '/edit') ?>">Edit</a>
                <form method="post" action="<?= url('/admin/committee/' . $r['id'] . '/delete') ?>" class="inline-form">
                    <?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Remove <?= e($r['name']) ?> from the list?">Remove</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else: ?>
    <p class="empty">No committee members yet. Add the current committee to show it on the website and give them EC access.</p>
<?php endif; ?>
