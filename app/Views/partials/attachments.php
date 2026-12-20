<?php
/** PDF attachments shown on a page. @var array $items  @var bool $compact (feed posts) */
use App\Core\Attachments;
if (empty($items)) {
    return;
}
$compact = $compact ?? false;
?>
<div class="attachments<?= $compact ? ' attachments-compact' : '' ?>">
    <?php if (!$compact): ?><h3 class="attachments-title">Attachments</h3><?php endif; ?>
    <ul class="attachment-list">
        <?php foreach ($items as $a): $href = Attachments::url($a); ?>
            <li class="attachment">
                <a class="attachment-open" href="<?= e($href) ?>" target="_blank" rel="noopener">
                    <?= icon('file-pdf', 22, 'attachment-icon') ?>
                    <span class="attachment-text">
                        <span class="attachment-name"><?= e($a['original_name']) ?></span>
                        <span class="attachment-meta">PDF · <?= e(Attachments::humanSize((int) $a['size_bytes'])) ?></span>
                    </span>
                </a>
                <a class="attachment-download" href="<?= e($href) ?>?download=1" title="Download" aria-label="Download <?= e($a['original_name']) ?>"><?= icon('download', 18) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
