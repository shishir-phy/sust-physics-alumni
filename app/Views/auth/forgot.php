<section class="section">
    <div class="container auth-box">
        <form method="post" action="<?= url('/forgot-password') ?>" class="card form">
            <h1>Reset your password</h1>
            <p class="muted">Enter the email you registered with and we’ll send you a link to choose a new password.</p>
            <?= csrf_field() ?>
            <label>Email
                <input type="email" name="email" value="<?= old('email') ?>" required autofocus autocomplete="email">
            </label>
            <button type="submit" class="btn btn-accent btn-block">Send reset link</button>
            <p class="small center"><a href="<?= url('/login') ?>">Back to login</a></p>
        </form>
    </div>
</section>
