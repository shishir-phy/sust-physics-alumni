<?php use App\Core\Payments; ?>
<p>A payment is waiting for verification:</p>
<p><strong><?= e(money($p['amount'])) ?></strong> · <?= e(Payments::describe($p)) ?><br>
From <?= e($p['user_name'] ?: $p['sender_name']) ?> · transaction <?= e($p['transaction_ref']) ?> on <?= e(format_date($p['transfer_date'])) ?></p>
<p><a href="<?= e(url('/admin/payments/' . $p['id'])) ?>">Review the payment</a></p>
