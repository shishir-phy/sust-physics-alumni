<?php
/** @var array $images  rows from event_images */
if (!$images) { return; }
$style = fn (array $img) => sprintf('object-position:%1$s%% %2$s%%;transform-origin:%1$s%% %2$s%%;transform:scale(%3$s)',
    (float) $img['focus_x'], (float) $img['focus_y'], (float) $img['zoom']);
?>
<div class="banner" data-slideshow<?= count($images) > 1 ? ' data-autoplay="6000"' : '' ?> aria-roledescription="carousel">
    <?php foreach ($images as $k => $img): ?>
        <figure class="banner-slide<?= $k === 0 ? ' active' : '' ?>" aria-hidden="<?= $k === 0 ? 'false' : 'true' ?>">
            <img src="<?= e(url('uploads/' . $img['path'])) ?>" alt="" style="<?= $style($img) ?>"<?= $k > 0 ? ' loading="lazy"' : '' ?>>
        </figure>
    <?php endforeach; ?>
    <?php if (count($images) > 1): ?>
        <button type="button" class="banner-nav prev" data-prev aria-label="Previous image">&#8249;</button>
        <button type="button" class="banner-nav next" data-next aria-label="Next image">&#8250;</button>
        <div class="banner-dots">
            <?php foreach ($images as $k => $img): ?>
                <button type="button" data-dot="<?= $k ?>" aria-label="Image <?= $k + 1 ?>"<?= $k === 0 ? ' class="active"' : '' ?>></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
