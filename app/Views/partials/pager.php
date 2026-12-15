<?php /** @var array $p */ if (($p['pages'] ?? 1) > 1): ?>
<nav class="pager" aria-label="Pages">
    <?php for ($i = 1; $i <= $p['pages']; $i++): ?>
        <a href="<?= e(query_url(['page' => $i])) ?>"<?= $i === $p['page'] ? ' class="active" aria-current="page"' : '' ?>><?= $i ?></a>
    <?php endfor; ?>
</nav>
<?php endif; ?>
