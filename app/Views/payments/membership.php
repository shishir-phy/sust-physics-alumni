<?php
use App\Core\Membership;
use App\Core\View;
$old = App\Core\Session::get('_old', []);
$state = Membership::state($user);
?>
<section class="page-head">
    <div class="container">
        <h1><?= $state === Membership::ACTIVE ? 'Pay ahead or become a life member' : ($state === Membership::NON_MEMBER ? 'Become a member' : 'Renew your membership') ?></h1>
        <p class="lead">Your membership now: <strong><?= e(Membership::label($user)) ?></strong><?= $user['membership_paid_until'] ? ', paid until ' . e(format_date($user['membership_paid_until'])) : '' ?>.</p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <?php if ($pending): ?>
            <div class="alert alert-warning"><span>You already have <?= count($pending) ?> membership payment<?= count($pending) > 1 ? 's' : '' ?> waiting for confirmation. Only submit another one if you made a separate transfer. <a href="<?= url('/account/payments') ?>">See my payments</a></span></div>
        <?php endif; ?>

        <form method="get" action="<?= url('/pay/membership') ?>" class="card plan-picker" data-plan-picker>
            <h3>Choose</h3>
            <label class="plan-option<?= $plan === 'general' ? ' selected' : '' ?>">
                <input type="radio" name="plan" value="general"<?= $plan === 'general' ? ' checked' : '' ?> data-autosubmit>
                <span><strong>General membership</strong> · <?= e(money($annual)) ?> per year</span>
                <?php if ($plan === 'general'): [$from, $to] = Membership::annualCoverage($user, $years); ?>
                    <span class="plan-years">
                        for
                        <select name="years" data-autosubmit>
                            <?php for ($i = 1; $i <= App\Controllers\PaymentController::MAX_YEARS; $i++): ?>
                                <option value="<?= $i ?>"<?= $i === $years ? ' selected' : '' ?>><?= $i ?> year<?= $i > 1 ? 's' : '' ?></option>
                            <?php endfor; ?>
                        </select>
                        = <strong><?= e(money($annual * $years)) ?></strong>, covering <strong><?= $from ?><?= $to !== $from ? '–' . $to : '' ?></strong>
                    </span>
                <?php endif; ?>
            </label>
            <label class="plan-option<?= $plan === 'life' ? ' selected' : '' ?>">
                <input type="radio" name="plan" value="life"<?= $plan === 'life' ? ' checked' : '' ?> data-autosubmit>
                <span><strong>Life membership</strong> · <?= e(money($life)) ?> once, never renew</span>
            </label>
            <noscript><button class="btn btn-sm" type="submit">Update</button></noscript>
        </form>

        <?php View::partial('bank-accounts', ['accounts' => $accounts]); ?>

        <form method="post" action="<?= url('/pay/membership') ?>" class="card form" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="plan" value="<?= e($plan) ?>">
            <input type="hidden" name="years" value="<?= (int) $years ?>">
            <h3>2. Tell us about your transfer of <?= e(money($plan === 'life' ? $life : $annual * $years)) ?></h3>
            <?php View::partial('transfer-fields', ['accounts' => $accounts]); ?>
            <div class="form-actions">
                <button class="btn btn-accent" type="submit">Submit payment details</button>
                <span class="muted small">An admin checks the transfer, then your membership is activated and you get an email.</span>
            </div>
        </form>
    </div>
</section>
