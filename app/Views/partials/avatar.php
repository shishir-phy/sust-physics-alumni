<?php /** @var ?string $photo @var string $name @var string $size */ ?>
<div class="avatar<?= !empty($size) ? ' avatar-' . e($size) : '' ?>">
    <?php if (!empty($photo)): ?><img src="<?= e(url('uploads/' . $photo)) ?>" alt="" loading="lazy"><?php else: ?><span><?= e(mb_strtoupper(mb_substr($name, 0, 1))) ?></span><?php endif; ?>
</div>
