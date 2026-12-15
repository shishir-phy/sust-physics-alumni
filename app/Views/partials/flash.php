<?php $messages = App\Core\Session::messages(); ?>
<?php if ($messages): ?>
<div class="container flash-wrap">
    <?php foreach ($messages as $m): ?>
        <div class="alert alert-<?= e($m['type']) ?>" role="status">
            <span><?= e($m['message']) ?></span>
            <button type="button" class="alert-close" aria-label="Dismiss" data-dismiss>&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
