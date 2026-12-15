<?php
use App\Core\Membership;
$state = Membership::state($user);
$renew = in_array($state, [Membership::EXPIRED, Membership::GRACE], true);
?>
<section class="container narrow error-page">
    <p class="eyebrow">Members only</p>
    <h1><?= $renew ? 'Renew your membership to continue' : 'This area is for subscribed members' ?></h1>
    <p class="muted">
        <?php if ($renew): ?>
            Your General membership has expired. Renew it to use the alumni directory, the job board and event registration again.
        <?php else: ?>
            The alumni directory, job board and event registration are open to General and Life members.
        <?php endif; ?>
    </p>
    <div class="btn-row" style="justify-content:center">
        <a class="btn btn-accent" href="<?= url('/membership') ?>"><?= $renew ? 'Renew membership' : 'Subscribe' ?></a>
        <a class="btn" href="<?= url('/account') ?>">My account</a>
    </div>
</section>
