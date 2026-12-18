<?php use App\Core\View; $user = auth(); ?>
<div class="admin-head">
    <h1>Community moderation</h1>
    <div class="btn-row">
        <a class="btn<?= $tab === 'reported' ? ' btn-outline-active' : '' ?>" href="<?= url('/admin/feed') ?>">Reported</a>
        <a class="btn<?= $tab === 'hidden' ? ' btn-outline-active' : '' ?>" href="<?= url('/admin/feed?tab=hidden') ?>">Hidden</a>
    </div>
</div>
<p class="muted small">Members’ posts go live immediately. When someone reports a post, it shows here. Hide a post to take it off the feed (you can show it again later), delete it for good, or dismiss the reports to keep it up.</p>
<?php if (!$posts): ?>
    <div class="card"><p class="muted"><?= $tab === 'hidden' ? 'No hidden posts.' : 'No open reports.' ?></p></div>
<?php endif; ?>
<div class="admin-feed">
<?php foreach ($posts as $post): ?>
    <div class="admin-feed-item">
        <?php if (!empty($reports[$post['id']])): ?>
            <div class="card report-box">
                <strong>Reports</strong>
                <ul class="small">
                    <?php foreach ($reports[$post['id']] as $r): ?>
                        <li><?= member_link($r['user_id'], $r['full_name']) ?>, <?= e(time_ago($r['created_at'])) ?><?= $r['reason'] ? ': “' . e($r['reason']) . '”' : '' ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="btn-row">
                    <form method="post" action="<?= url('/feed/' . $post['id'] . '/moderate') ?>" class="inline-form">
                        <?= csrf_field() ?><input type="hidden" name="back" value="/admin/feed">
                        <?php if ($post['status'] !== 'hidden'): ?><button class="btn btn-sm" name="action" value="hide">Hide post</button><?php endif; ?>
                        <button class="btn btn-sm btn-danger" name="action" value="delete" data-confirm="Delete this post for good?">Delete post</button>
                    </form>
                    <form method="post" action="<?= url('/admin/feed/' . $post['id'] . '/dismiss') ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm">Dismiss reports</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        <?php View::partial('feed-post', ['post' => $post, 'user' => $user, 'back' => '/admin/feed']); ?>
    </div>
<?php endforeach; ?>
</div>
