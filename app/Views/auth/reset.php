<section class="section">
    <div class="container auth-box">
        <form method="post" action="<?= url('/reset-password/' . $token) ?>" class="card form">
            <h1>Choose a new password</h1>
            <?= csrf_field() ?>
            <label>New password <small class="muted">(at least 8 characters)</small>
                <input type="password" name="password" required minlength="8" autofocus autocomplete="new-password">
                <?= field_error('password') ?>
            </label>
            <label>Confirm new password
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
            </label>
            <button type="submit" class="btn btn-accent btn-block">Save password</button>
        </form>
    </div>
</section>
