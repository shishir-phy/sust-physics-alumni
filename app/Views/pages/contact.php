<?php use App\Core\Settings; ?>
<section class="page-head">
    <div class="container">
        <h1>Contact us</h1>
        <p class="lead">Questions about membership, events or donations? Get in touch.</p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        <div class="card contact-card">
            <dl class="details">
                <dt>Address</dt>
                <dd><?= e(Settings::get('contact_address')) ?></dd>
                <?php if ($v = Settings::get('contact_email')): ?>
                    <dt>Email</dt><dd><a href="mailto:<?= e($v) ?>"><?= e($v) ?></a></dd>
                <?php endif; ?>
                <?php if ($v = Settings::get('contact_phone')): ?>
                    <dt>Phone</dt><dd><a href="tel:<?= e($v) ?>"><?= e($v) ?></a></dd>
                <?php endif; ?>
                <?php if ($v = Settings::get('facebook_url')): ?>
                    <dt>Facebook</dt><dd><a href="<?= e($v) ?>" rel="noopener" target="_blank">Our Facebook page</a></dd>
                <?php endif; ?>
            </dl>
        </div>
    </div>
</section>
