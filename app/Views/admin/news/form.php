<?php
$old = App\Core\Session::get('_old', []);
$v = fn (string $k) => e($old ? ($old[$k] ?? '') : ($item[$k] ?? ''));
$cur = fn (string $k) => (string) ($old ? ($old[$k] ?? '') : ($item[$k] ?? ''));
$action = $item['id'] ? url('/admin/news/' . $item['id']) : url('/admin/news');
?>
<p><a href="<?= url('/admin/news') ?>">&larr; News</a></p>
<h1><?= e($title) ?></h1>
<form method="post" action="<?= $action ?>" class="card form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>Title *
        <input type="text" name="title" value="<?= $v('title') ?>" required maxlength="200">
        <?= field_error('title') ?>
    </label>
    <label>Summary <small class="muted">(one or two sentences for the news list)</small>
        <input type="text" name="summary" value="<?= $v('summary') ?>" maxlength="400">
        <?= field_error('summary') ?>
    </label>
    <label>Text *
        <textarea name="body" rows="14" required><?= $v('body') ?></textarea>
        <small class="muted">Leave a blank line between paragraphs. Links are made clickable. Wrap text in **double stars** for bold.</small>
        <?= field_error('body') ?>
    </label>
    <div class="grid-2">
        <label>Cover image <small class="muted">(optional)</small>
            <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp">
            <?= field_error('cover_image') ?>
        </label>
        <label>Status
            <select name="status">
                <option value="published"<?= $cur('status') === 'published' ? ' selected' : '' ?>>Published</option>
                <option value="draft"<?= $cur('status') === 'draft' ? ' selected' : '' ?>>Draft (not visible)</option>
            </select>
        </label>
    </div>
    <?php if (!empty($item['cover_image'])): ?>
        <div class="photo-row"><img src="<?= e(url('uploads/' . $item['cover_image'])) ?>" alt="" class="thumb">
            <label class="check"><input type="checkbox" name="remove_cover" value="1"> Remove cover image</label></div>
    <?php endif; ?>
    <div class="form-actions"><button class="btn btn-accent" type="submit">Save</button><a href="<?= url('/admin/news') ?>">Cancel</a></div>
</form>
