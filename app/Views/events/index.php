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
            <?php $byYear = []; foreach ($past as $ev) { $byYear[date('Y', strtotime($ev['starts_at']))][] = $ev; } ?>
            <?php foreach ($byYear as $year => $evs): ?>
                <h3 class="past-year"><?= e((string) $year) ?></h3>
                <div class="past-grid">
                    <?php foreach ($evs as $ev): ?>
                        <a class="card past-card" href="<?= url('/events/' . $ev['slug']) ?>">
                            <div class="past-cover"><?php if ($ev['cover']): ?><img src="<?= e(url('uploads/' . $ev['cover'])) ?>" alt="" loading="lazy"><?php else: ?><?= icon('calendar', 34) ?><?php endif; ?></div>
                            <div class="past-body">
                                <h4><?= e($ev['title']) ?></h4>
                                <p class="muted small meta-line"><span><?= icon('clock', 14) ?><?= e(format_date($ev['starts_at'], 'j M Y')) ?></span><?php if ($ev['venue']): ?><span><?= icon('map-pin', 14) ?><?= e($ev['venue']) ?></span><?php endif; ?></p>
                                <?php if ((int) $ev['photo_count'] || $ev['recap']): ?><p class="small past-extra"><?= icon('image', 14) ?><?= (int) $ev['photo_count'] ? (int) $ev['photo_count'] . ' photo' . ((int) $ev['photo_count'] > 1 ? 's' : '') : 'Write-up' ?></p><?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
