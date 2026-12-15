<?php $badge = ['pending' => 'badge-warning', 'approved' => 'badge-success', 'rejected' => 'badge-rejected', 'closed' => '']; ?>
<section class="page-head">
    <div class="container admin-head">
        <h1>My job posts</h1>
        <a class="btn btn-accent" href="<?= url('/jobs/new') ?>">Post an opportunity</a>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if ($jobs): ?>
        <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Title</th><th>Status</th><th>Deadline</th><th>Posted</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($jobs as $j): ?>
                <tr>
                    <td><a href="<?= url('/jobs/' . $j['id']) ?>"><?= e($j['title']) ?></a><br><span class="muted small"><?= e($j['organization']) ?></span></td>
                    <td><span class="badge <?= $badge[$j['status']] ?>"><?= e($j['status'] === 'pending' ? 'Waiting for review' : ucfirst($j['status'])) ?></span></td>
                    <td class="small"><?= e(format_date($j['deadline'])) ?: '—' ?></td>
                    <td class="small"><?= e(format_date($j['created_at'])) ?></td>
                    <td class="nowrap"><a class="btn btn-sm" href="<?= url('/jobs/' . $j['id'] . '/edit') ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
            <p class="empty">You haven’t posted anything yet.</p>
        <?php endif; ?>
    </div>
</section>
