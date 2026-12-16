<?php
use App\Core\Membership;
$verified = $user['email_verified_at'] !== null;
$active = $user['status'] === 'active';
$mstate = Membership::state($user);
$hasAccess = Membership::hasMemberAccess($user);
$photo = $user['photo'] ? url('uploads/' . $user['photo']) : null;
?>
<section class="page-head">
    <div class="container account-head">
        <div class="avatar avatar-lg">
            <?php if ($photo): ?><img src="<?= e($photo) ?>" alt=""><?php else: ?><span><?= e(mb_substr($user['full_name'], 0, 1)) ?></span><?php endif; ?>
        </div>
        <div>
            <h1><?= e($user['full_name']) ?></h1>
            <p class="lead">Session <?= e($user['session']) ?> · <?= e($user['degree']) ?><?= $user['designation'] ? ' · ' . e($user['designation']) : '' ?><?= $user['organization'] ? ', ' . e($user['organization']) : '' ?></p>
            <p>
                <?php if (!$active): ?><span class="badge badge-warning">Awaiting approval</span>
                <?php else: ?><span class="badge <?= $mstate === Membership::LIFE ? 'badge-life' : ($hasAccess ? 'badge-success' : '') ?>"><?= e(Membership::label($user)) ?></span><?php endif; ?>
                <?php if ($user['role'] === 'admin'): ?><span class="badge">Admin</span><?php endif; ?>
            </p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!$active): ?>
            <div class="card steps-card">
                <h2>Finish joining</h2>
                <ol class="steps">
                    <li class="done">Create your account</li>
                    <li class="<?= $verified ? 'done' : 'current' ?>">
                        Confirm your email
                        <?php if (!$verified): ?>
                            <p class="muted">We sent a link to <strong><?= e($user['email']) ?></strong>. Check your spam folder if you can’t find it.</p>
                            <form method="post" action="<?= url('/verify/resend') ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm" type="submit">Send the link again</button>
                            </form>
                        <?php endif; ?>
                    </li>
                    <li class="<?= $verified ? 'current' : '' ?>">
                        Account approval
                        <?php if ($verified): ?>
                            <p class="muted">Your application is with the committee. You’ll get an email once it’s approved. Meanwhile, completing your profile helps them recognise you.</p>
                        <?php endif; ?>
                    </li>
                </ol>
            </div>
        <?php else: ?>
            <div class="card membership-card">
                <div>
                    <h3>Membership: <?= e(Membership::label($user)) ?></h3>
                    <?php if (!empty($user['member_id'])): ?><p class="member-id">Member ID <strong class="mono"><?= e($user['member_id']) ?></strong></p><?php endif; ?>
                    <p class="muted">
                    <?php switch ($mstate):
                        case Membership::LIFE: ?>Thank you for being a life member.<?php break;
                        case Membership::ACTIVE: ?>Paid until <?= e(format_date($user['membership_paid_until'])) ?>.<?php break;
                        case Membership::GRACE: ?>Your paid year has ended. Renew by <?= e(Membership::graceEnd(new DateTimeImmutable($user['membership_paid_until']))->format('j M Y')) ?> to keep access.<?php break;
                        case Membership::EXPIRED: ?>Your membership expired on <?= e(format_date($user['membership_paid_until'])) ?>. Renew to use the directory and job board, and to get member prices for events.<?php break;
                        default: ?>You have a free account but no membership yet. Subscribe to use the alumni directory and job board, and to register for events at the member fee.<?php
                    endswitch; ?>
                    </p>
                </div>
                <?php if ($mstate === Membership::NON_MEMBER): ?>
                    <a class="btn btn-accent" href="<?= url('/pay/membership') ?>">Become a member</a>
                <?php elseif ($mstate === Membership::EXPIRED || $mstate === Membership::GRACE): ?>
                    <a class="btn btn-accent" href="<?= url('/pay/membership') ?>">Renew</a>
                <?php elseif ($mstate === Membership::ACTIVE): ?>
                    <a class="btn" href="<?= url('/pay/membership') ?>">Pay ahead or go Life</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="card-grid">
            <a class="card" href="<?= url('/account/profile') ?>">
                <h3 class="card-title-icon"><?= icon('edit', 20) ?>Edit profile</h3>
                <p class="muted">Update your photo, job, contact details and what other members can see.</p>
            </a>
            <a class="card" href="<?= url('/account/payments') ?>">
                <h3 class="card-title-icon"><?= icon('card', 20) ?>My payments</h3>
                <p class="muted">Membership fees, event fees and donations, with their status.</p>
            </a>
            <a class="card" href="<?= url('/account/password') ?>">
                <h3 class="card-title-icon"><?= icon('lock', 20) ?>Change password</h3>
                <p class="muted">Keep your account secure.</p>
            </a>
            <?php if ($hasAccess): ?>
                <a class="card" href="<?= url('/directory') ?>">
                    <h3 class="card-title-icon"><?= icon('directory', 20) ?>Alumni directory</h3>
                    <p class="muted">Find and contact fellow alumni.</p>
                </a>
                <a class="card" href="<?= url('/events') ?>">
                    <h3 class="card-title-icon"><?= icon('calendar', 20) ?>Events</h3>
                    <p class="muted">RSVP for reunions and seminars.</p>
                </a>
                <a class="card" href="<?= url('/jobs') ?>">
                    <h3 class="card-title-icon"><?= icon('briefcase', 20) ?>Job board</h3>
                    <p class="muted">Browse or share opportunities.</p>
                </a>
            <?php endif; ?>
            <?php if (Membership::canManageContent($user)): ?>
                <a class="card" href="<?= url('/admin') ?>">
                    <h3 class="card-title-icon"><?= icon('shield', 20) ?><?= $user['role'] === 'admin' ? 'Admin panel' : 'EC dashboard' ?></h3>
                    <p class="muted">Post news and events, review job posts.</p>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>
