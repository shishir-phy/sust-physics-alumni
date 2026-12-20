<section class="section">
    <div class="container auth-box">
        <form method="post" action="<?= url('/login') ?>" class="card form">
            <h1>Member login</h1>
            <?= csrf_field() ?>
            <label>Email
                <input type="email" name="email" value="<?= old('email') ?>" required autofocus autocomplete="email">
            </label>
            <label>Password
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <label class="check">
                <input type="checkbox" name="remember" value="1" checked>
                Keep me logged in on this device
            </label>
            <p class="small muted remember-note">Untick this on a shared or public computer.</p>
            <button type="submit" class="btn btn-accent btn-block">Log in</button>
            <p class="small center"><a href="<?= url('/forgot-password') ?>">Forgot your password?</a></p>
            <hr>
            <p class="small center">New here? <a href="<?= url('/register') ?>">Create a member account</a></p>
        </form>
    </div>
</section>
