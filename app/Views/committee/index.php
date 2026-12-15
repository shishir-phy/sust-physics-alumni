<?php use App\Core\View; ?>
<section class="page-head">
    <div class="container">
        <h1>Executive committee</h1>
        <p class="lead">The elected committee that runs the association<?= $term ? ' (' . e($term) . ')' : '' ?>.</p>
        <?php if (count($terms) > 1): ?>
            <nav class="tabs tabs-light">
                <?php foreach ($terms as $t): ?>
                    <a href="<?= url('/committee?term=' . urlencode($t['term'])) ?>"<?= $t['term'] === $term ? ' class="active"' : '' ?>><?= e($t['term']) ?><?= $t['is_current'] ? ' (current)' : '' ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if ($members): ?>
            <div class="people-grid">
                <?php foreach ($members as $m): ?>
                    <div class="card person-card">
                        <?php View::partial('avatar', ['photo' => $m['photo'] ?: $m['user_photo'], 'name' => $m['name'], 'size' => 'xl']); ?>
                        <h3><?= e($m['name']) ?></h3>
                        <p class="position"><?= e($m['position']) ?></p>
                        <?php if ($m['session']): ?><p class="muted small">Session <?= e($m['session']) ?></p><?php endif; ?>
                        <?php if ($m['designation'] || $m['organization']): ?>
                            <p class="muted small"><?= e(trim(($m['designation'] ?? '') . ', ' . ($m['organization'] ?? ''), ', ')) ?></p>
                        <?php endif; ?>
                        <?php if ($m['email']): ?><p class="small"><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty">The committee list will be published soon.</p>
        <?php endif; ?>
    </div>
</section>
