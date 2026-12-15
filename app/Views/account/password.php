<section class="section">
    <div class="container auth-box">
        <form method="post" action="<?= url('/account/password') ?>" class="card form">
            <h1>Change password</h1>
            <?= csrf_field() ?>
            <label>Current password
                <input type="password" name="current_password" required autocomplete="current-password">
                <?= field_error('current_password') ?>
            </label>
            <label>New password <small class="muted">(at least 8 characters)</small>
                <input type="password" name="password" required minlength="8" autocomplete="new-password">
                <?= field_error('password') ?>
            </label>
            <label>Confirm new password
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
            </label>
            <button type="submit" class="btn btn-accent btn-block">Change password</button>
            <p class="small center"><a href="<?= url('/account') ?>">Cancel</a></p>
        </form>
    </div>
</section>
