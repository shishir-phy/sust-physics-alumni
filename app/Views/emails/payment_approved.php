<?php use App\Core\Payments; ?>
<p>Hi <?= e($name) ?>,</p>
<p>We have received your payment of <strong><?= e(money($p['amount'])) ?></strong> (<?= e(Payments::describe($p)) ?>, transaction <?= e($p['transaction_ref']) ?>). Thank you!</p>
<?php if ($p['purpose'] === 'annual_fee' && $p['covers_from']): ?>
<p>Your General membership now covers <strong><?= e($p['covers_from']) ?><?= $p['covers_to'] != $p['covers_from'] ? '–' . e($p['covers_to']) : '' ?></strong>.</p>
<?php if (($p['status_change'] ?? null) === App\Core\Membership::ACTIVE): ?>
<p>Your membership status has changed: you are now an <strong>active General member</strong>, with full access to the alumni directory, the job board and the community feed.</p>
<?php endif; ?>
<?php elseif ($p['purpose'] === 'life_membership'): ?>
<p>Your membership status has changed: welcome as a <strong>life member</strong> of the SUST Physics Alumni Association! Life membership never needs renewing.</p>
<?php elseif ($p['purpose'] === 'event'): ?>
<p>Your place at <strong><?= e($p['event_title']) ?></strong> is confirmed. See you there!</p>
<?php elseif ($p['purpose'] === 'donation'): ?>
<p>Your donation helps current students and the alumni community. We are grateful for your support.</p>
<?php endif; ?>
<?php if (!empty($p['admin_note'])): ?><p>Note from the committee: <?= e($p['admin_note']) ?></p><?php endif; ?>
