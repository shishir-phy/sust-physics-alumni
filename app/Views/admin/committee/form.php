<?php
$old = App\Core\Session::get('_old', []);
$raw = fn (string $k) => (string) ($old ? ($old[$k] ?? '') : ($row[$k] ?? ''));
$v = fn (string $k) => e($raw($k));
$action = $row['id'] ? url('/admin/committee/' . $row['id']) : url('/admin/committee');
?>
<p><a href="<?= url($row['id'] ? '/admin/committee/' . $row['id'] : '/admin/committee') ?>">&larr; <?= $row['id'] ? 'Committee ' . e($row['term']) : 'Committees' ?></a></p>
<h1><?= e($title) ?></h1>
<?php if (!$row['id'] && $row['status'] === 'draft'): ?>
    <p class="muted">The new committee stays hidden while you fill its posts. Start it when it takes office; the current committee then moves to past committees.</p>
<?php elseif (!$row['id']): ?>
    <p class="muted">For committees before this website. People can be picked from accounts or typed by name.</p>
<?php endif; ?>
<form method="post" action="<?= $action ?>" class="card form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="status" value="<?= e($row['status']) ?>">
    <div class="grid-2">
        <label>Term *
            <input type="text" name="term" value="<?= $v('term') ?>" required maxlength="20" placeholder="2026-27">
            <small class="muted">Shown on the website and used in the page address.</small>
            <?= field_error('term') ?>
        </label>
        <span></span>
        <label>Starts on
            <input type="date" name="starts_on" value="<?= $v('starts_on') ?>">
            <?= field_error('starts_on') ?>
        </label>
        <label>Ends on
            <input type="date" name="ends_on" value="<?= $v('ends_on') ?>">
            <?= field_error('ends_on') ?>
        </label>
    </div>
    <label>Group photo or banner <small class="muted">(optional, wide photos look best)</small>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        <?= field_error('photo') ?>
    </label>
    <?php if (!empty($row['photo'])): ?>
        <div class="committee-photo-thumb"><img src="<?= e(url('uploads/' . $row['photo'])) ?>" alt=""></div>
        <label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove this photo</label>
    <?php endif; ?>
    <label>Notes <small class="muted">(optional, shown under the term, e.g. election date)</small>
        <textarea name="notes" rows="3" maxlength="5000"><?= $v('notes') ?></textarea>
    </label>
    <div class="row-actions">
        <button class="btn btn-accent" type="submit">Save</button>
    </div>
</form>
