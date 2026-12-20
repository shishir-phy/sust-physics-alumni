<?php
/** @var array $post @var array $user @var string $back  @var bool $full (single post page: all comments) */
use App\Core\Feed;
use App\Core\View;
$isMod = Feed::canModerate($user);
$own = (int) $post['user_id'] === (int) $user['id'];
$imgs = $post['images'];
$poll = $post['poll'];
$full = $full ?? false;
?>
<article class="post card<?= $post['status'] === 'hidden' ? ' post-hidden' : '' ?>" id="post-<?= (int) $post['id'] ?>">
    <header class="post-head">
        <?php View::partial('avatar', ['photo' => $post['photo'], 'name' => $post['full_name'], 'size' => 'sm']); ?>
        <div class="post-meta">
            <?= member_link($post['user_id'], $post['full_name'], 'post-author') ?>
            <span class="muted small">Session <?= e($post['session']) ?> · <a href="<?= url('/feed/' . $post['id']) ?>" class="muted" title="<?= e(format_date($post['created_at'], 'j M Y, g:i a')) ?>"><?= e(time_ago($post['created_at'])) ?></a></span>
        </div>
        <?php if ($post['status'] === 'hidden'): ?><span class="badge badge-warning">Hidden</span><?php endif; ?>
        <?php if ($isMod && $post['open_reports'] > 0): ?><span class="badge badge-rejected"><?= (int) $post['open_reports'] ?> report<?= $post['open_reports'] > 1 ? 's' : '' ?></span><?php endif; ?>
        <details class="post-menu">
            <summary aria-label="Post options">⋯</summary>
            <div class="post-menu-items">
                <?php if ($post['can_delete']): ?>
                    <form method="post" action="<?= url('/feed/' . $post['id'] . '/moderate') ?>">
                        <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                        <button name="action" value="delete" data-confirm="Delete this post for good?">Delete post</button>
                        <?php if ($isMod): ?>
                            <button name="action" value="<?= $post['status'] === 'hidden' ? 'unhide' : 'hide' ?>"><?= $post['status'] === 'hidden' ? 'Show again' : 'Hide from feed' ?></button>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
                <?php if (!$own): ?>
                    <?php if ($post['reported']): ?>
                        <span class="muted small">You reported this post</span>
                    <?php else: ?>
                    <form method="post" action="<?= url('/feed/' . $post['id'] . '/report') ?>" class="report-form">
                        <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                        <label class="small">Report to the committee
                            <input type="text" name="reason" maxlength="500" placeholder="What's wrong? (optional)">
                        </label>
                        <button type="submit">Report post</button>
                    </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </details>
    </header>

    <?php if ($post['body']): ?>
        <div class="post-body"><?= format_text($post['body']) ?></div>
    <?php endif; ?>

    <?php if ($imgs): ?>
        <div class="post-images post-images-<?= count($imgs) ?>">
            <?php foreach ($imgs as $img): ?>
                <a href="<?= e(url('uploads/' . $img['path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(url('uploads/' . $img['path'])) ?>" alt="" loading="lazy"<?= $img['width'] ? ' width="' . (int) $img['width'] . '" height="' . (int) $img['height'] . '"' : '' ?>></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php View::partial('attachments', ['items' => $post['attachments'] ?? [], 'compact' => true]); ?>

    <?php if ($post['link_url'] && !$imgs && ($post['link_title'] || $post['link_description'])): ?>
        <a class="link-card" href="<?= e($post['link_url']) ?>" target="_blank" rel="noopener nofollow ugc">
            <?php if ($post['link_image']): ?><img src="<?= e(url('uploads/' . $post['link_image'])) ?>" alt="" loading="lazy"><?php endif; ?>
            <span class="link-card-text">
                <small><?= e(strtoupper((string) $post['link_site'])) ?></small>
                <?php if ($post['link_title']): ?><strong><?= e($post['link_title']) ?></strong><?php endif; ?>
                <?php if ($post['link_description']): ?><span><?= e(mb_strimwidth($post['link_description'], 0, 180, '…')) ?></span><?php endif; ?>
            </span>
        </a>
    <?php endif; ?>

    <?php if ($poll): $total = max(1, $poll['voters']); ?>
        <div class="poll">
            <p class="poll-q"><strong><?= e($poll['question']) ?></strong></p>
            <?php if ($poll['show_results']): ?>
                <ul class="poll-results">
                    <?php foreach ($poll['options'] as $o): $pct = (int) round($o['votes'] * 100 / $total); $mine = in_array((int) $o['id'], $poll['mine'], true); ?>
                        <li class="<?= $mine ? 'mine' : '' ?>">
                            <span class="poll-bar" style="width: <?= $pct ?>%"></span>
                            <span class="poll-label"><?= e($o['label']) ?><?= $mine ? ' ✓' : '' ?></span>
                            <span class="poll-pct"><?= $pct ?>%</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <form method="post" action="<?= url('/feed/' . $post['id'] . '/vote') ?>" class="poll-form">
                    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                    <?php foreach ($poll['options'] as $o): ?>
                        <label class="check poll-option"><input type="<?= $poll['multiple'] ? 'checkbox' : 'radio' ?>" name="options[]" value="<?= (int) $o['id'] ?>"<?= $poll['multiple'] ? '' : ' required' ?>> <?= e($o['label']) ?></label>
                    <?php endforeach; ?>
                    <button class="btn btn-sm" type="submit">Vote</button>
                </form>
            <?php endif; ?>
            <p class="muted small">
                <?= (int) $poll['voters'] ?> vote<?= $poll['voters'] == 1 ? '' : 's' ?>
                <?= $poll['multiple'] ? ' · choose any' : '' ?>
                <?php if ($poll['closed']): ?> · closed<?php elseif ($poll['closes_at']): ?> · closes <?= e(format_date($poll['closes_at'], 'j M, g:i a')) ?><?php endif; ?>
                <?php if (!$poll['show_results']): ?> · results show after you vote<?php endif; ?>
            </p>
        </div>
    <?php endif; ?>

    <div class="post-actions">
        <form method="post" action="<?= url('/feed/' . $post['id'] . '/like') ?>" data-like>
            <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
            <button type="submit" class="post-action<?= $post['liked'] ? ' liked' : '' ?>" aria-pressed="<?= $post['liked'] ? 'true' : 'false' ?>">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M2 21h4V9H2v12Zm20-11a2 2 0 0 0-2-2h-6.3l1-4.6v-.3c0-.4-.2-.8-.4-1.1L13.2 1 6.6 7.6C6.2 8 6 8.5 6 9v10a2 2 0 0 0 2 2h9c.8 0 1.5-.5 1.8-1.2l3-7.1c.1-.2.2-.5.2-.7v-2Z"/></svg>
                Like <span data-like-count><?= (int) $post['like_count'] ?: '' ?></span>
            </button>
        </form>
        <a class="post-action" href="<?= url('/feed/' . $post['id']) ?>#comment-box-<?= (int) $post['id'] ?>">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M20 2H4a2 2 0 0 0-2 2v18l4-4h14a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2Z"/></svg>
            Comment<?= $post['comment_count'] ? ' · ' . (int) $post['comment_count'] : '' ?>
        </a>
    </div>

    <div class="comments">
        <?php if (!$full && $post['comment_count'] > count($post['comments'])): ?>
            <a class="small" href="<?= url('/feed/' . $post['id']) ?>">View all <?= (int) $post['comment_count'] ?> comments</a>
        <?php endif; ?>
        <?php foreach ($post['comments'] as $c): ?>
            <div class="comment" id="comment-<?= (int) $c['id'] ?>">
                <?php View::partial('avatar', ['photo' => $c['photo'], 'name' => $c['full_name'], 'size' => 'xs']); ?>
                <div class="comment-bubble">
                    <?= member_link($c['user_id'], $c['full_name'], 'comment-author') ?>
                    <div class="comment-body"><?= format_text($c['body']) ?></div>
                    <span class="muted small"><?= e(time_ago($c['created_at'])) ?></span>
                    <?php if ((int) $c['user_id'] === (int) $user['id'] || $isMod): ?>
                        <form method="post" action="<?= url('/feed/comments/' . $c['id'] . '/delete') ?>" class="inline-form">
                            <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                            <button class="link-button small" data-confirm="Delete this comment?">Delete</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <form method="post" action="<?= url('/feed/' . $post['id'] . '/comments') ?>" class="comment-form" id="comment-box-<?= (int) $post['id'] ?>">
            <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
            <textarea name="body" rows="1" maxlength="2000" placeholder="Write a comment…" required data-autogrow></textarea>
            <?php View::partial('text-tools', ['compact' => true]); ?>
            <button class="btn btn-sm" type="submit">Send</button>
        </form>
    </div>
</article>
