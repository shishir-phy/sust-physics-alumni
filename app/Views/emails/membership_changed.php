<?php
use App\Core\Membership;
use App\Core\Settings;
$btn = 'display:inline-block;background:' . App\Core\Theme::emailColors()[1] . ';color:' . App\Core\Theme::emailColors()[0] . ';padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold;';
$was = in_array($before, [Membership::ACTIVE, Membership::GRACE, Membership::LIFE], true);
?>
<p>Hi <?= e($name) ?>,</p>
<?php if ($after === Membership::LIFE): ?>
<p>Your membership status has changed: you are now a <strong>Life member</strong> of the SUST Physics Alumni Association. Thank you for your support!</p>
<p>Life membership never needs renewing. You have full access to the alumni directory, the job board, the community feed and member event rates.</p>
<?php elseif ($after === Membership::ACTIVE): ?>
<p>Your membership status has changed: you are now a <strong>General member</strong><?= $paidYear ? ', paid until <strong>31 December ' . e($paidYear) . '</strong>' : '' ?>.</p>
<p>You have full access to the alumni directory, the job board, the community feed and member event rates.</p>
<?php elseif ($after === Membership::GRACE): ?>
<p>Your General membership<?= $paidYear ? ' for <strong>' . e($paidYear) . '</strong>' : '' ?> has ended and is now <strong>due for renewal</strong>.</p>
<p>You keep member access until <strong><?= e($graceEnd) ?></strong>. Renew before then (<?= e(money(Settings::get('annual_fee', '1000'))) ?> per year) to keep using the directory, the job board and the community feed without a break.</p>
<p><a href="<?= e(url('/pay/membership')) ?>" style="<?= e($btn) ?>">Renew membership</a></p>
<?php elseif ($after === Membership::EXPIRED): ?>
<p>Your General membership has <strong>expired</strong><?= $paidYear ? ' (it was paid until 31 December ' . e($paidYear) . ')' : '' ?>. Your account stays open with non-member access: news, events and the rest of the public site.</p>
<p>You can renew at any time to get the directory, the job board and the community feed back<?= $memberId ? ', and you keep your member ID <strong>' . e($memberId) . '</strong>' : '' ?>.</p>
<p><a href="<?= e(url('/pay/membership')) ?>" style="<?= e($btn) ?>">Renew membership</a></p>
<?php else: ?>
<p>Your membership status has changed: your account is now a <strong>non-member</strong> account<?= $was ? ', so member-only areas are no longer available' : '' ?>.</p>
<?php $contact = (string) config('mail.admin_to'); ?>
<p>If you think this is a mistake, please contact the association<?= $contact !== '' ? ' at <a href="mailto:' . e($contact) . '">' . e($contact) . '</a>' : '' ?>. You can become a member again at any time.</p>
<p><a href="<?= e(url('/membership')) ?>" style="<?= e($btn) ?>">See membership options</a></p>
<?php endif; ?>
<?php if ($memberId && in_array($after, [Membership::LIFE, Membership::ACTIVE], true)): ?>
<p>Your member ID: <strong><?= e($memberId) ?></strong></p>
<?php endif; ?>
<p>You can see your status any time on <a href="<?= e(url('/account')) ?>">your account page</a>.</p>
