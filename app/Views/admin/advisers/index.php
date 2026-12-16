<?php use App\Core\View; ?>
<p><a href="<?= url('/admin/committee') ?>">&larr; Committees</a></p>
<div class="admin-head">
    <h1>Advisers</h1>
    <a class="btn btn-accent" href="<?= url('/admin/advisers/new') ?>">Add adviser</a>
</div>
<p class="muted small">Advisers are a standing list shown on the Committee page. They are not part of any committee, have no term and get no EC access. They don’t need to be alumni or have an account.</p>
<?php if ($rows): ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Name</th><th>Title</th><th>Account</th><th>Order</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><strong><?= e($r['name']) ?></strong></td>
            <td class="small"><?= e($r['title']) ?></td>
            <td class="small"><?= $r['user_id'] ? '<a href="' . url('/admin/members/' . $r['user_id']) . '">Alumni account</a>' : '<span class="muted">None</span>' ?></td>
            <td><?= (int) $r['sort_order'] ?></td>
            <td class="nowrap">
                <a class="btn btn-sm" href="<?= url('/admin/advisers/' . $r['id'] . '/edit') ?>">Edit</a>
                <form method="post" action="<?= url('/admin/advisers/' . $r['id'] . '/delete') ?>" class="inline-form">
                    <?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Remove <?= e($r['name']) ?> from the advisers?">Remove</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else: ?>
    <p class="empty">No advisers yet.</p>
<?php endif; ?>
