<?php use App\Core\View; ?>
<section class="page-head">
    <div class="container">
        <p class="muted small"><a href="<?= url('/events/' . $event['slug']) ?>"><?= e($event['title']) ?></a></p>
        <h1>Pay your registration fee</h1>
        <p class="lead">
            Amount: <strong><?= e(money($reg['amount_due'])) ?></strong>
            (<?= $reg['attendee_type'] === 'member' ? 'member' : 'non-member' ?><?= (int) $reg['adult_guests'] ? ' + ' . (int) $reg['adult_guests'] . ' adult guest' . ((int) $reg['adult_guests'] > 1 ? 's' : '') : '' ?><?= (int) $reg['child_guests'] ? ' + ' . (int) $reg['child_guests'] . ' child' . ((int) $reg['child_guests'] > 1 ? 'ren' : '') . ' over 5' : '' ?><?= (int) ($reg['small_children'] ?? 0) ? ' + ' . (int) $reg['small_children'] . ' child' . ((int) $reg['small_children'] > 1 ? 'ren' : '') . ' 5 or under (free)' : '' ?>)
        </p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <?php View::partial('bank-accounts', ['accounts' => $accounts]); ?>
        <form method="post" action="<?= url('/events/' . $event['slug'] . '/pay') ?>" class="card form" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <h3>2. Tell us about your transfer of <?= e(money($reg['amount_due'])) ?></h3>
            <?php View::partial('transfer-fields', ['accounts' => $accounts]); ?>
            <div class="form-actions">
                <button class="btn btn-accent" type="submit">Submit payment details</button>
                <a href="<?= url('/events/' . $event['slug']) ?>">Back to the event</a>
            </div>
        </form>
    </div>
</section>
