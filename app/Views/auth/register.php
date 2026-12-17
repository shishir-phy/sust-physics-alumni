<?php
use App\Controllers\AuthController;
$old = App\Core\Session::get('_old', []);
$sel = fn (string $k, string $v) => (($old[$k] ?? '') === $v) ? ' selected' : '';
?>
<section class="page-head">
    <div class="container">
        <h1>Join the alumni network</h1>
        <p class="lead">Membership is open to every graduate of the Department of Physics, SUST. After you register and confirm your email, the committee reviews your application.</p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <form method="post" action="<?= url('/register') ?>" class="card form" novalidate>
            <?= csrf_field() ?>
            <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <fieldset>
                <legend>Account</legend>
                <div class="grid-2">
                    <label>Full name *
                        <input type="text" name="full_name" value="<?= old('full_name') ?>" required maxlength="150" autocomplete="name">
                        <?= field_error('full_name') ?>
                    </label>
                    <label>Email *
                        <input type="email" name="email" value="<?= old('email') ?>" required maxlength="190" autocomplete="email">
                        <?= field_error('email') ?>
                    </label>
                    <label>Password * <small class="muted">(at least 8 characters)</small>
                        <input type="password" name="password" required minlength="8" autocomplete="new-password">
                        <?= field_error('password') ?>
                    </label>
                    <label>Confirm password *
                        <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                    </label>
                    <label>Phone <small class="muted">(with country code)</small>
                        <input type="tel" name="phone" value="<?= old('phone') ?>" maxlength="30" autocomplete="tel" placeholder="+8801XXXXXXXXX">
                        <?= field_error('phone') ?>
                    </label>
                </div>
            </fieldset>

            <fieldset>
                <legend>At SUST</legend>
                <div class="grid-3">
                    <label>Session *
                        <input type="text" name="session" value="<?= old('session') ?>" required placeholder="2010-11" pattern="(19|20)\d{2}-\d{2}">
                        <?= field_error('session') ?>
                    </label>
                    <label>Degree *
                        <select name="degree" required>
                            <?php foreach (AuthController::DEGREES as $d): ?>
                                <option value="<?= e($d) ?>"<?= $sel('degree', $d) ?>><?= e($d) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('degree') ?>
                    </label>
                    <label>Graduation year
                        <input type="number" name="graduation_year" value="<?= old('graduation_year') ?>" min="1995" max="<?= date('Y') ?>">
                        <?= field_error('graduation_year') ?>
                    </label>
                    <label>Registration number
                        <input type="text" name="student_id" value="<?= old('student_id') ?>" maxlength="30">
                        <?= field_error('student_id') ?>
                    </label>
                </div>
            </fieldset>

            <fieldset>
                <legend>Now</legend>
                <div class="grid-2">
                    <label>Country *
                        <input type="text" name="country" value="<?= old('country', 'Bangladesh') ?>" required maxlength="80" list="countries" autocomplete="country-name">
                        <?= field_error('country') ?>
                    </label>
                    <label>City
                        <input type="text" name="city" value="<?= old('city') ?>" maxlength="80">
                    </label>
                    <label>Organization
                        <input type="text" name="organization" value="<?= old('organization') ?>" maxlength="150" autocomplete="organization">
                    </label>
                    <label>Designation
                        <input type="text" name="designation" value="<?= old('designation') ?>" maxlength="150" autocomplete="organization-title">
                    </label>
                    <label>Field
                        <select name="profession">
                            <option value="">Choose…</option>
                            <?php foreach (AuthController::PROFESSIONS as $p): ?>
                                <option value="<?= e($p) ?>"<?= $sel('profession', $p) ?>><?= e($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('profession') ?>
                    </label>
                </div>
            </fieldset>

            <label class="check">
                <input type="checkbox" name="agree" value="1"<?= !empty($old['agree']) ? ' checked' : '' ?>>
                I confirm that I am a graduate of the Department of Physics, SUST, and the information above is correct.
            </label>
            <?= field_error('agree') ?>

            <div class="form-actions">
                <button type="submit" class="btn btn-accent btn-lg">Create account</button>
                <span class="muted">Already registered? <a href="<?= url('/login') ?>">Log in</a></span>
            </div>
        </form>
        <?php App\Core\View::partial('countries'); ?>
    </div>
</section>
