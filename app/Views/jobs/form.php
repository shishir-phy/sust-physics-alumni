<?php
use App\Controllers\JobController;
$old = App\Core\Session::get('_old', []);
$raw = fn (string $k) => (string) ($old ? ($old[$k] ?? '') : ($job[$k] ?? ''));
$v = fn (string $k) => e($raw($k));
$action = $job['id'] ? url('/jobs/' . $job['id']) : url('/jobs');
?>
<section class="page-head"><div class="container narrow"><h1><?= e($title) ?></h1>
    <?php if (!can_manage()): ?><p class="lead">An EC member reviews posts before they appear on the board.</p><?php endif; ?>
</div></section>
<section class="section">
    <div class="container narrow">
        <form method="post" action="<?= $action ?>" class="card form" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="grid-2">
                <label>Job title *
                    <input type="text" name="title" value="<?= $v('title') ?>" required maxlength="200">
                    <?= field_error('title') ?>
                </label>
                <label>Organization *
                    <input type="text" name="organization" value="<?= $v('organization') ?>" required maxlength="150">
                    <?= field_error('organization') ?>
                </label>
                <label>Location
                    <input type="text" name="location" value="<?= $v('location') ?>" maxlength="150" placeholder="Dhaka, Remote, Munich…">
                </label>
                <label>Type *
                    <select name="job_type">
                        <?php foreach (JobController::TYPES as $t): ?><option<?= $raw('job_type') === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
                    </select>
                </label>
            </div>
            <label>Description *
                <textarea name="description" rows="10" required><?= $v('description') ?></textarea>
                <small class="muted">Requirements, salary if known, and how to apply. Blank line between paragraphs.</small>
                <?= field_error('description') ?>
            </label>
            <div class="grid-3">
                <label>Application link
                    <input type="url" name="apply_url" value="<?= $v('apply_url') ?>" placeholder="https://…">
                    <?= field_error('apply_url') ?>
                </label>
                <label>…or application email
                    <input type="email" name="apply_email" value="<?= $v('apply_email') ?>">
                    <?= field_error('apply_email') ?>
                </label>
                <label>Deadline
                    <input type="date" name="deadline" value="<?= $v('deadline') ?>">
                    <?= field_error('deadline') ?>
                </label>
            </div>
            <?php App\Core\View::partial('attachments-edit', ['items' => $attachments ?? []]); ?>
            <div class="form-actions"><button class="btn btn-accent" type="submit"><?= $job['id'] ? 'Save changes' : 'Submit' ?></button><a href="<?= url('/jobs/mine') ?>">Cancel</a></div>
        </form>
    </div>
</section>
