<article>
    <section class="page-head">
        <div class="container narrow">
            <p class="muted small"><a href="<?= url('/news') ?>">News</a> · <?= e(format_date($item['published_at'] ?? $item['created_at'])) ?><?= $item['author'] ? ' · ' . member_link($item['author_id'], $item['author']) : '' ?></p>
            <h1><?= e($item['title']) ?></h1>
            <?php if ($item['status'] !== 'published'): ?><span class="badge badge-warning">Draft: only EC and admins can see this</span><?php endif; ?>
            <?php if ($item['summary']): ?><p class="lead"><?= e($item['summary']) ?></p><?php endif; ?>
        </div>
    </section>
    <section class="section">
        <div class="container narrow">
            <?php if ($item['cover_image']): ?><img class="article-cover" src="<?= e(url('uploads/' . $item['cover_image'])) ?>" alt=""><?php endif; ?>
            <div class="prose prose-justify"><?= markdown($item['body']) ?></div>
            <?php App\Core\View::partial('attachments', ['items' => $attachments ?? []]); ?>
            <?php if ($more): ?>
                <hr>
                <h3>More news</h3>
                <ul class="link-list">
                    <?php foreach ($more as $m): ?>
                        <li><a href="<?= url('/news/' . $m['slug']) ?>"><?= e($m['title']) ?></a> <span class="muted small"><?= e(format_date($m['published_at'])) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</article>
