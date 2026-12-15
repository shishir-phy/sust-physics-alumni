<?php
$verified = $user['email_verified_at'] !== null;
$active = $user['status'] === 'active';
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
                <?php if ($active): ?><span class="badge badge-success">Active member</span>
                <?php else: ?><span class="badge badge-warning">Membership pending</span><?php endif; ?>
                <?php if ($user['role'] !== 'member'): ?><span class="badge"><?= e(ucfirst($user['role'])) ?></span><?php endif; ?>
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
                        Committee approval
                        <?php if ($verified): ?>
                            <p class="muted">Your application is with the committee. You’ll get an email once it’s approved. Meanwhile, completing your profile helps them recognise you.</p>
                        <?php endif; ?>
                    </li>
                </ol>
            </div>
        <?php endif; ?>

        <div class="card-grid">
            <a class="card" href="<?= url('/account/profile') ?>">
                <h3>Edit profile</h3>
                <p class="muted">Update your photo, job, contact details and what other members can see.</p>
            </a>
            <a class="card" href="<?= url('/account/password') ?>">
                <h3>Change password</h3>
                <p class="muted">Keep your account secure.</p>
            </a>
            <?php if ($active): ?>
                <a class="card" href="<?= url('/directory') ?>">
                    <h3>Alumni directory</h3>
                    <p class="muted">Find and contact fellow alumni.</p>
                </a>
                <a class="card" href="<?= url('/events') ?>">
                    <h3>Events</h3>
                    <p class="muted">RSVP for reunions and seminars.</p>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>
