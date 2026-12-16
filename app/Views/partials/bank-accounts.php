<?php /** @var array $accounts */ ?>
<div class="card pay-to">
    <h3>1. Transfer the money to</h3>
    <?php if ($accounts): ?>
        <div class="bank-list">
        <?php foreach ($accounts as $a): ?>
            <div class="bank">
                <p class="bank-name"><?= e($a['bank_name']) ?><?= $a['branch'] ? ' <span class="muted">· ' . e($a['branch']) . '</span>' : '' ?></p>
                <dl class="details">
                    <dt>Account name</dt><dd><?= e($a['account_name']) ?></dd>
                    <dt>Account number</dt><dd><strong class="mono" data-copy-text><?= e($a['account_number']) ?></strong> <button type="button" class="btn btn-sm copy-btn" data-copy>Copy</button></dd>
                    <?php if ($a['routing_number']): ?><dt>Routing number</dt><dd class="mono"><?= e($a['routing_number']) ?></dd><?php endif; ?>
                    <?php if ($a['swift_code']): ?><dt>SWIFT</dt><dd class="mono"><?= e($a['swift_code']) ?></dd><?php endif; ?>
                </dl>
                <?php if ($a['instructions']): ?><p class="muted small"><?= e($a['instructions']) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="muted">The association’s bank details will appear here soon. Please <a href="<?= url('/contact') ?>">contact us</a> for them.</p>
    <?php endif; ?>
</div>
