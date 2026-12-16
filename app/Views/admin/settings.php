<?php $old = App\Core\Session::get('_old', []); ?>
<h1>Settings</h1>
<form method="post" action="<?= url('/admin/settings/theme') ?>" class="card form" data-theme-picker>
    <?= csrf_field() ?>
    <h3>Colour theme</h3>
    <p class="muted small">Applies to the whole site for everyone. Each theme has a light and a dark version; visitors get dark mode automatically if their device uses it, and can switch with the moon/sun button. Click a theme to preview it on this page, then save.</p>
    <div class="theme-grid">
        <?php $currentTheme = App\Core\Theme::current(); foreach (App\Core\Theme::THEMES as $key => [$name, [$brand, $accent, $bgAlt, $primary]]): ?>
            <label class="theme-option">
                <input type="radio" name="theme" value="<?= e($key) ?>"<?= $key === $currentTheme ? ' checked' : '' ?>>
                <span class="theme-preview" aria-hidden="true">
                    <span class="tp-head" style="background: <?= e($brand) ?>; border-bottom: 3px solid <?= e($accent) ?>"><i></i><i style="width:18px"></i><b style="background: <?= e($accent) ?>"></b></span>
                    <span class="tp-body" style="background: <?= e($bgAlt) ?>"><i style="background: <?= e($brand) ?>; width: 70%"></i><i style="background: <?= e($primary) ?>; width: 45%; opacity: .7"></i><i style="background: <?= e($accent) ?>; width: 25%"></i></span>
                </span>
                <span class="theme-name"><?= e($name) ?><?= $key === App\Core\Theme::DEFAULT ? ' <small>Default</small>' : '' ?></span>
            </label>
        <?php endforeach; ?>
    </div>
    <div class="form-actions"><button class="btn btn-accent" type="submit">Save theme</button></div>
</form>
<form method="post" action="<?= url('/admin/settings') ?>" class="card form">
    <?= csrf_field() ?>
    <?php foreach ($fields as $key => [$label, $rules, $help]): $val = $old ? ($old[$key] ?? '') : $values[$key]; ?>
        <label><?= e($label) ?>
            <?php if ($key === 'home_intro' || $key === 'contact_address'): ?>
                <textarea name="<?= e($key) ?>" rows="3"><?= e($val) ?></textarea>
            <?php else: ?>
                <input type="text" name="<?= e($key) ?>" value="<?= e($val) ?>">
            <?php endif; ?>
            <?php if ($help): ?><small class="muted"><?= e($help) ?></small><?php endif; ?>
            <?= field_error($key) ?>
        </label>
    <?php endforeach; ?>
    <div class="form-actions"><button class="btn btn-accent" type="submit">Save settings</button></div>
</form>
