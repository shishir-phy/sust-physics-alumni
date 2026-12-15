<?php
$old = App\Core\Session::get('_old', []);
$raw = fn (string $k) => (string) ($old ? ($old[$k] ?? '') : ($row[$k] ?? ''));
$v = fn (string $k) => e($raw($k));
$checked = ($old ? !empty($old['is_current']) : (bool) $row['is_current']) ? ' checked' : '';
$action = $row['id'] ? url('/admin/committee/' . $row['id']) : url('/admin/committee');
?>
<p><a href="<?= url('/admin/committee') ?>">&larr; Committee</a></p>
<h1><?= e($title) ?></h1>
<form method="post" action="<?= $action ?>" class="card form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="grid-2">
        <label>Name *
            <input type="text" name="name" value="<?= $v('name') ?>" required maxlength="150">
            <?= field_error('name') ?>
        </label>
        <label>Position *
            <input type="text" name="position" value="<?= $v('position') ?>" required maxlength="100" list="positions" placeholder="President">
            <?= field_error('position') ?>
        </label>
        <label>Term *
            <input type="text" name="term" value="<?= $v('term') ?>" required maxlength="20" placeholder="2025-2027">
            <?= field_error('term') ?>
        </label>
        <label>Session
            <input type="text" name="session" value="<?= $v('session') ?>" maxlength="20" placeholder="2005-06">
        </label>
        <label>Public email
            <input type="email" name="email" value="<?= $v('email') ?>" maxlength="190">
            <?= field_error('email') ?>
        </label>
        <label>Phone <small class="muted">(not shown publicly)</small>
            <input type="tel" name="phone" value="<?= $v('phone') ?>" maxlength="30">
        </label>
        <label>Linked member account <small class="muted">(their login email: gives EC access)</small>
            <input type="email" name="user_email" value="<?= $v('user_email') ?>">
            <?= field_error('user_email') ?>
        </label>
        <label>Order on the page <small class="muted">(lower first)</small>
            <input type="number" name="sort_order" value="<?= $v('sort_order') ?>">
        </label>
        <label>Photo <small class="muted">(else their profile photo is used)</small>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            <?= field_error('photo') ?>
        </label>
    </div>
    <label class="check"><input type="checkbox" name="is_current" value="1"<?= $checked ?>> Part of the current committee</label>
    <datalist id="positions">
        <?php foreach (['President', 'Senior Vice President', 'Vice President', 'General Secretary', 'Joint Secretary', 'Organizing Secretary', 'Treasurer', 'Office Secretary', 'Publication Secretary', 'Cultural Secretary', 'Executive Member'] as $pos): ?>
            <option value="<?= $pos ?>">
        <?php endforeach; ?>
    </datalist>
    <div class="form-actions"><button class="btn btn-accent" type="submit">Save</button><a href="<?= url('/admin/committee') ?>">Cancel</a></div>
</form>
