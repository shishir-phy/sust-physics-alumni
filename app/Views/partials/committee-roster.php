<?php
/** @var array $committee @var array $people */
use App\Core\Committee;
use App\Core\View;
$serving = array_values(array_filter($people, fn ($p) => $p['served_until'] === null));
$ec = array_values(array_filter($serving, fn ($p) => (int) $p['is_ec'] === 1));
$advisers = array_values(array_filter($serving, fn ($p) => (int) $p['is_ec'] === 0));
$left = array_values(array_filter($people, fn ($p) => $p['served_until'] !== null));
$card = function (array $m) {
    ?>
    <div class="card person-card">
        <?php View::partial('avatar', ['photo' => Committee::photo($m), 'name' => $m['name'], 'size' => 'xl']); ?>
        <h3><?= e($m['name']) ?></h3>
        <p class="position"><?= e($m['position']) ?></p>
        <?php if ($m['session'] ?: $m['user_session']): ?><p class="muted small">Session <?= e($m['session'] ?: $m['user_session']) ?></p><?php endif; ?>
        <?php if ($m['designation'] || $m['organization']): ?>
            <p class="muted small"><?= e(trim(($m['designation'] ?? '') . ', ' . ($m['organization'] ?? ''), ', ')) ?></p>
        <?php endif; ?>
        <?php if ($m['served_from']): ?><p class="served-note">Since <?= e(format_date($m['served_from'])) ?></p><?php endif; ?>
        <?php if ($m['email']): ?><p class="small"><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></p><?php endif; ?>
        <?php if ($m['phone']): ?><p class="small"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $m['phone'])) ?>"><?= e($m['phone']) ?></a></p><?php endif; ?>
    </div>
    <?php
};
?>
<?php if (!empty($committee['photo'])): ?>
    <figure class="committee-banner"><img src="<?= e(url('uploads/' . $committee['photo'])) ?>" alt="Executive committee <?= e($committee['term']) ?>"></figure>
<?php endif; ?>
<?php if (!empty($committee['notes'])): ?><p class="committee-notes"><?= nl2br(e($committee['notes'])) ?></p><?php endif; ?>
<?php if ($ec): ?>
    <div class="people-grid"><?php foreach ($ec as $m) { $card($m); } ?></div>
<?php elseif (!$advisers): ?>
    <p class="empty">The committee list will be published soon.</p>
<?php endif; ?>
<?php if ($advisers): ?>
    <h2 class="committee-group-title">Advisers</h2>
    <div class="people-grid"><?php foreach ($advisers as $m) { $card($m); } ?></div>
<?php endif; ?>
<?php if ($left): ?>
    <div class="committee-changes">
        <h2 class="committee-group-title">Changes during the term</h2>
        <ul>
            <?php foreach ($left as $m): ?>
                <li><strong><?= e($m['name']) ?></strong>, <?= e($m['position']) ?>, served <?= $m['served_from'] ? 'from ' . e(format_date($m['served_from'])) . ' ' : '' ?>until <?= e(format_date($m['served_until'])) ?><?= $m['left_note'] ? ' (' . e($m['left_note']) . ')' : '' ?>.</li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
