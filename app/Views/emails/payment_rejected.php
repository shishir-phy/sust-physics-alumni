<?php use App\Core\Payments; ?>
<p>Hi <?= e($name) ?>,</p>
<p>We could not verify your payment of <?= e(money($p['amount'])) ?> (<?= e(Payments::describe($p)) ?>, transaction <?= e($p['transaction_ref']) ?>).</p>
<?php if (!empty($p['admin_note'])): ?><p><strong>Reason:</strong> <?= e($p['admin_note']) ?></p><?php endif; ?>
<p>Please check the details and submit them again<?= $p['purpose'] === 'event' ? ' from the event page (your place is still held)' : '' ?>, or reply to this email if you think this is a mistake.</p>
