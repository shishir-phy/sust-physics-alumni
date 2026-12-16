<?php
use App\Core\Settings;
use App\Core\View;
/** @var array $slides @var array $stats @var array $events @var array $news @var array $committee */
$pos = fn (array $s) => sprintf('object-position:%s%% %s%%', $s['focus_x'], $s['focus_y']);
?>
<section class="home-hero" data-slideshow<?= count($slides) > 1 ? ' data-autoplay="7000"' : '' ?> aria-roledescription="carousel" aria-label="Photos from SUST">
    <div class="hero-slides">
        <?php foreach ($slides as $k => $s): ?>
            <figure class="banner-slide<?= $k === 0 ? ' active' : '' ?>" aria-hidden="<?= $k === 0 ? 'false' : 'true' ?>">
                <img src="<?= e($s['src']) ?>" srcset="<?= e($s['small']) ?> 1000w, <?= e($s['src']) ?> 2000w" sizes="100vw" alt="<?= e((string) $s['caption']) ?>" style="<?= $pos($s) ?>"<?= $k > 0 ? ' loading="lazy"' : ' fetchpriority="high"' ?>>
                <?php if ($s['caption']): ?><figcaption class="hero-caption"><?= e($s['caption']) ?></figcaption><?php endif; ?>
            </figure>
        <?php endforeach; ?>
    </div>
    <div class="container hero-content">
        <p class="eyebrow">Department of Physics · SUST, Sylhet</p>
        <h1>Where alumni connect, grow and thrive.</h1>
        <p class="lead"><?= e(Settings::get('home_intro')) ?></p>
        <div class="hero-actions">
            <?php if (!auth()): ?>
                <a class="btn btn-accent btn-lg" href="<?= url('/register') ?>">Join the association</a>
                <a class="btn btn-ghost btn-lg" href="<?= url('/login') ?>">Member login</a>
            <?php else: ?>
                <a class="btn btn-accent btn-lg" href="<?= url('/feed') ?>">Go to the community</a>
                <a class="btn btn-ghost btn-lg" href="<?= url('/events') ?>">Upcoming events</a>
            <?php endif; ?>
        </div>
    </div>
    <?php if (count($slides) > 1): ?>
        <div class="banner-dots">
            <?php foreach ($slides as $k => $s): ?>
                <button type="button" data-dot="<?= $k ?>" aria-label="Photo <?= $k + 1 ?>"<?= $k === 0 ? ' class="active"' : '' ?>></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="stats-band" aria-label="The association in numbers">
    <div class="container stats">
        <div><strong>1,200+</strong><span>Physics graduates worldwide</span></div>
        <div><strong>30+</strong><span>Academic sessions</span></div>
        <div><strong>20+</strong><span>Countries our alumni live in</span></div>
        <div><strong><?= number_format($stats['members']) ?></strong><span>Members on this site</span></div>
    </div>
</section>

<section class="section">
    <div class="container intro-grid">
        <div>
            <p class="eyebrow">About us</p>
            <h2>One department, one family, wherever we are</h2>
            <p class="lead">The SUST Physics Alumni Association (SPAA) was founded in 2024 by graduates of the Department of Physics at Shahjalal University of Science and Technology. It brings together everyone who studied physics at SUST, from the first batches to the newest graduates.</p>
            <p>We keep alumni in touch with each other and with the department, share opportunities, celebrate each other’s work, and give something back to the students who come after us. The association is run by an elected executive committee under its own constitution.</p>
            <ul class="pill-list" aria-label="Our values">
                <li>Unity</li><li>Excellence</li><li>Integrity</li><li>Innovation</li>
            </ul>
            <p class="mt-sm"><a class="btn" href="<?= url('/about') ?>">More about the association</a></p>
        </div>
        <div class="intro-photo">
            <img src="<?= asset('img/home/forest-walkway-1000.jpg') ?>" alt="Aerial view of a walkway through the trees on the SUST campus" loading="lazy">
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Get together</p><h2>Upcoming events</h2></div>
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
                            <p class="muted small"><?= e(date('l, j F Y', strtotime($ev['starts_at']))) ?><?= $ev['venue'] ? ' · ' . e($ev['venue']) : '' ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty">No upcoming events right now. Check back soon.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">For members</p><h2>What you can do here</h2></div>
        </div>
        <div class="feature-grid feature-grid-4">
            <div class="feature">
                <div class="feature-icon"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M16 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4Zm-8 1a3 3 0 1 0-3-3 3 3 0 0 0 3 3Zm8 1c-2.7 0-8 1.3-8 4v3h16v-3c0-2.7-5.3-4-8-4Zm-8 0c-.3 0-.7 0-1.1.1A4.8 4.8 0 0 1 9 17v3H1v-2.5C1 15.2 5.7 13 8 13Z"/></svg></div>
                <h3>Alumni directory</h3>
                <p>Find batchmates by session, country or field, and see where physics took them.</p>
                <a href="<?= url('/directory') ?>">Browse the directory &rarr;</a>
            </div>
            <div class="feature">
                <div class="feature-icon"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M20 2H4a2 2 0 0 0-2 2v18l4-4h14a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2ZM6 9h12v2H6Zm8 5H6v-2h8Zm4-6H6V6h12Z"/></svg></div>
                <h3>Community</h3>
                <p>Share news, photos and questions, and run polls with fellow members.</p>
                <a href="<?= url('/feed') ?>">Open the community &rarr;</a>
            </div>
            <div class="feature">
                <div class="feature-icon"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M10 2h4a2 2 0 0 1 2 2v2h4a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4V4a2 2 0 0 1 2-2Zm4 4V4h-4v2Z"/></svg></div>
                <h3>Job board</h3>
                <p>Jobs, PhD and postdoc positions and scholarships shared by alumni.</p>
                <a href="<?= url('/jobs') ?>">See opportunities &rarr;</a>
            </div>
            <div class="feature">
                <div class="feature-icon"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M12 21.4 10.6 20C5.4 15.4 2 12.3 2 8.5A5.4 5.4 0 0 1 7.5 3 6 6 0 0 1 12 5.1 6 6 0 0 1 16.5 3 5.4 5.4 0 0 1 22 8.5c0 3.8-3.4 6.9-8.6 11.5Z"/></svg></div>
                <h3>Give back</h3>
                <p>Support scholarships, department activities and alumni events.</p>
                <a href="<?= url('/donate') ?>">Make a donation &rarr;</a>
            </div>
        </div>
    </div>
</section>

<?php if ($committee): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Leadership</p><h2>Executive committee</h2></div>
            <a href="<?= url('/committee') ?>">Full committee &rarr;</a>
        </div>
        <div class="people-grid">
            <?php foreach ($committee as $c): ?>
                <div class="card person-card">
                    <?php View::partial('avatar', ['photo' => $c['photo'], 'name' => $c['name'], 'size' => 'xl']); ?>
                    <h3><?= e($c['name']) ?></h3>
                    <p class="position"><?= e($c['position']) ?></p>
                    <p class="muted small"><?= $c['session'] ? 'Session ' . e($c['session']) . ' · ' : '' ?>Term <?= e($c['term']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section<?= $committee ? '' : ' section-alt' ?>">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Updates</p><h2>Latest news</h2></div>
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

<?php if (!is_member()): ?>
<section class="section section-tight">
    <div class="container">
        <div class="cta-band">
            <div>
                <h2>Studied physics at SUST? You belong here.</h2>
                <p>Creating an account is free. Become a General member for <?= e(money(Settings::get('annual_fee', '1000'))) ?> a year, or a Life member for <?= e(money(Settings::get('life_membership_fee', '10000'))) ?> once, to open the directory, job board, community and member prices for events.</p>
            </div>
            <a class="btn btn-accent btn-lg" href="<?= url(auth() ? '/membership' : '/register') ?>"><?= auth() ? 'See membership options' : 'Join the association' ?></a>
        </div>
    </div>
</section>
<?php endif; ?>
