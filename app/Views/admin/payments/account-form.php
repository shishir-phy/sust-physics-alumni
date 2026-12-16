<?php
$old = App\Core\Session::get('_old', []);
$v = fn (string $k) => e((string) ($old ? ($old[$k] ?? '') : ($acc[$k] ?? '')));
$active = ($old ? !empty($old['is_active']) : (bool) $acc['is_active']) ? ' checked' : '';
?>
<p><a href="<?= url('/admin/bank-accounts') ?>">&larr; Bank accounts</a></p>
<h1><?= e($title) ?></h1>
<form method="post" action="<?= url('/admin/bank-accounts' . ($acc['id'] ? '/' . $acc['id'] : '')) ?>" class="card form">
    <?= csrf_field() ?>
    <div class="grid-2">
        <label>Bank (or wallet) name * <input type="text" name="bank_name" value="<?= $v('bank_name') ?>" required maxlength="120"><?= field_error('bank_name') ?></label>
        <label>Account name * <input type="text" name="account_name" value="<?= $v('account_name') ?>" required maxlength="150"><?= field_error('account_name') ?></label>
        <label>Account number * <input type="text" name="account_number" value="<?= $v('account_number') ?>" required maxlength="60"><?= field_error('account_number') ?></label>
        <label>Branch <input type="text" name="branch" value="<?= $v('branch') ?>" maxlength="120"></label>
        <label>Routing number <input type="text" name="routing_number" value="<?= $v('routing_number') ?>" maxlength="30"></label>
        <label>SWIFT code <small class="muted">(for transfers from abroad)</small> <input type="text" name="swift_code" value="<?= $v('swift_code') ?>" maxlength="20"></label>
        <label>Order <input type="number" name="sort_order" value="<?= $v('sort_order') ?>"></label>
    </div>
    <label>Instructions <small class="muted">(optional, e.g. “Write your name and session in the reference”)</small>
        <input type="text" name="instructions" value="<?= $v('instructions') ?>" maxlength="500">
    </label>
    <label class="check"><input type="checkbox" name="is_active" value="1"<?= $active ?>> Show on payment forms</label>
    <div class="form-actions"><button class="btn btn-accent" type="submit">Save</button></div>
</form>
