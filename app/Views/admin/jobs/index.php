<?php $tabs = ['pending' => 'Waiting for review', 'approved' => 'Live', 'rejected' => 'Rejected', 'closed' => 'Closed']; ?>
<h1>Job posts</h1>
<nav class="tabs">
    <?php foreach ($tabs as $k => $l): ?>
        <a href="<?= url('/admin/jobs?status=' . $k) ?>"<?= $status === $k ? ' class="active"' : '' ?>><?= $l ?> (<?= $counts[$k] ?? 0 ?>)</a>
    <?php endforeach; ?>
</nav>
<?php if ($jobs): ?>
    <?php foreach ($jobs as $j): ?>
        <div class="card">
            <div class="admin-head">
                <div>
                    <h3><a href="<?= url('/jobs/' . $j['id']) ?>"><?= e($j['title']) ?></a></h3>
                    <p class="small"><?= e($j['organization']) ?><?= $j['location'] ? ' · ' . e($j['location']) : '' ?> · <?= e($j['job_type']) ?><?= $j['deadline'] ? ' · apply by ' . e(format_date($j['deadline'])) : '' ?></p>
                    <p class="muted small">Posted <?= e(format_date($j['created_at'])) ?> by <?= $j['poster'] ? member_link($j['posted_by'], $j['poster']) : 'unknown' ?></p>
                </div>
            </div>
            <?php if ($status === 'pending'): ?>
                <details><summary class="small">Read description</summary><div class="prose small"><?= format_text($j['description']) ?></div></details>
                <form method="post" action="<?= url('/admin/jobs/' . $j['id'] . '/review') ?>" class="form inline-fields mt-sm">
                    <?= csrf_field() ?>
                    <input type="text" name="note" placeholder="Note to the poster (optional)" maxlength="300">
                    <button class="btn btn-sm btn-success" name="action" value="approve">Approve</button>
                    <button class="btn btn-sm btn-danger" name="action" value="reject">Reject</button>
                </form>
            <?php elseif ($status === 'approved'): ?>
                <form method="post" action="<?= url('/jobs/' . $j['id'] . '/close') ?>" class="inline-form">
                    <?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Close this post?">Close</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p class="empty">Nothing here.</p>
<?php endif; ?>
