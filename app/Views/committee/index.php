<?php use App\Core\View; ?>
<section class="page-head">
    <div class="container">
        <h1>Executive committee<?= $committee ? ' ' . e($committee['term']) : '' ?></h1>
        <p class="lead">The elected committee that runs the association.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if ($committee): ?>
            <?php View::partial('committee-roster', ['committee' => $committee, 'people' => $people]); ?>
        <?php else: ?>
            <p class="empty">The committee list will be published soon.</p>
        <?php endif; ?>
    </div>
</section>
<?php View::partial('committee-past', ['past' => $past, 'except' => null]); ?>
