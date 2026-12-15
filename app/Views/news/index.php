<?php use App\Core\View; ?>
<section class="page-head">
    <div class="container">
        <h1>News &amp; notices</h1>
        <p class="lead">Announcements from the association and stories from our alumni.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if ($items): ?>
            <div class="card-grid">
                <?php foreach ($items as $n): ?>
                    <a class="card news-card" href="<?= url('/news/' . $n['slug']) ?>">
                        <?php if ($n['cover_image']): ?><img class="card-cover" src="<?= e(url('uploads/' . $n['cover_image'])) ?>" alt="" loading="lazy"><?php endif; ?>
                        <p class="muted small"><?= e(format_date($n['published_at'])) ?></p>
                        <h3><?= e($n['title']) ?></h3>
                        <?php if ($n['summary']): ?><p><?= e($n['summary']) ?></p><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php View::partial('pager', ['p' => $p]); ?>
        <?php else: ?>
            <p class="empty">No news yet.</p>
        <?php endif; ?>
    </div>
</section>
