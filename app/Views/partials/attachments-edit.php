<?php
/** Form part: existing PDF attachments (tick to remove) and a picker for new ones. @var array $items */
use App\Core\Attachments;
$items = $items ?? [];
?>
<div class="attachments-edit">
    <?php if ($items): ?>
        <ul class="attachment-list">
            <?php foreach ($items as $a): ?>
                <li class="attachment">
                    <a class="attachment-open" href="<?= e(Attachments::url($a)) ?>" target="_blank" rel="noopener">
                        <?= icon('file-pdf', 22, 'attachment-icon') ?>
                        <span class="attachment-text">
                            <span class="attachment-name"><?= e($a['original_name']) ?></span>
                            <span class="attachment-meta">PDF · <?= e(Attachments::humanSize((int) $a['size_bytes'])) ?></span>
                        </span>
                    </a>
                    <label class="check"><input type="checkbox" name="delete_attachment[]" value="<?= (int) $a['id'] ?>"> Remove</label>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <label>Attach PDF files <small class="muted">(optional; up to <?= Attachments::MAX_PER_ITEM ?> files, <?= e(Attachments::maxMb()) ?> MB each)</small>
        <input type="file" name="attachments[]" accept="application/pdf,.pdf" multiple>
        <?= field_error('attachments') ?>
    </label>
</div>
