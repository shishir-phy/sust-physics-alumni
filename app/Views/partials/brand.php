<?php
/** Association logo, with the SUST emblem beside it when public/assets/img/sust-emblem.svg|png exists. */
$emblem = brand_emblem();
$size = $size ?? 'header';
?>
<span class="brand-lockup brand-<?= e($size) ?>">
    <?php if ($emblem): ?>
        <img class="brand-emblem" src="<?= e($emblem) ?>" alt="Shahjalal University of Science and Technology">
        <span class="brand-divider" aria-hidden="true"></span>
    <?php endif; ?>
    <img class="brand-logo" src="<?= asset('img/logo-white.svg') ?>" alt="SUST Physics Alumni Association">
</span>
