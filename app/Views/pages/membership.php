<?php
use App\Core\Membership;
use App\Core\Settings;
$annual = (int) Settings::get('annual_fee', '1000');
$life = (int) Settings::get('life_membership_fee', '10000');
$u = auth();
$state = $u ? Membership::state($u) : null;
$startYear = Membership::coverageStartYear();
?>
<section class="page-head">
    <div class="container">
        <h1>Membership</h1>
        <p class="lead">Joining is free. Every approved graduate gets a free account. A General or Life membership opens the alumni directory and the job board, and gives member prices for events.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if ($u && $u['status'] === 'active'): ?>
            <div class="alert alert-info">
                <span>Your membership: <strong><?= e(Membership::label($u)) ?></strong><?php
                if ($state === Membership::ACTIVE || $state === Membership::GRACE): ?>, paid until <?= e(format_date($u['membership_paid_until'])) ?><?php endif; ?>.</span>
            </div>
        <?php endif; ?>

        <div class="plan-grid">
            <div class="card plan">
                <h2>General membership</h2>
                <p class="price"><?= money($annual) ?> <small>per year</small></p>
                <ul>
                    <li>Runs for the calendar year (January to December).</li>
                    <li>You keep access until 31 January while you renew.</li>
                    <li>Payments from 1 November count toward the next year.</li>
                    <li>Pay for several years at once if you like.</li>
                </ul>
                <p class="muted small">A payment made today starts with <?= $startYear ?><?php
                    if ($u && $u['membership_type'] === 'general' && $u['membership_paid_until']) {
                        [$f] = Membership::annualCoverage($u, 1); echo ' (for you: ' . $f . ', continuing your current membership)';
                    } ?>.</p>
            </div>
            <div class="card plan plan-featured">
                <h2>Life membership</h2>
                <p class="price"><?= money($life) ?> <small>one time</small></p>
                <ul>
                    <li>Never needs renewing.</li>
                    <li>Full access to every member feature for life.</li>
                    <li>General members can upgrade at any time by paying the full fee.</li>
                </ul>
            </div>
        </div>

        <div class="card">
            <h2>How to pay</h2>
            <ol>
                <li>Transfer the fee to the association’s bank account.</li>
                <li>Submit the transaction details (and a receipt photo if you have one) from your account.</li>
                <li>An admin checks the transfer and activates your membership. You’ll get an email.</li>
            </ol>
            <?php if (!$u): ?>
                <p><a class="btn btn-accent" href="<?= url('/register') ?>">Create your free account first</a></p>
            <?php elseif ($u['status'] !== 'active'): ?>
                <p class="muted">You can pay once your account is approved.</p>
            <?php elseif ($u['membership_type'] !== 'life'): ?>
                <div class="btn-row">
                    <a class="btn btn-accent" href="<?= url('/pay/membership?plan=general') ?>">Pay General membership</a>
                    <a class="btn" href="<?= url('/pay/membership?plan=life') ?>">Pay Life membership</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Who can see what</h2>
            <div class="table-wrap">
            <table class="table">
                <thead><tr><th></th><th>Non-member / Expired</th><th>General / Life</th></tr></thead>
                <tbody>
                    <tr><td>Home, about, news, donate</td><td>✓</td><td>✓</td></tr>
                    <tr><td>Event list</td><td>✓</td><td>✓</td></tr>
                    <tr><td>Register for events</td><td>When the event is open to non-members, at the non-member fee</td><td>✓ at the member fee</td></tr>
                    <tr><td>Alumni directory</td><td>✗</td><td>✓</td></tr>
                    <tr><td>Job board</td><td>✗</td><td>✓</td></tr>
                </tbody>
            </table>
            </div>
        </div>
    </div>
</section>
