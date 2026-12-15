<?php $old = App\Core\Session::get('_old', []); ?>
<h1>Settings</h1>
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
