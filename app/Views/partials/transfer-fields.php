<?php
/** @var array $accounts */
$old = App\Core\Session::get('_old', []);
$o = fn (string $k, string $d = '') => e($old[$k] ?? $d);
$u = auth();
?>
<?php if (count($accounts) > 1): ?>
    <label>Account you paid into *
        <select name="bank_account_id" required>
            <option value="">Choose…</option>
            <?php foreach ($accounts as $a): ?>
                <option value="<?= (int) $a['id'] ?>"<?= ($old['bank_account_id'] ?? '') == $a['id'] ? ' selected' : '' ?>><?= e($a['bank_name'] . ' · ' . $a['account_number']) ?></option>
            <?php endforeach; ?>
        </select>
        <?= field_error('bank_account_id') ?>
    </label>
<?php elseif (count($accounts) === 1): ?>
    <input type="hidden" name="bank_account_id" value="<?= (int) $accounts[0]['id'] ?>">
<?php endif; ?>
<div class="grid-2">
    <label>Transaction ID / reference *
        <input type="text" name="transaction_ref" value="<?= $o('transaction_ref') ?>" required maxlength="100" placeholder="From your bank or app receipt">
        <?= field_error('transaction_ref') ?>
    </label>
    <label>Transfer date *
        <input type="date" name="transfer_date" value="<?= $o('transfer_date', date('Y-m-d')) ?>" required max="<?= date('Y-m-d') ?>">
        <?= field_error('transfer_date') ?>
    </label>
    <label>Name of the account holder who paid *
        <input type="text" name="sender_name" value="<?= $o('sender_name', $u['full_name'] ?? '') ?>" required maxlength="150">
        <?= field_error('sender_name') ?>
    </label>
    <label>Paid from (bank or mobile wallet)
        <input type="text" name="sender_bank" value="<?= $o('sender_bank') ?>" maxlength="120" placeholder="e.g. Dutch-Bangla Bank, bKash">
        <?= field_error('sender_bank') ?>
    </label>
    <label>Your account number <small class="muted">(last 4 digits are enough)</small>
        <input type="text" name="sender_account" value="<?= $o('sender_account') ?>" maxlength="60">
        <?= field_error('sender_account') ?>
    </label>
    <label>Receipt or screenshot <small class="muted">(optional: JPG, PNG or PDF, up to 3 MB)</small>
        <input type="file" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf">
        <?= field_error('receipt') ?>
    </label>
</div>
<label>Note for the committee <small class="muted">(optional)</small>
    <input type="text" name="member_note" value="<?= $o('member_note') ?>" maxlength="500">
    <?= field_error('member_note') ?>
</label>
