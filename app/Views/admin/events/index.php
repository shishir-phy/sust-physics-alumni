<div class="admin-head">
    <h1>Events</h1>
    <a class="btn btn-accent" href="<?= url('/admin/events/new') ?>">New event</a>
</div>
<?php if ($events): ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Event</th><th>When</th><th>Status</th><th>Registrations</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($events as $ev): ?>
        <tr>
            <td><a href="<?= url('/events/' . $ev['slug']) ?>"><?= e($ev['title']) ?></a><br><span class="muted small">Members <?= (float) $ev['member_fee'] > 0 ? e(money($ev['member_fee'])) : 'free' ?><?= (int) $ev['open_to_nonmembers'] ? ' · non-members ' . ((float) $ev['nonmember_fee'] > 0 ? e(money($ev['nonmember_fee'])) : 'free') : ' · members only' ?></span></td>
            <td class="small"><?= e(format_date($ev['starts_at'], 'j M Y, g:i a')) ?></td>
            <td><span class="badge <?= ['published' => 'badge-success', 'draft' => 'badge-warning', 'cancelled' => 'badge-rejected'][$ev['status']] ?>"><?= e(ucfirst($ev['status'])) ?></span></td>
            <td class="small"><?= (int) $ev['regs'] ?> (<?= (int) $ev['seats'] ?> people<?= $ev['capacity'] ? ' of ' . (int) $ev['capacity'] : '' ?>)</td>
            <td class="nowrap">
                <a class="btn btn-sm" href="<?= url('/admin/events/' . $ev['id'] . '/attendees') ?>">Attendees</a>
                <a class="btn btn-sm" href="<?= url('/admin/events/' . $ev['id'] . '/edit') ?>">Edit</a>
                <?php if (!(int) $ev['regs']): ?>
                <form method="post" action="<?= url('/admin/events/' . $ev['id'] . '/delete') ?>" class="inline-form">
                    <?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Delete this event?">Delete</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else: ?>
    <p class="empty">No events yet.</p>
<?php endif; ?>
