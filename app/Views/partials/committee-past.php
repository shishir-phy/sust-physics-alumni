<?php /** @var array $past @var ?array $except */ $past = array_values(array_filter($past, fn ($p) => (int) $p['id'] !== (int) ($except ?? 0))); ?>
<?php if ($past): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">History</p><h2>Past committees</h2></div></div>
        <div class="past-committees">
            <?php foreach ($past as $p): ?>
                <a class="card past-committee" href="<?= url('/committee/' . $p['slug']) ?>">
                    <h3><?= e($p['term']) ?></h3>
                    <?php if ($p['lead_name']): ?><p class="small"><?= e($p['lead_position']) ?>: <?= e($p['lead_name']) ?></p><?php endif; ?>
                    <p class="muted small"><?= (int) $p['people'] ?> <?= (int) $p['people'] === 1 ? 'person' : 'people' ?><?= $p['starts_on'] ? ' · ' . e(format_date($p['starts_on'], 'M Y')) . ' to ' . ($p['ends_on'] ? e(format_date($p['ends_on'], 'M Y')) : '…') : '' ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
