<?php
use App\Controllers\AuthController;
use App\Core\View;
?>
<section class="page-head">
    <div class="container">
        <h1>Alumni directory</h1>
        <p class="lead"><?= number_format($p['total']) ?> alumni<?= array_filter($f) ? ' match your search' : ' listed' ?>. Only members can see this page.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if ($map['points']): ?>
        <div class="card member-map-card">
            <div class="member-map-head">
                <div>
                    <h2><?= icon('globe', 22) ?>Where our alumni are</h2>
                    <p class="muted small"><?= number_format($map['people']) ?> alumni in <?= $map['countries'] ?> countr<?= $map['countries'] === 1 ? 'y' : 'ies' ?>. Cities are shown inside Bangladesh, countries elsewhere. Click a circle to see who is there.</p>
                </div>
                <a class="small" href="<?= url('/account/profile') ?>">Hide me from the map</a>
            </div>
            <div id="member-map" class="member-map" role="region" aria-label="Map of where alumni live"></div>
            <script type="application/json" id="member-map-data"><?= json_encode($map['points'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
        </div>
        <link rel="stylesheet" href="<?= asset('vendor/leaflet/leaflet.css') ?>">
        <script src="<?= asset('vendor/leaflet/leaflet.js') ?>" defer></script>
        <script src="<?= asset('js/member-map.js') ?>" defer></script>
        <?php endif; ?>
        <form method="get" action="<?= url('/directory') ?>" class="card filter-bar form" data-live role="search">
            <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Name, organization, job title or city" aria-label="Search">
            <select name="session" aria-label="Session">
                <option value="">All sessions</option>
                <?php foreach ($options['sessions'] as $o): ?>
                    <option value="<?= e($o['session']) ?>"<?= $f['session'] === $o['session'] ? ' selected' : '' ?>><?= e($o['session']) ?> (<?= $o['n'] ?>)</option>
                <?php endforeach; ?>
            </select>
            <select name="country" aria-label="Country">
                <option value="">All countries</option>
                <?php foreach ($options['countries'] as $o): ?>
                    <option value="<?= e($o['country']) ?>"<?= $f['country'] === $o['country'] ? ' selected' : '' ?>><?= e($o['country']) ?> (<?= $o['n'] ?>)</option>
                <?php endforeach; ?>
            </select>
            <select name="profession" aria-label="Field">
                <option value="">All fields</option>
                <?php foreach (AuthController::PROFESSIONS as $o): ?>
                    <option<?= $f['profession'] === $o ? ' selected' : '' ?>><?= e($o) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="degree" aria-label="Degree">
                <option value="">All degrees</option>
                <?php foreach (AuthController::DEGREES as $o): ?>
                    <option<?= $f['degree'] === $o ? ' selected' : '' ?>><?= e($o) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-accent" type="submit">Search</button>
            <?php if (array_filter($f)): ?><a href="<?= url('/directory') ?>" class="small">Clear</a><?php endif; ?>
        </form>

        <div data-live-results aria-live="polite">
        <?php if ($people): ?>
            <div class="people-grid">
                <?php foreach ($people as $m): ?>
                    <a class="card person-card" href="<?= url('/directory/' . $m['id']) ?>" data-member="<?= (int) $m['id'] ?>">
                        <?php View::partial('avatar', ['photo' => $m['photo'], 'name' => $m['full_name'], 'size' => 'lg']); ?>
                        <h3><?= e($m['full_name']) ?></h3>
                        <p class="muted small">Session <?= e($m['session']) ?> · <?= e($m['degree']) ?></p>
                        <?php if ($m['designation'] || $m['organization']): ?>
                            <p class="small"><?= e(trim(($m['designation'] ?? '') . ', ' . ($m['organization'] ?? ''), ', ')) ?></p>
                        <?php endif; ?>
                        <p class="muted small"><?= e(trim(($m['city'] ?? '') . ', ' . ($m['country'] ?? ''), ', ')) ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php View::partial('pager', ['p' => $p]); ?>
        <?php else: ?>
            <p class="empty">No alumni match your search.</p>
        <?php endif; ?>
        </div>
    </div>
</section>
