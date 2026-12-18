<?php use App\Core\View; ?>
<section class="page-head">
    <div class="container">
        <h1>Executive committee<?= $committee ? ' ' . e($committee['term']) : '' ?></h1>
        <p class="lead">The elected committee that runs the association.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if ($committee): ?>
            <?php View::partial('committee-roster', ['committee' => $committee, 'people' => $people]); ?>
        <?php else: ?>
            <p class="empty">The committee list will be published soon.</p>
        <?php endif; ?>
    </div>
</section>
<?php if (!empty($advisers)): ?>
<section class="section section-advisers">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">Guidance</p><h2>Advisers</h2></div></div>
        <div class="people-grid">
            <?php foreach ($advisers as $a): ?>
                <div class="card person-card">
                    <?php View::partial('avatar', ['photo' => $a['photo'] ?: $a['user_photo'], 'name' => $a['name'], 'size' => 'xl']); ?>
                    <h3><?= member_link($a['user_id'], $a['name']) ?></h3>
                    <?php if ($a['title']): ?><p class="muted small"><?= e($a['title']) ?></p><?php endif; ?>
                    <?php if ($a['email']): ?><p class="small"><a href="mailto:<?= e($a['email']) ?>"><?= e($a['email']) ?></a></p><?php endif; ?>
                    <?php if ($a['phone']): ?><p class="small"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $a['phone'])) ?>"><?= e($a['phone']) ?></a></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<?php View::partial('committee-past', ['past' => $past, 'except' => null]); ?>
