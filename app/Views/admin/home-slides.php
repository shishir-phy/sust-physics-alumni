<div class="admin-head">
    <h1>Homepage photos</h1>
    <span class="row-actions">
        <form method="post" action="<?= url('/admin/homepage/restore') ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn" data-confirm="Remove all photos below and use the built-in campus photos instead?">Use built-in photos</button>
        </form>
        <a class="btn" href="<?= url('/') ?>" target="_blank" rel="noopener">View homepage</a>
    </span>
</div>
<p class="muted">These photos rotate behind the welcome message at the top of the homepage. Wide landscape photos work best (at least 2000 px wide). The banner is wide on computers and taller on phones, so drag each photo to keep the important part in the middle.</p>
<form method="post" action="<?= url('/admin/homepage') ?>" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <div class="banner-editor-list">
        <?php foreach ($slides as $s): $id = (int) $s['id']; ?>
            <div class="banner-editor card" data-banner-editor>
                <div class="banner-frame hero-frame" data-frame title="Drag to move the photo">
                    <img src="<?= e(url('uploads/' . $s['path'])) ?>" alt="" draggable="false" data-img>
                </div>
                <div class="banner-controls">
                    <input type="hidden" name="image_x[<?= $id ?>]" value="<?= e((string) (float) $s['focus_x']) ?>" data-x>
                    <input type="hidden" name="image_y[<?= $id ?>]" value="<?= e((string) (float) $s['focus_y']) ?>" data-y>
                    <input type="hidden" value="1" data-zoom>
                    <label class="inline-label" style="flex:1">Caption <small class="muted">(optional)</small>
                        <input type="text" name="caption[<?= $id ?>]" value="<?= e((string) $s['caption']) ?>" maxlength="200" placeholder="e.g. Forest walkway, SUST campus">
                    </label>
                    <button type="button" class="btn btn-sm" data-reset>Centre</button>
                    <label class="inline-label">Order <input type="number" name="sort[<?= $id ?>]" value="<?= (int) $s['sort_order'] ?>" class="input-xs"></label>
                    <label class="check"><input type="checkbox" name="delete[]" value="<?= $id ?>"> Remove</label>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <fieldset class="card">
        <legend>Banner layout</legend>
        <?php foreach (App\Core\HomeSlides::LAYOUTS as $key => $label): ?>
            <label class="check"><input type="radio" name="layout" value="<?= e($key) ?>"<?= App\Core\HomeSlides::layout() === $key ? ' checked' : '' ?>> <?= e($label) ?></label>
        <?php endforeach; ?>
        <p class="small muted">On phones both layouts show the photo with the text underneath.</p>
    </fieldset>
    <div class="card">
        <label>Add photos <small class="muted">(JPG, PNG or WebP, up to 3 MB each; up to <?= App\Core\HomeSlides::MAX ?> photos in total)</small>
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
        </label>
        <div class="form-actions"><button class="btn btn-accent" type="submit">Save photos</button></div>
    </div>
</form>
