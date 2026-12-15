<p>Hi <?= e($name) ?>,</p>
<?php if ($status === 'approved'): ?>
<p>Your job post <strong><?= e($job['title']) ?></strong> is now live on the alumni job board. Thank you for sharing it!</p>
<p><a href="<?= e(url('/jobs/' . $job['id'])) ?>">View the post</a></p>
<?php else: ?>
<p>Your job post <strong><?= e($job['title']) ?></strong> was not approved for the job board.</p>
<?php endif; ?>
<?php if (!empty($note)): ?><p><strong>Note from the committee:</strong> <?= e($note) ?></p><?php endif; ?>
