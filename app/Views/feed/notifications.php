<?php use App\Core\View; ?>
<section class="page-head">
    <div class="container container-narrow">
        <h1>Notifications</h1>
    </div>
</section>
<section class="section section-tight">
    <div class="container container-narrow">
        <?php if (!$rows): ?>
            <div class="card empty"><p class="muted">Nothing yet. You’ll see a note here when someone comments on your posts.</p></div>
        <?php else: ?>
            <div class="card notif-list">
                <?php foreach ($rows as $n): ?>
                    <a class="notif<?= $n['read_at'] ? '' : ' unread' ?>" href="<?= url('/feed/' . (int) $n['post_id'] . ($n['comment_id'] ? '#comment-' . (int) $n['comment_id'] : '')) ?>">
                        <?php View::partial('avatar', ['photo' => $n['actor_photo'], 'name' => $n['actor_name'] ?? '?', 'size' => 'sm']); ?>
                        <span>
                            <?php if ($n['type'] === 'comment'): ?>
                                <strong><?= e($n['actor_name']) ?></strong> commented on your post<?= $n['comment_excerpt'] !== null ? ': “' . e(mb_strimwidth($n['comment_excerpt'], 0, 120, '…')) . '”' : '' ?>
                            <?php else: ?>
                                <strong><?= e($n['actor_name']) ?></strong> <?= e($n['type']) ?>
                            <?php endif; ?>
                            <br><span class="muted small"><?= e(time_ago($n['created_at'])) ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
