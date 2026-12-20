<?php
use App\Controllers\EventController;
use App\Core\Membership;
use App\Core\View;
$u = auth();
$type = EventController::attendeeType($u, $event);
$active = $mine && $mine['status'] !== 'cancelled';
$statusText = [
    'confirmed'         => ['badge-success', 'You’re registered'],
    'awaiting_payment'  => ['badge-warning', 'Place held: waiting for your payment'],
    'payment_submitted' => ['badge-warning', 'Payment submitted: waiting for verification'],
];
$fee = fn ($x) => (float) $x > 0 ? e(money($x)) : 'Free';
$maxGuests = (int) $event['max_guests'];
$anyFee = (float) $event['member_fee'] + (float) $event['nonmember_fee'] + (float) $event['adult_guest_fee'] + (float) $event['child_guest_fee'] > 0;
$guestsText = function (int $a, int $c, int $s = 0): string {
    $parts = [];
    if ($a) { $parts[] = $a . ' adult' . ($a > 1 ? 's' : ''); }
    if ($c) { $parts[] = $c . ' child' . ($c > 1 ? 'ren' : '') . ' over 5'; }
    if ($s) { $parts[] = $s . ' child' . ($s > 1 ? 'ren' : '') . ' 5 or under'; }
    $last = array_pop($parts);
    return $last ? 'You + ' . ($parts ? implode(', ', $parts) . ' and ' : '') . $last : 'Just you';
};
?>
<?php if ($images): ?>
    <section class="banner-wrap"><div class="container"><?php View::partial('banner-slideshow', ['images' => $images]); ?></div></section>
<?php endif; ?>
<section class="page-head<?= $images ? ' page-head-tight' : '' ?>">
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
        <div class="prose prose-justify"><?= markdown($event['description']) ?></div>
        <?php App\Core\View::partial('attachments', ['items' => $attachments ?? []]); ?>
        <aside>
            <div class="card">
                <dl class="details details-stacked">
                    <dt>When</dt>
                    <dd><?= e(format_date($event['starts_at'], 'l, j F Y')) ?><br><?= e(format_date($event['starts_at'], 'g:i a')) ?><?= $event['ends_at'] ? ' – ' . e(format_date($event['ends_at'], date('Y-m-d', strtotime($event['ends_at'])) === date('Y-m-d', strtotime($event['starts_at'])) ? 'g:i a' : 'j M, g:i a')) : '' ?></dd>
                    <?php if ($event['venue']): ?><dt>Where</dt><dd><?= e($event['venue']) ?></dd><?php endif; ?>
                    <dt>Registration fee</dt>
                    <dd>
                        <table class="fee-table">
                            <tr><td>Members</td><td><?= $fee($event['member_fee']) ?></td></tr>
                            <?php if ((int) $event['open_to_nonmembers']): ?>
                                <tr><td>Non-members</td><td><?= $fee($event['nonmember_fee']) ?></td></tr>
                            <?php endif; ?>
                            <?php if ($maxGuests): ?>
                                <tr><td>Adult guest</td><td><?= $fee($event['adult_guest_fee']) ?></td></tr>
                                <tr><td>Child guest (over 5 years old)</td><td><?= $fee($event['child_guest_fee']) ?></td></tr>
                                <tr><td>Child 5 or under</td><td>Free</td></tr>
                            <?php endif; ?>
                        </table>
                        <span class="muted small">
                            <?= (int) $event['open_to_nonmembers'] ? 'Open to members and non-members.' : 'Members only (General and Life).' ?>
                            <?= $maxGuests ? ' Up to ' . $maxGuests . ' guest' . ($maxGuests > 1 ? 's' : '') . ' (spouse, children…) per registration.' : '' ?>
                        </span>
                    </dd>
                    <?php if ($event['capacity']): ?><dt>Places left</dt><dd><?= max(0, (int) $event['capacity'] - $taken) ?> of <?= (int) $event['capacity'] ?></dd><?php endif; ?>
                    <?php if ($event['rsvp_deadline']): ?><dt>Register by</dt><dd><?= e(format_date($event['rsvp_deadline'], 'j M Y, g:i a')) ?></dd><?php endif; ?>
                </dl>
            </div>

            <div class="card">
                <?php if ($active): ?>
                    <?php [$cls, $txt] = $statusText[$mine['status']]; ?>
                    <p><span class="badge <?= $cls ?>"><?= $txt ?></span></p>
                    <p class="small"><?= e($guestsText((int) $mine['adult_guests'], (int) $mine['child_guests'], (int) $mine['small_children'])) ?> · registered as a <?= $mine['attendee_type'] === 'member' ? 'member' : 'non-member' ?><?= (float) $mine['amount_due'] > 0 ? ' · ' . e(money($mine['amount_due'])) : '' ?></p>
                    <?php if ($mine['status'] === 'awaiting_payment'): ?>
                        <p class="muted small">Pay <?= e(money($mine['amount_due'])) ?> by bank transfer, then submit the transaction details to confirm your place.</p>
                        <p><a class="btn btn-accent btn-block" href="<?= url('/events/' . $event['slug'] . '/pay') ?>">Pay and submit details</a></p>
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
                    <p class="muted small">Log in with your alumni account to register.</p>
                    <a class="btn btn-accent btn-block" href="<?= url('/login') ?>">Log in to register</a>
                    <p class="small center"><a href="<?= url('/register') ?>">Create a free account</a></p>
                <?php elseif ($u['status'] !== 'active'): ?>
                    <h3>Register</h3>
                    <p class="muted small">You can register once your account is approved.</p>
                <?php elseif ($type === null): ?>
                    <?php $renew = in_array(Membership::state($u), [Membership::EXPIRED, Membership::GRACE], true); ?>
                    <h3>Register</h3>
                    <p class="muted small">This event is for General and Life members.</p>
                    <a class="btn btn-accent btn-block" href="<?= url('/pay/membership') ?>"><?= $renew ? 'Renew to register' : 'Become a member to register' ?></a>
                <?php else: ?>
                    <h3>Register</h3>
                    <p class="small">You’re registering as a <strong><?= $type === 'member' ? 'member' : 'non-member' ?></strong>: <?= $fee($type === 'member' ? $event['member_fee'] : $event['nonmember_fee']) ?>.</p>
                    <form method="post" action="<?= url('/events/' . $event['slug'] . '/rsvp') ?>" class="form" data-rsvp
                          data-base="<?= (float) ($type === 'member' ? $event['member_fee'] : $event['nonmember_fee']) ?>"
                          data-adult="<?= (float) $event['adult_guest_fee'] ?>" data-child="<?= (float) $event['child_guest_fee'] ?>" data-max="<?= $maxGuests ?>">
                        <?= csrf_field() ?>
                        <?php if ($maxGuests): ?>
                            <div class="grid-2">
                                <label>Adult guests
                                    <select name="adult_guests" data-adults><?php for ($i = 0; $i <= $maxGuests; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?></select>
                                </label>
                                <label>Child guests (over 5 years old)
                                    <select name="child_guests" data-children><?php for ($i = 0; $i <= $maxGuests; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?></select>
                                </label>
                            </div>
                            <label>Children 5 years old or under <small class="muted">(free, not counted in the guest limit)</small>
                                <select name="small_children"><?php for ($i = 0; $i <= EventController::MAX_SMALL_CHILDREN; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?></select>
                            </label>
                            <p class="field-error" data-guest-error hidden>Up to <?= $maxGuests ?> guest<?= $maxGuests > 1 ? 's' : '' ?> in total.</p>
                        <?php endif; ?>
                        <label>Note <small class="muted">(optional, e.g. dietary needs, children’s ages)</small>
                            <input type="text" name="note" maxlength="255">
                        </label>
                        <?php if ($anyFee): ?>
                            <p class="small">Total: <strong data-total><?= e(money($type === 'member' ? $event['member_fee'] : $event['nonmember_fee'])) ?></strong>, paid by bank transfer.</p>
                        <?php endif; ?>
                        <button class="btn btn-accent btn-block" type="submit">Register</button>
                    </form>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</section>
<?php if (!empty($event['recap']) || $photos): ?>
<section class="section section-alt" id="how-it-went">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow"><?= $isPast ? 'After the event' : 'Photos' ?></p><h2><?= $isPast ? 'How it went' : 'Photos' ?></h2></div></div>
        <?php if (!empty($event['recap'])): ?><div class="prose prose-justify recap"><?= markdown($event['recap']) ?></div><?php endif; ?>
        <?php if ($photos): ?>
            <div class="photo-gallery">
                <?php foreach ($photos as $ph): ?>
                    <figure>
                        <a href="<?= e(url('uploads/' . $ph['path'])) ?>" target="_blank" rel="noopener"><img src="<?= e(url('uploads/' . $ph['path'])) ?>" alt="<?= e((string) ($ph['caption'] ?? '')) ?>" loading="lazy"></a>
                        <?php if ($ph['caption']): ?><figcaption><?= e($ph['caption']) ?></figcaption><?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
