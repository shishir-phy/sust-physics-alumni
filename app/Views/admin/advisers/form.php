<?php
$old = App\Core\Session::get('_old', []);
$raw = fn (string $k) => (string) ($old ? ($old[$k] ?? '') : ($row[$k] ?? ''));
$v = fn (string $k) => e($raw($k));
$action = $row['id'] ? url('/admin/advisers/' . $row['id']) : url('/admin/advisers');
?>
<p><a href="<?= url('/admin/advisers') ?>">&larr; Advisers</a></p>
<h1><?= e($title) ?></h1>
<form method="post" action="<?= $action ?>" class="card form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="grid-2">
        <label>Name *
            <input type="text" name="name" value="<?= $v('name') ?>" maxlength="150" placeholder="Prof. Dr. ...">
            <?= field_error('name') ?>
        </label>
        <label>Title <small class="muted">(shown under the name)</small>
            <input type="text" name="title" value="<?= $v('title') ?>" maxlength="190" placeholder="Professor, Department of Physics, SUST">
            <?= field_error('title') ?>
        </label>
        <label>Public email <small class="muted">(optional)</small>
            <input type="email" name="email" value="<?= $v('email') ?>" maxlength="190">
            <?= field_error('email') ?>
        </label>
        <label>Phone <small class="muted">(optional, shown publicly)</small>
            <input type="text" name="phone" value="<?= $v('phone') ?>" maxlength="30">
        </label>
        <label>Order
            <input type="number" name="sort_order" value="<?= $v('sort_order') ?>">
        </label>
        <label>Alumni account <small class="muted">(optional, only if they are an alumnus)</small>
            <select name="user_id">
                <option value="">None</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?= (int) $m['id'] ?>"<?= (int) $raw('user_id') === (int) $m['id'] ? ' selected' : '' ?>><?= e($m['full_name']) ?> · <?= e($m['session']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error('user_id') ?>
        </label>
    </div>
    <label>Photo <small class="muted">(optional; for alumni their profile photo is used if empty)</small>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        <?= field_error('photo') ?>
    </label>
    <?php if (!empty($row['photo'])): ?>
        <label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove this photo</label>
    <?php endif; ?>
    <div class="row-actions"><button class="btn btn-accent" type="submit">Save</button></div>
</form>
