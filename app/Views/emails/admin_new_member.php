<p>A new member confirmed their email and is waiting for approval:</p>
<p><strong><?= e($user['full_name']) ?></strong><br>
Session <?= e($user['session']) ?>, <?= e($user['degree']) ?><br>
<?= e($user['email']) ?><?= $user['phone'] ? ' · ' . e($user['phone']) : '' ?><br>
<?= e(trim(($user['designation'] ?? '') . ', ' . ($user['organization'] ?? ''), ', ')) ?></p>
<p><a href="<?= e(url('/admin/members/' . $user['id'])) ?>">Review the application</a></p>
