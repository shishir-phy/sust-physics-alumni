<?php
use App\Core\Membership;
$u = auth();
$member = is_member();
$active = $mine && $mine['status'] !== 'cancelled';
$statusText = [
    'confirmed'         => ['badge-success', 'You’re registered'],
    'awaiting_payment'  => ['badge-warning', 'Seat held: waiting for your payment'],
    'payment_submitted' => ['badge-warning', 'Payment submitted: waiting for verification'],
];
?>
<section class="page-head">
    <div class="container">
        <p class="muted small"><a href="<?= url('/events') ?>">Events</a></p>
        <h1><?= e($event['title']) ?></h1>
        <?php if ($event['status'] === 'cancelled'): ?><p><span class="badge badge-rejected">This event has been cancelled</span></p><?php endif; ?>
        <?php if ($event['status'] === 'draft'): ?><p><span class="badge badge-warning">Draft: only EC and admins can see this</span></p><?php endif; ?>
        <?php if ($event['summary']): ?><p class="lead"><?= e($event['summary']) ?></p><?php endif; ?>
    </div>
</section>
<section class="section">
    <div class="container event-layout">
        <div>
            <?php if ($event['cover_image']): ?><img class="article-cover" src="<?= e(url('uploads/' . $event['cover_image'])) ?>" alt=""><?php endif; ?>
            <div class="prose"><?= format_text($event['description']) ?></div>
        </div>
        <aside>
            <div class="card">
                <dl class="details details-stacked">
                    <dt>When</dt>
                    <dd><?= e(format_date($event['starts_at'], 'l, j F Y')) ?><br><?= e(format_date($event['starts_at'], 'g:i a')) ?><?= $event['ends_at'] ? ' – ' . e(format_date($event['ends_at'], date('Y-m-d', strtotime($event['ends_at'])) === date('Y-m-d', strtotime($event['starts_at'])) ? 'g:i a' : 'j M, g:i a')) : '' ?></dd>
                    <?php if ($event['venue']): ?><dt>Where</dt><dd><?= e($event['venue']) ?></dd><?php endif; ?>
                    <dt>Fee</dt>
                    <dd><?= (float) $event['fee'] > 0 ? e(money($event['fee'])) . ' per member' : 'Free' ?><?= (int) $event['max_guests'] > 0 ? '<br>' . ((float) $event['guest_fee'] > 0 ? e(money($event['guest_fee'])) . ' per guest' : 'Guests free') . ' (up to ' . (int) $event['max_guests'] . ')' : '' ?></dd>
                    <?php if ($event['capacity']): ?><dt>Seats left</dt><dd><?= max(0, (int) $event['capacity'] - $taken) ?> of <?= (int) $event['capacity'] ?></dd><?php endif; ?>
                    <?php if ($event['rsvp_deadline']): ?><dt>Register by</dt><dd><?= e(format_date($event['rsvp_deadline'], 'j M Y, g:i a')) ?></dd><?php endif; ?>
                </dl>
            </div>

            <div class="card">
                <?php if ($active): ?>
                    <?php [$cls, $txt] = $statusText[$mine['status']]; ?>
                    <p><span class="badge <?= $cls ?>"><?= $txt ?></span></p>
                    <p class="small"><?= (int) $mine['guests'] ? 'You + ' . (int) $mine['guests'] . ' guest' . ((int) $mine['guests'] > 1 ? 's' : '') : 'Just you' ?><?= (float) $mine['amount_due'] > 0 ? ' · ' . e(money($mine['amount_due'])) : '' ?></p>
                    <?php if ($mine['status'] === 'awaiting_payment'): ?>
                        <p class="muted small">Pay <?= e(money($mine['amount_due'])) ?> by bank transfer, then submit the transaction details to confirm your seat. The payment form opens with the next update; until then, contact the committee after paying.</p>
                    <?php endif; ?>
                    <?php if (in_array($mine['status'], ['confirmed', 'awaiting_payment'], true) && strtotime($event['starts_at']) > time()): ?>
                        <form method="post" action="<?= url('/events/' . $event['slug'] . '/cancel') ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-danger" data-confirm="Cancel your registration?">Cancel registration</button>
                        </form>
                    <?php endif; ?>
                <?php elseif ($closedReason !== null): ?>
                    <p class="muted"><?= e($closedReason) ?></p>
                <?php elseif (!$u): ?>
                    <h3>Register</h3>
                    <p class="muted small">Registration is for General and Life members.</p>
                    <a class="btn btn-accent btn-block" href="<?= url('/login') ?>">Log in to register</a>
                <?php elseif (!$member): ?>
                    <?php $renew = in_array(Membership::state($u), [Membership::EXPIRED, Membership::GRACE], true); ?>
                    <h3>Register</h3>
                    <p class="muted small">Event registration is for General and Life members.</p>
                    <a class="btn btn-accent btn-block" href="<?= url('/membership') ?>"><?= $u['status'] !== 'active' ? 'Membership options' : ($renew ? 'Renew to register' : 'Subscribe to register') ?></a>
                <?php else: ?>
                    <h3>Register</h3>
                    <form method="post" action="<?= url('/events/' . $event['slug'] . '/rsvp') ?>" class="form" data-fee="<?= (float) $event['fee'] ?>" data-guest-fee="<?= (float) $event['guest_fee'] ?>">
                        <?= csrf_field() ?>
                        <?php if ((int) $event['max_guests'] > 0): ?>
                            <label>Guests (family or friends)
                                <select name="guests" data-guests>
                                    <?php for ($i = 0; $i <= (int) $event['max_guests']; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
                                </select>
                            </label>
                        <?php endif; ?>
                        <label>Note <small class="muted">(optional, e.g. dietary needs)</small>
                            <input type="text" name="note" maxlength="255">
                        </label>
                        <?php if ((float) $event['fee'] > 0 || (float) $event['guest_fee'] > 0): ?>
                            <p class="small">Total: <strong data-total><?= e(money($event['fee'])) ?></strong>, paid by bank transfer.</p>
                        <?php endif; ?>
                        <button class="btn btn-accent btn-block" type="submit">Register</button>
                    </form>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</section>
