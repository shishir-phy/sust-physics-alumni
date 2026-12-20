<?php
use App\Core\Committee;
use App\Core\Membership;
use App\Core\View;
$status = ['current' => ['badge-success', 'Current committee'], 'draft' => ['badge-warning', 'Being prepared (hidden)'], 'past' => ['badge', 'Past committee']];
[$cls, $txt] = $status[$c['status']];
$serving = array_filter($people, fn ($p) => $p['served_until'] === null);
$left = array_filter($people, fn ($p) => $p['served_until'] !== null);
?>
<p><a href="<?= url('/admin/committee') ?>">&larr; Committees</a></p>
<div class="admin-head">
    <div>
        <h1>Committee <?= e($c['term']) ?></h1>
        <p class="muted"><span class="badge <?= $cls ?>"><?= $txt ?></span>
            <?= $c['starts_on'] ? e(format_date($c['starts_on'])) : '…' ?> to <?= $c['ends_on'] ? e(format_date($c['ends_on'])) : '…' ?></p>
    </div>
    <div class="row-actions">
        <?php if ($c['status'] !== 'draft'): ?><a class="btn" href="<?= url($c['status'] === 'current' ? '/committee' : '/committee/' . $c['slug']) ?>"><?= icon('external', 16) ?>View page</a><?php endif; ?>
        <a class="btn" href="<?= url('/admin/committee/' . $c['id'] . '/edit') ?>">Edit term, dates, photo</a>
        <a class="btn btn-accent" href="<?= url('/admin/committee/' . $c['id'] . '/people/new') ?>">Add person</a>
    </div>
</div>

<?php if ($c['status'] === 'draft'): ?>
<div class="card notice-card">
    <p><strong>This committee is hidden until you start it.</strong> When it takes office, start it: the current committee moves to past committees, and EC access moves to the people of this one.</p>
    <form method="post" action="<?= url('/admin/committee/' . $c['id'] . '/activate') ?>" class="inline-form">
        <?= csrf_field() ?>
        <button class="btn btn-accent" data-confirm="Start the <?= e($c['term']) ?> committee now? The current committee will move to past committees.">Start this committee now</button>
    </form>
</div>
<?php endif; ?>

<?php if ($empty && $c['status'] !== 'past'): ?>
<div class="card">
    <h3 class="h-small">Posts still empty</h3>
    <div class="chip-list">
        <?php foreach ($empty as $p): ?>
            <a class="chip" href="<?= url('/admin/committee/' . $c['id'] . '/people/new?position=' . urlencode($p['title'])) ?>">+ <?= e($p['title']) ?></a>
        <?php endforeach; ?>
    </div>
    <p class="muted small">Posts with more than one person (like Executive Member) can be added as many times as needed. <a href="<?= url('/admin/committee/positions') ?>">Edit the list of posts</a></p>
</div>
<?php endif; ?>

<h2 class="h-small">Serving</h2>
<?php if ($serving): ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Post</th><th>Name</th><th>Account</th><th>EC access</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($serving as $p):
        $sub = $p['user_id'] ? Membership::isSubscribed($p) : false; ?>
        <tr>
            <td><strong><?= e($p['position']) ?></strong><?= $p['served_from'] ? '<br><span class="muted small">since ' . e(format_date($p['served_from'])) . '</span>' : '' ?></td>
            <?php $ses = $p['user_id'] ? $p['user_session'] : $p['session']; ?><td><?= member_link($p['user_id'], $p['name']) ?><?= $ses ? '<br><span class="muted small">Session ' . e($ses) . '</span>' : '' ?></td>
            <td class="small"><?= $p['user_id'] ? '<a href="' . url('/admin/members/' . $p['user_id']) . '">' . e($p['user_email']) . '</a>' : '<span class="muted">No account</span>' ?></td>
            <td class="small">
                <?php if ($c['status'] !== 'current'): ?><span class="muted">When current</span>
                <?php elseif (!$p['user_id']): ?><span class="muted">No account</span>
                <?php elseif ($sub): ?><span class="badge badge-success">Yes</span>
                <?php else: ?><span class="badge badge-warning">Paused: subscription lapsed</span><?php endif; ?>
            </td>
            <td class="nowrap">
                <a class="btn btn-sm" href="<?= url('/admin/committee/people/' . $p['id'] . '/edit') ?>">Edit</a>
                <?php if ($c['status'] !== 'past'): ?><a class="btn btn-sm" href="<?= url('/admin/committee/' . $c['id'] . '/people/new?replaces=' . $p['id']) ?>">Replace</a><?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else: ?>
    <p class="empty">No one yet. Use “Add person” or the empty posts above.</p>
<?php endif; ?>

<?php if ($left): ?>
<h2 class="h-small">Left during the term</h2>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Post</th><th>Name</th><th>Served</th><th>Note</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($left as $p): ?>
        <tr>
            <td><?= e($p['position']) ?></td>
            <td><?= member_link($p['user_id'], $p['name']) ?></td>
            <td class="small"><?= $p['served_from'] ? e(format_date($p['served_from'])) : 'Start of term' ?> to <?= e(format_date($p['served_until'])) ?></td>
            <td class="small"><?= e($p['left_note']) ?></td>
            <td class="nowrap"><a class="btn btn-sm" href="<?= url('/admin/committee/people/' . $p['id'] . '/edit') ?>">Edit</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php if ($c['status'] !== 'current'): ?>
<form method="post" action="<?= url('/admin/committee/' . $c['id'] . '/delete') ?>" class="danger-zone">
    <?= csrf_field() ?>
    <button class="btn btn-sm btn-danger" data-confirm="Delete the <?= e($c['term']) ?> committee and everyone listed in it? This can’t be undone.">Delete this committee</button>
</form>
<?php endif; ?>
