<?php
use App\Controllers\EventController;
use App\Core\View;
$old = App\Core\Session::get('_old', []);
$raw = fn (string $k) => (string) ($old ? ($old[$k] ?? '') : ($event[$k] ?? ''));
$v = fn (string $k) => e($raw($k));
// datetime-local wants 2026-12-20T18:00
$dt = function (string $k) use ($raw, $old) { $x = $raw($k); return $x === '' ? '' : e($old ? $x : date('Y-m-d\TH:i', strtotime($x))); };
$num = fn (string $k) => e((string) (int) $raw($k));
$openChecked = ($old ? !empty($old['open_to_nonmembers']) : (bool) $event['open_to_nonmembers']) ? ' checked' : '';
$action = $event['id'] ? url('/admin/events/' . $event['id']) : url('/admin/events');
?>
<p><a href="<?= url('/admin/events') ?>">&larr; Events</a></p>
<h1><?= e($title) ?></h1>
<form method="post" action="<?= $action ?>" class="card form" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>Title *
        <input type="text" name="title" value="<?= $v('title') ?>" required maxlength="200">
        <?= field_error('title') ?>
    </label>
    <label>Summary <small class="muted">(one line for the event list)</small>
        <input type="text" name="summary" value="<?= $v('summary') ?>" maxlength="400">
    </label>
    <?php View::partial('markdown-editor', ['name' => 'description', 'value' => $v('description'), 'label' => 'Details *', 'rows' => 14]); ?>
    <?= field_error('description') ?>

    <fieldset class="mt-sm">
        <legend>When and where</legend>
        <div class="grid-2">
            <label>Starts *
                <input type="datetime-local" name="starts_at" value="<?= $dt('starts_at') ?>" required>
                <?= field_error('starts_at') ?>
            </label>
            <label>Ends
                <input type="datetime-local" name="ends_at" value="<?= $dt('ends_at') ?>">
                <?= field_error('ends_at') ?>
            </label>
            <label>Venue
                <input type="text" name="venue" value="<?= $v('venue') ?>" maxlength="255">
            </label>
            <label>Registration closes
                <input type="datetime-local" name="rsvp_deadline" value="<?= $dt('rsvp_deadline') ?>">
                <?= field_error('rsvp_deadline') ?>
            </label>
        </div>
    </fieldset>

    <fieldset>
        <legend>Who can register, and fees (BDT, 0 = free)</legend>
        <label class="check"><input type="checkbox" name="open_to_nonmembers" value="1"<?= $openChecked ?> data-toggle-target="#nonmember-fee">
            Open to non-members <span class="muted">(approved alumni without a current membership, including expired)</span></label>
        <div class="grid-3">
            <label>Member fee
                <input type="number" name="member_fee" min="0" step="1" value="<?= $num('member_fee') ?>">
                <?= field_error('member_fee') ?>
            </label>
            <label id="nonmember-fee">Non-member fee
                <input type="number" name="nonmember_fee" min="0" step="1" value="<?= $num('nonmember_fee') ?>">
                <?= field_error('nonmember_fee') ?>
            </label>
            <label>Adult guest fee
                <input type="number" name="adult_guest_fee" min="0" step="1" value="<?= $num('adult_guest_fee') ?>">
                <?= field_error('adult_guest_fee') ?>
            </label>
            <label>Child guest fee <small class="muted">(child over 5 years old; 5 or under is free)</small>
                <input type="number" name="child_guest_fee" min="0" step="1" value="<?= $num('child_guest_fee') ?>">
                <?= field_error('child_guest_fee') ?>
            </label>
            <label>Guests per registration <small class="muted">(adults + children, 0 = none)</small>
                <input type="number" name="max_guests" min="0" max="20" value="<?= $num('max_guests') ?>">
                <?= field_error('max_guests') ?>
            </label>
            <label>Capacity <small class="muted">(people incl. guests; blank = no limit)</small>
                <input type="number" name="capacity" min="1" value="<?= $v('capacity') ?>">
                <?= field_error('capacity') ?>
            </label>
        </div>
    </fieldset>

    <fieldset id="attachments">
        <legend>PDF attachments</legend>
        <p class="muted small">Programme, circular, registration form and similar documents. Shown as download links under the event details.</p>
        <?php View::partial('attachments-edit', ['items' => $attachments ?? []]); ?>
    </fieldset>

    <fieldset id="after">
        <legend>After the event</legend>
        <p class="muted small">For past events: a short write-up and photos, shown on the event page under "How it went". You can also add an event that already happened, for the record: give it a past date and registration stays closed.</p>
        <?php View::partial('markdown-editor', ['name' => 'recap', 'value' => $v('recap'), 'label' => 'Write-up', 'rows' => 8]); ?>
        <?php if ($photos): ?>
            <div class="photo-editor-grid">
                <?php foreach ($photos as $ph): $id = (int) $ph['id']; ?>
                    <div class="photo-editor">
                        <img src="<?= e(url('uploads/' . $ph['path'])) ?>" alt="" loading="lazy">
                        <input type="text" name="photo_caption[<?= $id ?>]" value="<?= e((string) $ph['caption']) ?>" maxlength="200" placeholder="Caption (optional)">
                        <div class="photo-editor-row">
                            <label class="inline-label">Order <input type="number" name="photo_sort[<?= $id ?>]" value="<?= (int) $ph['sort_order'] ?>" class="input-xs"></label>
                            <label class="check"><input type="checkbox" name="delete_photo[]" value="<?= $id ?>"> Remove</label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <label>Add photos <small class="muted">(JPG, PNG or WebP, up to 3 MB each; up to <?= EventController::MAX_PHOTOS ?> per event)</small>
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
            <?= field_error('photos') ?>
        </label>
    </fieldset>

    <fieldset id="banners">
        <legend>Banner slideshow</legend>
        <p class="muted small">Up to <?= EventController::MAX_IMAGES ?> images, shown as a rotating banner at the top of the event page. Wide landscape photos work best. For each image, drag inside the frame to choose the visible area and use the slider to zoom.</p>
        <?php if ($images): ?>
            <div class="banner-editor-list">
                <?php foreach ($images as $img): $id = (int) $img['id']; ?>
                    <div class="banner-editor" data-banner-editor>
                        <div class="banner-frame" data-frame title="Drag to move the image">
                            <img src="<?= e(url('uploads/' . $img['path'])) ?>" alt="" draggable="false" data-img>
                        </div>
                        <div class="banner-controls">
                            <input type="hidden" name="image_x[<?= $id ?>]" value="<?= e((string) (float) $img['focus_x']) ?>" data-x>
                            <input type="hidden" name="image_y[<?= $id ?>]" value="<?= e((string) (float) $img['focus_y']) ?>" data-y>
                            <label class="inline-label">Zoom
                                <input type="range" name="image_zoom[<?= $id ?>]" min="1" max="3" step="0.05" value="<?= e((string) (float) $img['zoom']) ?>" data-zoom>
                            </label>
                            <button type="button" class="btn btn-sm" data-reset>Reset</button>
                            <label class="inline-label">Order
                                <input type="number" name="image_sort[<?= $id ?>]" value="<?= (int) $img['sort_order'] ?>" class="input-xs">
                            </label>
                            <label class="check"><input type="checkbox" name="delete_image[]" value="<?= $id ?>"> Remove</label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <label>Add images <small class="muted">(JPG, PNG or WebP, up to 3 MB each; you can pick several)</small>
            <input type="file" name="banners[]" accept="image/jpeg,image/png,image/webp" multiple>
            <?= field_error('banners') ?>
        </label>
    </fieldset>

    <label>Status
        <select name="status">
            <?php foreach (['published' => 'Published', 'draft' => 'Draft (not visible)', 'cancelled' => 'Cancelled'] as $k => $l): ?>
                <option value="<?= $k ?>"<?= $raw('status') === $k ? ' selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <div class="form-actions"><button class="btn btn-accent" type="submit">Save event</button><a href="<?= url('/admin/events') ?>">Cancel</a></div>
</form>
