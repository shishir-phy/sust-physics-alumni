<p><?= e($poster) ?> posted a job that is waiting for review:</p>
<p><strong><?= e($job['title']) ?></strong><br><?= e($job['organization']) ?><?= $job['location'] ? ' · ' . e($job['location']) : '' ?></p>
<p><a href="<?= e(url('/admin/jobs?status=pending')) ?>">Review job posts</a></p>
