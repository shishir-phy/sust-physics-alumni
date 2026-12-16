<?php
/** @var array $user */
use App\Core\Membership;

$unread = App\Core\Feed::unreadCount((int) $user['id']);
$firstName = explode(' ', trim($user['full_name']))[0] ?: $user['full_name'];
$path = current_path();
$item = fn (string $href, string $prefix) => ' href="' . url($href) . '"' . (str_starts_with($path, $prefix) ? ' class="active" aria-current="page"' : '');
?>
<details class="user-menu" data-user-menu>
    <summary aria-label="Your menu<?= $unread ? ' (' . $unread . ' new notifications)' : '' ?>">
        <?php App\Core\View::partial('avatar', ['photo' => $user['photo'] ?? null, 'name' => $user['full_name'], 'size' => 'sm']); ?>
        <span class="user-menu-name"><?= e($firstName) ?></span>
        <?php if ($unread): ?><span class="user-menu-dot" aria-hidden="true"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
        <svg class="user-menu-caret" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M7 10l5 5 5-5z"/></svg>
    </summary>
    <div class="user-menu-panel">
        <div class="user-menu-head">
            <strong><?= e($user['full_name']) ?></strong>
            <span class="small muted"><?= e(Membership::label($user)) ?><?php if (!empty($user['member_id'])): ?> · <span class="nowrap"><?= e($user['member_id']) ?></span><?php endif; ?></span>
        </div>
        <?php if (can_manage()): ?>
            <a<?= $item('/admin', '/admin') ?>><span><?= icon('shield') ?><?= $user['role'] === 'admin' ? 'Admin panel' : 'EC panel' ?></span></a>
        <?php endif; ?>
        <a<?= $item('/notifications', '/notifications') ?>><span><?= icon('bell') ?>Notifications</span><?php if ($unread): ?> <span class="bell-count"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?></a>
        <a href="<?= url('/account') ?>"<?= $path === '/account' ? ' class="active" aria-current="page"' : '' ?>><span><?= icon('user') ?>My account</span></a>
        <a<?= $item('/account/profile', '/account/profile') ?>><span><?= icon('edit') ?>Edit profile</span></a>
        <a<?= $item('/account/payments', '/account/payments') ?>><span><?= icon('card') ?>My payments</span></a>
        <div class="user-menu-mode" role="group" aria-label="Appearance">
            <span class="small muted">Appearance</span>
            <span class="seg">
                <button type="button" data-mode-set="auto"><?= icon('monitor', 14) ?>Device</button>
                <button type="button" data-mode-set="light"><?= icon('sun', 14) ?>Light</button>
                <button type="button" data-mode-set="dark"><?= icon('moon', 14) ?>Dark</button>
            </span>
        </div>
        <form method="post" action="<?= url('/logout') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="user-menu-logout"><span><?= icon('logout') ?>Log out</span></button>
        </form>
    </div>
</details>
