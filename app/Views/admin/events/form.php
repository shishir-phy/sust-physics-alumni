<?php
$old = App\Core\Session::get('_old', []);
$raw = fn (string $k) => (string) ($old ? ($old[$k] ?? '') : ($event[$k] ?? ''));
$v = fn (string $k) => e($raw($k));
// datetime-local wants 2026-12-20T18:00
$dt = function (string $k) use ($raw, $old) { $x = $raw($k); return $x === '' ? '' : e($old ? $x : date('Y-m-d\TH:i', strtotime($x))); };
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
    <label>Details *
        <textarea name="description" rows="10" required><?= $v('description') ?></textarea>
        <small class="muted">Blank line between paragraphs. Links become clickable.</small>
        <?= field_error('description') ?>
    </label>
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
    <div class="grid-3">
        <label>Fee per member (BDT)
            <input type="number" name="fee" min="0" step="1" value="<?= e((string) (int) $raw('fee')) ?>">
            <?= field_error('fee') ?>
        </label>
        <label>Guests per member
            <input type="number" name="max_guests" min="0" max="20" value="<?= e((string) (int) $raw('max_guests')) ?>">
            <?= field_error('max_guests') ?>
        </label>
        <label>Fee per guest (BDT)
            <input type="number" name="guest_fee" min="0" step="1" value="<?= e((string) (int) $raw('guest_fee')) ?>">
            <?= field_error('guest_fee') ?>
        </label>
        <label>Capacity <small class="muted">(blank = no limit)</small>
            <input type="number" name="capacity" min="1" value="<?= $v('capacity') ?>">
            <?= field_error('capacity') ?>
        </label>
    </div>
    <div class="grid-2">
        <label>Cover image
            <input type="file" name="cover_image" accept="image/jpeg,image/png,image/webp">
            <?= field_error('cover_image') ?>
        </label>
        <label>Status
            <select name="status">
                <?php foreach (['published' => 'Published', 'draft' => 'Draft (not visible)', 'cancelled' => 'Cancelled'] as $k => $l): ?>
                    <option value="<?= $k ?>"<?= $raw('status') === $k ? ' selected' : '' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <?php if (!empty($event['cover_image'])): ?>
        <div class="photo-row"><img src="<?= e(url('uploads/' . $event['cover_image'])) ?>" alt="" class="thumb">
            <label class="check"><input type="checkbox" name="remove_cover" value="1"> Remove cover image</label></div>
    <?php endif; ?>
    <div class="form-actions"><button class="btn btn-accent" type="submit">Save event</button><a href="<?= url('/admin/events') ?>">Cancel</a></div>
</form>
