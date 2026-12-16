<section class="page-head">
    <div class="container">
        <h1>Events</h1>
        <p class="lead">Reunions, seminars and get-togethers. Open an event to see the fees and register.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <h2>Upcoming</h2>
        <?php if ($upcoming): ?>
            <div class="event-list">
                <?php foreach ($upcoming as $ev): ?>
                    <a class="card event-row" href="<?= url('/events/' . $ev['slug']) ?>">
                        <?php if ($ev['thumb']): ?>
                            <img class="event-thumb" src="<?= e(url('uploads/' . $ev['thumb'])) ?>" alt="" loading="lazy">
                        <?php endif; ?>
                        <div class="date-badge">
                            <span><?= e(date('M', strtotime($ev['starts_at']))) ?></span>
                            <strong><?= e(date('j', strtotime($ev['starts_at']))) ?></strong>
                        </div>
                        <div class="event-row-body">
                            <h3><?= e($ev['title']) ?> <?php if ($ev['status'] === 'cancelled'): ?><span class="badge badge-rejected">Cancelled</span><?php endif; ?></h3>
                            <p class="muted small"><?= e(format_date($ev['starts_at'], 'l, j F Y · g:i a')) ?><?= $ev['venue'] ? ' · ' . e($ev['venue']) : '' ?></p>
                            <?php if ($ev['summary']): ?><p><?= e($ev['summary']) ?></p><?php endif; ?>
                        </div>
                        <div class="event-row-meta small">
                            <strong><?= (float) $ev['member_fee'] > 0 ? e(money($ev['member_fee'])) : 'Free' ?><?= (float) $ev['member_fee'] > 0 ? ' <span class="muted">members</span>' : '' ?></strong>
                            <?php if ((int) $ev['open_to_nonmembers']): ?><span class="muted">Open to non-members</span><?php endif; ?>
                            <?php if ($ev['capacity']): ?><span class="muted"><?= max(0, (int) $ev['capacity'] - (int) $ev['taken']) ?> places left</span><?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty">No upcoming events right now. Check back soon.</p>
        <?php endif; ?>

        <?php if ($past): ?>
            <h2 class="mt">Past events</h2>
            <ul class="link-list">
                <?php foreach ($past as $ev): ?>
                    <li><a href="<?= url('/events/' . $ev['slug']) ?>"><?= e($ev['title']) ?></a> <span class="muted small"><?= e(format_date($ev['starts_at'])) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
