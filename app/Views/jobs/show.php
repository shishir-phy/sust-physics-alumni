<section class="page-head">
    <div class="container narrow">
        <p class="muted small"><a href="<?= url('/jobs') ?>">Job board</a></p>
        <h1><?= e($job['title']) ?></h1>
        <p class="lead"><?= e($job['organization']) ?><?= $job['location'] ? ' · ' . e($job['location']) : '' ?></p>
        <p>
            <span class="badge"><?= e($job['job_type']) ?></span>
            <?php if ($job['status'] !== 'approved'): ?><span class="badge badge-warning"><?= e(ucfirst($job['status'])) ?></span><?php endif; ?>
        </p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <div class="card">
            <dl class="details">
                <?php if ($job['deadline']): ?><dt>Apply by</dt><dd><?= e(format_date($job['deadline'], 'l, j F Y')) ?></dd><?php endif; ?>
                <?php if ($job['apply_url']): ?><dt>Apply</dt><dd><a href="<?= e($job['apply_url']) ?>" rel="noopener nofollow" target="_blank">Application page</a></dd><?php endif; ?>
                <?php if ($job['apply_email']): ?><dt>Email</dt><dd><a href="mailto:<?= e($job['apply_email']) ?>"><?= e($job['apply_email']) ?></a></dd><?php endif; ?>
                <?php if ($job['poster']): ?><dt>Shared by</dt><dd><?= member_link($job['posted_by'], $job['poster']) ?><?= $job['poster_session'] ? ' (' . e($job['poster_session']) . ')' : '' ?></dd><?php endif; ?>
            </dl>
        </div>
        <div class="prose"><?= format_text($job['description']) ?></div>
        <?php App\Core\View::partial('attachments', ['items' => $attachments ?? []]); ?>
        <?php if ((int) $job['posted_by'] === App\Core\Auth::id() || can_manage()): ?>
            <hr>
            <div class="btn-row">
                <a class="btn btn-sm" href="<?= url('/jobs/' . $job['id'] . '/edit') ?>">Edit</a>
                <?php if ($job['status'] !== 'closed'): ?>
                <form method="post" action="<?= url('/jobs/' . $job['id'] . '/close') ?>" class="inline-form">
                    <?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Close this job post?">Close post</button>
                </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
