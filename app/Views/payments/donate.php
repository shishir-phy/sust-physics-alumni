<?php
use App\Core\View;
$old = App\Core\Session::get('_old', []);
$u = auth();
?>
<section class="page-head">
    <div class="container">
        <h1>Support the association</h1>
        <p class="lead">Your donation funds scholarships for current students, department activities and alumni events. Every taka is accounted for and reported to members.</p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <?php View::partial('bank-accounts', ['accounts' => $accounts]); ?>
        <form method="post" action="<?= url('/donate') ?>" class="card form" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <h3>2. Tell us about your donation</h3>
            <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <div class="grid-2">
                <label>Amount (BDT) *
                    <input type="number" name="amount" min="1" step="1" value="<?= e($old['amount'] ?? '') ?>" required>
                    <?= field_error('amount') ?>
                </label>
                <?php if (!$u): ?>
                    <label>Your email * <small class="muted">(for the confirmation)</small>
                        <input type="email" name="payer_email" value="<?= e($old['payer_email'] ?? '') ?>" required maxlength="190">
                        <?= field_error('payer_email') ?>
                    </label>
                <?php endif; ?>
            </div>
            <?php View::partial('transfer-fields', ['accounts' => $accounts]); ?>
            <fieldset>
                <legend>On our donors list</legend>
                <label class="check"><input type="radio" name="donor_display" value="name"<?= ($old['donor_display'] ?? 'name') === 'name' ? ' checked' : '' ?>> Show my name (never the amount)</label>
                <label class="check"><input type="radio" name="donor_display" value="anonymous"<?= ($old['donor_display'] ?? '') === 'anonymous' ? ' checked' : '' ?>> Keep me anonymous</label>
                <?= field_error('donor_display') ?>
            </fieldset>
            <div class="form-actions"><button class="btn btn-accent" type="submit">Submit donation details</button></div>
        </form>

        <?php if ($donors): ?>
            <div class="card">
                <h3>Thank you to our donors</h3>
                <ul class="donor-list">
                    <?php foreach ($donors as $d): ?><li><?= e($d['name']) ?><?= $d['session'] ? ' <span class="muted small">(' . e($d['session']) . ')</span>' : '' ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>
