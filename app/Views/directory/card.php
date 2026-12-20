<?php
/**
 * Profile popup card (fragment, loaded by app.js). See DirectoryController::card for who sees what.
 * @var ?array $person @var string $level @var array $committee @var ?string $adviser @var ?array $viewer @var bool $isSelf
 */
use App\Core\Membership;
use App\Core\View;
$p = $person;
?>
<?php if (!$p): ?>
    <div class="profile-card profile-card-empty">
        <p><strong>This profile is for members.</strong></p>
        <?php if (!$viewer): ?>
            <p class="muted small">Log in with a current membership to see alumni profiles.</p>
            <p><a class="btn btn-sm" href="<?= url('/login') ?>">Log in</a> <a class="btn btn-sm" href="<?= url('/membership') ?>">About membership</a></p>
        <?php elseif (!Membership::hasMemberAccess($viewer)): ?>
            <p class="muted small">Alumni profiles open for members with a current subscription.</p>
            <p><a class="btn btn-sm" href="<?= url('/pay/membership') ?>">Become a member</a></p>
        <?php else: ?>
            <p class="muted small">This profile isn’t available.</p>
        <?php endif; ?>
    </div>
<?php return; endif; ?>
<?php
$work = trim(($p['designation'] ?? '') . ', ' . ($p['organization'] ?? ''), ', ');
$place = trim(($p['city'] ?? '') . ', ' . ($p['country'] ?? ''), ', ');
$full = $level === 'full' || $level === 'admin';
?>
<div class="profile-card">
    <div class="profile-card-head">
        <?php View::partial('avatar', ['photo' => $p['photo'], 'name' => $p['full_name'], 'size' => 'lg']); ?>
        <div>
            <h2 id="profile-pop-title"><?= e($p['full_name']) ?></h2>
            <p class="muted small">Session <?= e($p['session']) ?><?= $p['degree'] ? ' · ' . e($p['degree']) : '' ?><?= $full && $p['graduation_year'] ? ' (' . e($p['graduation_year']) . ')' : '' ?></p>
            <?php
            $badges = [];
            if ($p['membership_type'] === 'life' && $p['status'] === 'active') { $badges[] = '<span class="badge badge-life">Life member</span>'; }
            if (Membership::isEC($p)) { $badges[] = '<span class="badge badge-ec">EC member</span>'; }
            if ($adviser !== null) { $badges[] = '<span class="badge">Adviser</span>'; }
            if ($full && $p['member_id'] && Membership::isSubscribed($p)) { $badges[] = '<span class="badge mono">' . e($p['member_id']) . '</span>'; }
            if ($level === 'admin') {
                $state = Membership::state($p);
                if ($state !== Membership::LIFE) {
                    $badges[] = '<span class="badge">' . e(match ($state) { Membership::ACTIVE => 'General member', Membership::GRACE => 'Renewal due', Membership::EXPIRED => 'Expired', default => 'Non-member' }) . '</span>';
                }
                if ($p['status'] !== 'active') { $badges[] = '<span class="badge badge-' . e($p['status']) . '">' . e(ucfirst($p['status'])) . '</span>'; }
            }
            ?>
            <?php if ($badges): ?><p class="profile-card-badges"><?= implode(' ', $badges) ?></p><?php endif; ?>
        </div>
    </div>

    <?php if ($level === 'hidden'): ?>
        <p class="muted small"><?= $isSelf ? 'You’ve hidden your profile from the directory. You can change that in your profile settings.' : 'This member keeps their profile private.' ?></p>
    <?php else: ?>
        <dl class="details profile-card-details">
            <?php if ($work): ?><dt>Work</dt><dd><?= e($work) ?></dd><?php endif; ?>
            <?php if ($full && $p['profession']): ?><dt>Field</dt><dd><?= e($p['profession']) ?></dd><?php endif; ?>
            <?php if ($full && $place): ?><dt>Location</dt><dd><?= e($place) ?></dd><?php endif; ?>
            <?php if ($full && ($p['show_email'] || $level === 'admin')): ?><dt>Email</dt><dd><a href="mailto:<?= e($p['email']) ?>"><?= e($p['email']) ?></a></dd><?php endif; ?>
            <?php if ($full && $p['phone'] && ($p['show_phone'] || $level === 'admin')): ?><dt>Phone</dt><dd><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $p['phone'])) ?>"><?= e($p['phone']) ?></a></dd><?php endif; ?>
            <?php if ($full && $p['linkedin_url']): ?><dt>LinkedIn</dt><dd><a href="<?= e($p['linkedin_url']) ?>" rel="noopener nofollow" target="_blank">Profile</a></dd><?php endif; ?>
            <?php if ($adviser): ?><dt>Adviser</dt><dd><?= e($adviser) ?></dd><?php endif; ?>
            <?php foreach (array_slice($committee, 0, 4) as $c): ?><dt>Committee</dt><dd><?= e($c['position']) ?>, <a href="<?= url('/committee/' . $c['slug']) ?>"><?= e($c['term']) ?></a></dd><?php endforeach; ?>
        </dl>
        <?php if ($full && $p['bio']): ?><div class="prose profile-card-bio"><?= format_text(mb_strimwidth((string) $p['bio'], 0, 600, '…')) ?></div><?php endif; ?>
        <?php if ($level === 'public'): ?>
            <p class="muted small"><?= $viewer ? 'Members with a current subscription see the full profile.' : 'Log in as a member to see the full profile.' ?></p>
        <?php endif; ?>
    <?php endif; ?>

    <div class="profile-card-actions">
        <?php if ($level === 'admin'): ?>
            <a class="btn btn-sm" href="<?= url('/admin/members/' . (int) $p['id']) ?>">Open in admin</a>
            <?php if ($p['status'] === 'active' && $p['show_in_directory']): ?><a class="btn btn-sm" href="<?= url('/directory/' . (int) $p['id']) ?>">Directory page</a><?php endif; ?>
        <?php elseif ($level === 'full'): ?>
            <a class="btn btn-sm" href="<?= url('/directory/' . (int) $p['id']) ?>">Full profile</a>
        <?php elseif ($level === 'public' && !$viewer): ?>
            <a class="btn btn-sm" href="<?= url('/login') ?>">Log in</a>
        <?php endif; ?>
        <?php if ($isSelf): ?><a class="btn btn-sm" href="<?= url('/account/profile') ?>">Edit my profile</a><?php endif; ?>
    </div>
</div>
