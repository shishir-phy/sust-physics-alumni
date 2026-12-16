<?php
$old = App\Core\Session::get('_old', []);
$raw = fn (string $k) => (string) ($old ? ($old[$k] ?? '') : ($row[$k] ?? ''));
$v = fn (string $k) => e($raw($k));
$action = $row['id'] ? url('/admin/committee/people/' . $row['id']) : url('/admin/committee/' . $c['id'] . '/people');
?>
<p><a href="<?= url('/admin/committee/' . $c['id']) ?>">&larr; Committee <?= e($c['term']) ?></a></p>
<h1><?= e($row['id'] ? 'Edit ' . $row['name'] : ($replaces ? 'Replace ' . $replaces['name'] : 'Add to committee ' . $c['term'])) ?></h1>
<?php if ($replaces): ?>
    <p class="muted"><?= e($replaces['name']) ?> stays in the record as <?= e($replaces['position']) ?> until the day before the new person starts.</p>
<?php endif; ?>
<form method="post" action="<?= $action ?>" class="card form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?php if ($replaces): ?><input type="hidden" name="replaces" value="<?= (int) $replaces['id'] ?>"><?php endif; ?>
    <label>Post *
        <input type="text" name="position" value="<?= $v('position') ?>" required maxlength="100" list="post-list" data-post-input placeholder="Choose or type a post">
        <datalist id="post-list"><?php foreach ($positions as $p): ?><option value="<?= e($p['title']) ?>"><?php endforeach; ?></datalist>
        <small class="muted">Pick from the list of posts, or type another post for this committee only.</small>
        <?= field_error('position') ?>
    </label>

    <fieldset class="fieldset">
        <legend><?= $allowName ? 'Person' : 'Member *' ?></legend>
        <label><?= $allowName ? 'Member account' : 'Subscribed member' ?>
            <input type="search" class="member-filter" placeholder="Type to filter by name, session or email" data-member-filter>
            <select name="user_id" size="7" data-member-select>
                <?php if ($allowName): ?><option value="">(no account: type the name below)</option><?php endif; ?>
                <?php foreach ($members as $m): ?>
                    <option value="<?= (int) $m['id'] ?>"<?= (int) $raw('user_id') === (int) $m['id'] ? ' selected' : '' ?>><?= e($m['full_name']) ?> · <?= e($m['session']) ?><?= $m['member_id'] ? ' · ' . e($m['member_id']) : '' ?> · <?= e($m['email']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!$allowName): ?><small class="muted">Only members with an active subscription are listed.</small><?php endif; ?>
            <?= field_error('user_id') ?>
        </label>
        <p class="muted small">Session, email and phone come from the member’s profile. Email and phone are shown only if the member allows it in their privacy settings.</p>
        <?php if ($allowName): ?>
            <div class="no-account-fields">
                <p class="small"><strong>Someone without an account</strong> (leave the list above on “no account”):</p>
                <div class="grid-2">
                    <label>Name
                        <input type="text" name="name" value="<?= $row['user_id'] ? '' : $v('name') ?>" maxlength="150">
                        <?= field_error('name') ?>
                    </label>
                    <label>Session
                        <input type="text" name="session" value="<?= $row['user_id'] ? '' : $v('session') ?>" maxlength="20" placeholder="2005-06">
                    </label>
                    <label>Public email <small class="muted">(optional)</small>
                        <input type="email" name="email" value="<?= $row['user_id'] ? '' : $v('email') ?>" maxlength="190">
                        <?= field_error('email') ?>
                    </label>
                    <label>Phone <small class="muted">(optional, shown publicly)</small>
                        <input type="text" name="phone" value="<?= $row['user_id'] ? '' : $v('phone') ?>" maxlength="30">
                    </label>
                </div>
            </div>
        <?php endif; ?>
    </fieldset>

    <label>Order <small class="muted">(blank = order of the post list)</small>
        <input type="number" name="sort_order" value="<?= $v('sort_order') ?>" class="input-narrow">
    </label>
    <label>Committee photo <small class="muted">(optional; otherwise their profile photo is used)</small>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        <?= field_error('photo') ?>
    </label>
    <?php if (!empty($row['photo'])): ?>
        <label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove the committee photo</label>
    <?php endif; ?>

    <fieldset class="fieldset">
        <legend>Service dates <small class="muted">(only needed for changes during the term)</small></legend>
        <div class="grid-2">
            <label>Started
                <input type="date" name="served_from" value="<?= $v('served_from') ?>">
                <?= field_error('served_from') ?>
            </label>
            <?php if (!$replaces): ?>
            <label>Left <small class="muted">(keeps them in the record)</small>
                <input type="date" name="served_until" value="<?= $v('served_until') ?>">
                <?= field_error('served_until') ?>
            </label>
            <?php endif; ?>
        </div>
        <?php if ($replaces): ?>
            <label>Note for <?= e($replaces['name']) ?> <small class="muted">(optional)</small>
                <input type="text" name="replaced_note" maxlength="150" placeholder="Resigned">
            </label>
        <?php elseif ($row['id']): ?>
            <label>Note when they left <small class="muted">(optional, e.g. Resigned)</small>
                <input type="text" name="left_note" value="<?= $v('left_note') ?>" maxlength="150">
            </label>
        <?php endif; ?>
    </fieldset>
    <div class="row-actions">
        <button class="btn btn-accent" type="submit">Save</button>
    </div>
</form>
<?php if ($row['id']): ?>
<form method="post" action="<?= url('/admin/committee/people/' . $row['id'] . '/delete') ?>" class="danger-zone">
    <?= csrf_field() ?>
    <button class="btn btn-sm btn-danger" data-confirm="Remove <?= e($row['name']) ?> from this committee completely? To keep the record of someone who left, set the date they left instead.">Remove from committee</button>
</form>
<?php endif; ?>
