<?php
$labels = ['confirmed' => ['badge-success', 'Confirmed'], 'awaiting_payment' => ['badge-warning', 'Awaiting payment'],
           'payment_submitted' => ['badge-warning', 'Payment submitted'], 'cancelled' => ['badge-rejected', 'Cancelled']];
$seats = 0; $confirmed = 0;
$adults = 0; $children = 0; $small = 0;
foreach ($rows as $r) {
    $people = 1 + (int) $r['adult_guests'] + (int) $r['child_guests'] + (int) $r['small_children'];
    if ($r['status'] !== 'cancelled') { $seats += $people; $adults += 1 + (int) $r['adult_guests']; $children += (int) $r['child_guests']; $small += (int) $r['small_children']; }
    if ($r['status'] === 'confirmed') { $confirmed += $people; }
}
?>
<p><a href="<?= url('/admin/events') ?>">&larr; Events</a></p>
<div class="admin-head">
    <div>
        <h1><?= e($event['title']) ?></h1>
        <p class="muted"><?= e(format_date($event['starts_at'], 'j M Y, g:i a')) ?> · <?= $seats ?> people (<?= $adults ?> adults, <?= $children ?> children over 5, <?= $small ?> children 5 or under), <?= $confirmed ?> confirmed<?= $event['capacity'] ? ' · capacity ' . (int) $event['capacity'] : '' ?></p>
    </div>
    <a class="btn" href="<?= url('/admin/events/' . $event['id'] . '/attendees?format=csv') ?>">Download CSV</a>
</div>
<?php if ($rows): ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Name</th><th>Session</th><th>Type</th><th>Guests</th><th>Due</th><th>Status</th><th>Note</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): [$cls, $txt] = $labels[$r['status']]; ?>
        <tr>
            <td><strong><?= member_link($r['user_id'], $r['full_name']) ?></strong><br><span class="muted small"><?= e($r['email']) ?><?= $r['phone'] ? ' · ' . e($r['phone']) : '' ?></span></td>
            <td><?= e($r['session']) ?></td>
            <td class="small"><?= $r['attendee_type'] === 'member' ? 'Member' : 'Non-member' ?></td>
            <td class="small"><?= (int) $r['adult_guests'] ?> adult<?= (int) $r['adult_guests'] === 1 ? '' : 's' ?>, <?= (int) $r['child_guests'] ?> child<?= (int) $r['child_guests'] === 1 ? '' : 'ren' ?> over 5<?= (int) $r['small_children'] ? ', ' . (int) $r['small_children'] . ' age 5 or under' : '' ?></td>
            <td class="small"><?= (float) $r['amount_due'] > 0 ? e(money($r['amount_due'])) : 'Free' ?></td>
            <td><span class="badge <?= $cls ?>"><?= $txt ?></span></td>
            <td class="small"><?= e($r['note']) ?></td>
            <td class="nowrap">
                <form method="post" action="<?= url('/admin/events/' . $event['id'] . '/registrations/' . $r['id']) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <?php if ($r['status'] !== 'confirmed'): ?><button class="btn btn-sm" name="status" value="confirmed" title="For example, paid in cash">Confirm</button><?php endif; ?>
                    <?php if ($r['status'] !== 'cancelled'): ?><button class="btn btn-sm btn-danger" name="status" value="cancelled" data-confirm="Cancel this registration?">Cancel</button><?php endif; ?>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else: ?>
    <p class="empty">No registrations yet.</p>
<?php endif; ?>
