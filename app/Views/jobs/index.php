<?php
use App\Controllers\JobController;
use App\Core\View;
?>
<section class="page-head">
    <div class="container">
        <div class="admin-head">
            <div>
                <h1>Job board</h1>
                <p class="lead">Jobs, PhD and postdoc positions and scholarships shared by alumni.</p>
            </div>
            <div class="btn-row">
                <a class="btn" href="<?= url('/jobs/mine') ?>">My posts</a>
                <a class="btn btn-accent" href="<?= url('/jobs/new') ?>">Post an opportunity</a>
            </div>
        </div>
    </div>
</section>
<section class="section">
    <div class="container">
        <form method="get" action="<?= url('/jobs') ?>" class="card filter-bar form" data-live role="search">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Title, organization or location" aria-label="Search">
            <select name="type" aria-label="Type">
                <option value="">All types</option>
                <?php foreach (JobController::TYPES as $t): ?><option<?= $type === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-accent" type="submit">Search</button>
        </form>
        <div data-live-results aria-live="polite">
        <?php if ($jobs): ?>
            <div class="event-list">
                <?php foreach ($jobs as $j): ?>
                    <a class="card job-row" href="<?= url('/jobs/' . $j['id']) ?>">
                        <div>
                            <h3><?= e($j['title']) ?></h3>
                            <p class="small"><?= e($j['organization']) ?><?= $j['location'] ? ' · ' . e($j['location']) : '' ?></p>
                            <p class="muted small">Posted <?= e(format_date($j['created_at'])) ?><?= $j['poster'] ? ' by ' . member_link($j['posted_by'], $j['poster']) : '' ?></p>
                        </div>
                        <div class="event-row-meta small">
                            <span class="badge"><?= e($j['job_type']) ?></span>
                            <?php if ($j['deadline']): ?><span class="muted">Apply by <?= e(format_date($j['deadline'])) ?></span><?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php View::partial('pager', ['p' => $p]); ?>
        <?php else: ?>
            <p class="empty">No open opportunities<?= $q || $type ? ' match your search' : ' right now' ?>. Know of one? <a href="<?= url('/jobs/new') ?>">Share it</a>.</p>
        <?php endif; ?>
        </div>
    </div>
</section>
