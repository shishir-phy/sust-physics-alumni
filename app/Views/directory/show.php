<?php
use App\Core\Membership;
use App\Core\View;
$p = $person;
?>
<section class="page-head">
    <div class="container account-head">
        <?php View::partial('avatar', ['photo' => $p['photo'], 'name' => $p['full_name'], 'size' => 'lg']); ?>
        <div>
            <h1><?= e($p['full_name']) ?></h1>
            <p class="lead">Session <?= e($p['session']) ?> · <?= e($p['degree']) ?><?= $p['graduation_year'] ? ' (' . e($p['graduation_year']) . ')' : '' ?></p>
            <p>
                <?php if ($p['membership_type'] === 'life'): ?><span class="badge badge-life">Life member</span><?php endif; ?>
                <?php if (Membership::isEC($p)): ?><span class="badge badge-ec">EC member</span><?php endif; ?>
                <?php if ($p['member_id'] && Membership::isSubscribed($p)): ?><span class="badge mono"><?= e($p['member_id']) ?></span><?php endif; ?>
            </p>
        </div>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <div class="card">
            <dl class="details">
                <?php if ($p['designation'] || $p['organization']): ?><dt>Work</dt><dd><?= e(trim(($p['designation'] ?? '') . ', ' . ($p['organization'] ?? ''), ', ')) ?></dd><?php endif; ?>
                <?php if ($p['profession']): ?><dt>Field</dt><dd><?= e($p['profession']) ?></dd><?php endif; ?>
                <dt>Location</dt><dd><?= e(trim(($p['city'] ?? '') . ', ' . ($p['country'] ?? ''), ', ')) ?: '—' ?></dd>
                <?php if ($p['show_email']): ?><dt>Email</dt><dd><a href="mailto:<?= e($p['email']) ?>"><?= e($p['email']) ?></a></dd><?php endif; ?>
                <?php if ($p['show_phone'] && $p['phone']): ?><dt>Phone</dt><dd><a href="tel:<?= e($p['phone']) ?>"><?= e($p['phone']) ?></a></dd><?php endif; ?>
                <?php if ($p['linkedin_url']): ?><dt>LinkedIn</dt><dd><a href="<?= e($p['linkedin_url']) ?>" rel="noopener nofollow" target="_blank">Profile</a></dd><?php endif; ?>
                <?php foreach ($committee as $c): ?><dt>Committee</dt><dd><?= e($c['position']) ?>, <a href="<?= url('/committee/' . $c['slug']) ?>"><?= e($c['term']) ?></a></dd><?php endforeach; ?>
            </dl>
            <?php if ($p['bio']): ?><hr><div class="prose"><?= format_text($p['bio']) ?></div><?php endif; ?>
            <?php if (!$p['show_email'] && !($p['show_phone'] && $p['phone'])): ?>
                <p class="muted small">This member hasn’t shared contact details in the directory.</p>
            <?php endif; ?>
        </div>
        <p><a href="<?= url('/directory') ?>">&larr; Back to the directory</a></p>
    </div>
</section>
