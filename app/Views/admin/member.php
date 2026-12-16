<?php
use App\Core\Membership;
$self = (int) $m['id'] === App\Core\Auth::id();
$mstate = Membership::state($m);
?>
<p><a href="<?= url('/admin/members') ?>">&larr; Members</a></p>
<div class="admin-head">
    <h1><?= e($m['full_name']) ?></h1>
    <div>
        <span class="badge badge-<?= e($m['status']) ?>"><?= e(ucfirst($m['status'])) ?></span>
        <span class="badge"><?= e(Membership::label($m)) ?></span>
        <?php if ($m['role'] === 'admin'): ?><span class="badge">Admin</span><?php endif; ?>
    </div>
</div>

<div class="admin-cols">
    <div class="card">
        <div class="photo-row">
            <div class="avatar avatar-lg">
                <?php if ($m['photo']): ?><img src="<?= e(url('uploads/' . $m['photo'])) ?>" alt=""><?php else: ?><span><?= e(mb_substr($m['full_name'], 0, 1)) ?></span><?php endif; ?>
            </div>
        </div>
        <dl class="details">
            <dt>Email</dt><dd><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a> <?= $m['email_verified_at'] ? '<span class="badge badge-success">confirmed</span>' : '<span class="badge badge-warning">not confirmed</span>' ?></dd>
            <dt>Phone</dt><dd><?= e($m['phone']) ?: '—' ?></dd>
            <dt>Session</dt><dd><?= e($m['session']) ?></dd>
            <dt>Degree</dt><dd><?= e($m['degree']) ?><?= $m['graduation_year'] ? ' (' . e($m['graduation_year']) . ')' : '' ?></dd>
            <dt>Registration no.</dt><dd><?= e($m['student_id']) ?: '—' ?></dd>
            <dt>Location</dt><dd><?= e(trim(($m['city'] ?? '') . ', ' . ($m['country'] ?? ''), ', ')) ?: '—' ?></dd>
            <dt>Work</dt><dd><?= e(trim(($m['designation'] ?? '') . ', ' . ($m['organization'] ?? ''), ', ')) ?: '—' ?></dd>
            <dt>Field</dt><dd><?= e($m['profession']) ?: '—' ?></dd>
            <dt>Registered</dt><dd><?= e(format_date($m['created_at'], 'j M Y, g:i a')) ?></dd>
            <dt>Last login</dt><dd><?= e(format_date($m['last_login_at'], 'j M Y, g:i a')) ?: '—' ?></dd>
            <?php if ($m['admin_note']): ?><dt>Admin note</dt><dd><?= e($m['admin_note']) ?></dd><?php endif; ?>
        </dl>
    </div>

    <div>
        <?php if (!$self): ?>
        <div class="card">
            <h3>Membership</h3>
            <form method="post" action="<?= url('/admin/members/' . $m['id'] . '/action') ?>" class="form">
                <?= csrf_field() ?>
                <label>Note <small class="muted">(optional; included in the email if you reject)</small>
                    <input type="text" name="note" maxlength="255">
                </label>
                <div class="btn-row">
                    <?php if ($m['status'] === 'pending' || $m['status'] === 'rejected'): ?>
                        <button class="btn btn-success" name="action" value="approve">Approve</button>
                    <?php endif; ?>
                    <?php if ($m['status'] === 'pending'): ?>
                        <button class="btn btn-danger" name="action" value="reject" data-confirm="Reject this registration?">Reject</button>
                    <?php endif; ?>
                    <?php if ($m['status'] === 'active'): ?>
                        <button class="btn btn-danger" name="action" value="suspend" data-confirm="Suspend this member? They will be logged out and can't log in.">Suspend</button>
                    <?php endif; ?>
                    <?php if ($m['status'] === 'suspended'): ?>
                        <button class="btn btn-success" name="action" value="reactivate">Reactivate</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <h3>Subscription</h3>
            <p class="small">
                Now: <strong><?= e(Membership::label($m)) ?></strong>
                <?php if ($m['membership_type'] === 'general' && $m['membership_paid_until']): ?>
                    · paid until <?= e(format_date($m['membership_paid_until'])) ?>
                    · access until <?= e(Membership::graceEnd(new DateTimeImmutable($m['membership_paid_until']))->format('j M Y')) ?>
                <?php endif; ?>
                <?php if ($m['membership_since']): ?> · member since <?= e(format_date($m['membership_since'])) ?><?php endif; ?>
            </p>
            <p class="muted small">Approving a bank-transfer payment updates this automatically. Use this to record payments made another way, or to correct mistakes.</p>
            <form method="post" action="<?= url('/admin/members/' . $m['id'] . '/subscription') ?>" class="form">
                <?= csrf_field() ?>
                <div class="grid-2">
                    <label>Type
                        <select name="membership_type">
                            <option value="none"<?= $m['membership_type'] === 'none' ? ' selected' : '' ?>>Non-member (no subscription)</option>
                            <option value="general"<?= $m['membership_type'] === 'general' ? ' selected' : '' ?>>General</option>
                            <option value="life"<?= $m['membership_type'] === 'life' ? ' selected' : '' ?>>Life</option>
                        </select>
                    </label>
                    <label>General: paid until 31 Dec of
                        <input type="number" name="paid_year" min="2000" max="<?= (int) date('Y') + 10 ?>" value="<?= e($m['membership_paid_until'] ? substr($m['membership_paid_until'], 0, 4) : Membership::coverageStartYear()) ?>">
                    </label>
                </div>
                <button class="btn btn-sm" type="submit">Save subscription</button>
            </form>
        </div>

        <div class="card">
            <h3>Admin access</h3>
            <p class="muted small">Admins can do everything: approve members and payments, manage the committee and settings. EC members get news, events and job approvals automatically when they’re linked on the Committee page.</p>
            <form method="post" action="<?= url('/admin/members/' . $m['id'] . '/role') ?>" class="form inline-fields">
                <?= csrf_field() ?>
                <select name="role">
                    <?php foreach (['member' => 'Not an admin', 'admin' => 'Admin'] as $k => $label): ?>
                        <option value="<?= $k ?>"<?= $m['role'] === $k ? ' selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-sm" type="submit">Save</button>
            </form>
        </div>
        <?php else: ?>
            <div class="card"><p class="muted">This is your own account.</p></div>
        <?php endif; ?>
    </div>
</div>
