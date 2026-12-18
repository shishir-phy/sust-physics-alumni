<?php
use App\Controllers\AuthController;
$old = App\Core\Session::get('_old', []);
// Show what was just submitted after a validation error, otherwise the saved profile.
$val = fn (string $k) => e($old ? ($old[$k] ?? '') : ($user[$k] ?? ''));
$cur = fn (string $k) => (string) ($old ? ($old[$k] ?? '') : ($user[$k] ?? ''));
$checked = fn (string $k) => ($old ? !empty($old[$k]) : (bool) $user[$k]) ? ' checked' : '';
?>
<section class="page-head">
    <div class="container"><h1>Edit profile</h1></div>
</section>
<section class="section">
    <div class="container narrow">
        <form method="post" action="<?= url('/account/profile') ?>" class="card form" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <fieldset>
                <legend>Photo</legend>
                <div class="photo-row">
                    <div class="avatar avatar-lg">
                        <?php if ($user['photo']): ?><img src="<?= e(url('uploads/' . $user['photo'])) ?>" alt=""><?php else: ?><span><?= e(mb_substr($user['full_name'], 0, 1)) ?></span><?php endif; ?>
                    </div>
                    <label>Upload a new photo <small class="muted">(JPG, PNG or WebP, up to 3 MB)</small>
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                        <?= field_error('photo') ?>
                    </label>
                </div>
            </fieldset>

            <fieldset>
                <legend>About you</legend>
                <div class="grid-2">
                    <label>Full name *
                        <input type="text" name="full_name" value="<?= $val('full_name') ?>" required maxlength="150">
                        <?= field_error('full_name') ?>
                    </label>
                    <label>Email <small class="muted">(contact us to change)</small>
                        <input type="email" value="<?= e($user['email']) ?>" disabled>
                    </label>
                    <label>Phone
                        <input type="tel" name="phone" value="<?= $val('phone') ?>" maxlength="30">
                        <?= field_error('phone') ?>
                    </label>
                    <label>LinkedIn
                        <input type="url" name="linkedin_url" value="<?= $val('linkedin_url') ?>" maxlength="255" placeholder="https://www.linkedin.com/in/…">
                        <?= field_error('linkedin_url') ?>
                    </label>
                </div>
                <label>Short bio
                    <textarea name="bio" rows="4" maxlength="2000"><?= $val('bio') ?></textarea>
                    <?= field_error('bio') ?>
                </label>
            </fieldset>

            <fieldset>
                <legend>At SUST</legend>
                <div class="grid-3">
                    <label>Session *
                        <input type="text" name="session" value="<?= $val('session') ?>" required placeholder="2010-11">
                        <?= field_error('session') ?>
                    </label>
                    <label>Degree *
                        <select name="degree">
                            <?php foreach (AuthController::DEGREES as $d): ?>
                                <option<?= $cur('degree') === $d ? ' selected' : '' ?>><?= e($d) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Graduation year
                        <input type="number" name="graduation_year" value="<?= $val('graduation_year') ?>" min="1990" max="<?= date('Y') ?>">
                        <?= field_error('graduation_year') ?>
                    </label>
                    <label>Registration number
                        <input type="text" name="student_id" value="<?= $val('student_id') ?>" maxlength="30">
                    </label>
                </div>
            </fieldset>

            <fieldset>
                <legend>Now</legend>
                <div class="grid-2">
                    <label>Country *
                        <input type="text" name="country" value="<?= $val('country') ?>" required list="countries">
                        <?= field_error('country') ?>
                    </label>
                    <label>City
                        <input type="text" name="city" value="<?= $val('city') ?>" maxlength="80">
                    </label>
                    <label>Organization
                        <input type="text" name="organization" value="<?= $val('organization') ?>" maxlength="150">
                    </label>
                    <label>Designation
                        <input type="text" name="designation" value="<?= $val('designation') ?>" maxlength="150">
                    </label>
                    <label>Field
                        <select name="profession">
                            <option value="">Choose…</option>
                            <?php foreach (AuthController::PROFESSIONS as $p): ?>
                                <option<?= $cur('profession') === $p ? ' selected' : '' ?>><?= e($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </fieldset>

            <fieldset>
                <legend>Privacy</legend>
                <p class="muted small">The directory is only visible to approved members.</p>
                <label class="check"><input type="checkbox" name="show_in_directory" value="1"<?= $checked('show_in_directory') ?>> List me in the alumni directory</label>
                <label class="check"><input type="checkbox" name="show_email" value="1"<?= $checked('show_email') ?>> Show my email to other members</label>
                <label class="check"><input type="checkbox" name="show_phone" value="1"<?= $checked('show_phone') ?>> Show my phone number to other members</label>
                <label class="check"><input type="checkbox" name="show_on_map" value="1"<?= $checked('show_on_map') ?>> Show me on the member map (city in Bangladesh, country elsewhere; never your address)</label>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-accent">Save profile</button>
                <a href="<?= url('/account') ?>">Cancel</a>
            </div>
        </form>
        <?php App\Core\View::partial('countries'); ?>
    </div>
</section>
