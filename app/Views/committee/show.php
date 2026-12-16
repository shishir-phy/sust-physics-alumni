<?php use App\Core\View; ?>
<section class="page-head">
    <div class="container">
        <p class="muted small"><a href="<?= url('/committee') ?>">Executive committee</a></p>
        <h1>Executive committee <?= e($committee['term']) ?></h1>
        <p class="lead">Past committee<?= $committee['starts_on'] ? ', ' . e(format_date($committee['starts_on'], 'F Y')) . ' to ' . ($committee['ends_on'] ? e(format_date($committee['ends_on'], 'F Y')) : '…') : '' ?>.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php View::partial('committee-roster', ['committee' => $committee, 'people' => $people]); ?>
    </div>
</section>
<?php View::partial('committee-past', ['past' => $past, 'except' => $committee['id']]); ?>
