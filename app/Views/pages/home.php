<?php use App\Core\Settings; ?>
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-text">
            <p class="eyebrow">Department of Physics · SUST, Sylhet</p>
            <h1>Once a SUSTian physicist, always part of the family.</h1>
            <p class="lead"><?= e(Settings::get('home_intro')) ?></p>
            <div class="hero-actions">
                <?php if (!auth()): ?>
                    <a class="btn btn-accent btn-lg" href="<?= url('/register') ?>">Become a member</a>
                    <a class="btn btn-ghost btn-lg" href="<?= url('/login') ?>">Member login</a>
                <?php else: ?>
                    <a class="btn btn-accent btn-lg" href="<?= url('/directory') ?>">Find classmates</a>
                    <a class="btn btn-ghost btn-lg" href="<?= url('/events') ?>">Upcoming events</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-art" aria-hidden="true">
            <svg viewBox="0 0 200 200" class="atom">
                <circle cx="100" cy="100" r="10" />
                <ellipse cx="100" cy="100" rx="85" ry="30" />
                <ellipse cx="100" cy="100" rx="85" ry="30" transform="rotate(60 100 100)" />
                <ellipse cx="100" cy="100" rx="85" ry="30" transform="rotate(120 100 100)" />
            </svg>
        </div>
    </div>
</section>

<section class="stats-band">
    <div class="container stats">
        <div><strong>1,200+</strong><span>Graduates worldwide</span></div>
        <div><strong><?= number_format($stats['members']) ?></strong><span>Registered members</span></div>
        <div><strong><?= number_format(max($stats['countries'], 1)) ?></strong><span>Countries</span></div>
        <div><strong><?= number_format($stats['sessions']) ?></strong><span>Sessions represented</span></div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Upcoming events</h2>
            <a href="<?= url('/events') ?>">All events &rarr;</a>
        </div>
        <?php if ($events): ?>
            <div class="card-grid">
                <?php foreach ($events as $ev): ?>
                    <a class="card event-card" href="<?= url('/events/' . $ev['slug']) ?>">
                        <div class="date-badge">
                            <span><?= e(date('M', strtotime($ev['starts_at']))) ?></span>
                            <strong><?= e(date('j', strtotime($ev['starts_at']))) ?></strong>
                        </div>
                        <div>
                            <h3><?= e($ev['title']) ?></h3>
                            <p class="muted"><?= e($ev['venue']) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty">No upcoming events right now. Check back soon.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <h2>Latest news</h2>
            <a href="<?= url('/news') ?>">All news &rarr;</a>
        </div>
        <?php if ($news): ?>
            <div class="card-grid">
                <?php foreach ($news as $n): ?>
                    <a class="card" href="<?= url('/news/' . $n['slug']) ?>">
                        <p class="muted small"><?= e(format_date($n['published_at'])) ?></p>
                        <h3><?= e($n['title']) ?></h3>
                        <p><?= e($n['summary']) ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty">News from the association will appear here.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container feature-grid">
        <div class="feature">
            <h3>Alumni directory</h3>
            <p>Reconnect with batchmates and find physicists by session, country or field.</p>
            <a href="<?= url('/directory') ?>">Browse the directory &rarr;</a>
        </div>
        <div class="feature">
            <h3>Job board</h3>
            <p>Jobs, PhD positions and scholarships shared by alumni for alumni and students.</p>
            <a href="<?= url('/jobs') ?>">See opportunities &rarr;</a>
        </div>
        <div class="feature">
            <h3>Give back</h3>
            <p>Support scholarships, department activities and alumni events with a donation.</p>
            <a href="<?= url('/donate') ?>">Donate &rarr;</a>
        </div>
    </div>
</section>
