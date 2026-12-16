<?php
use App\Core\Payments;
$badge = ['pending' => ['badge-warning', 'Waiting for confirmation'], 'approved' => ['badge-success', 'Confirmed'], 'rejected' => ['badge-rejected', 'Not verified']];
?>
<section class="page-head">
    <div class="container admin-head">
        <h1>My payments</h1>
        <div class="btn-row">
            <a class="btn" href="<?= url('/pay/membership') ?>">Pay for membership</a>
            <a class="btn" href="<?= url('/donate') ?>">Donate</a>
        </div>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if ($rows): ?>
        <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Submitted</th><th>For</th><th>Amount</th><th>Transaction ID</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): [$cls, $txt] = $badge[$r['status']]; ?>
                <tr>
                    <td class="small"><?= e(format_date($r['created_at'])) ?><br><span class="muted">paid <?= e(format_date($r['transfer_date'])) ?></span></td>
                    <td><?= e(Payments::describe($r)) ?></td>
                    <td><?= e(money($r['amount'])) ?></td>
                    <td class="small mono"><?= e($r['transaction_ref']) ?><?php if ($r['receipt_path']): ?><br><a href="<?= url('/account/payments/' . $r['id'] . '/receipt') ?>" target="_blank">Receipt</a><?php endif; ?></td>
                    <td><span class="badge <?= $cls ?>"><?= $txt ?></span><?php if ($r['status'] === 'rejected' && $r['admin_note']): ?><br><span class="small muted"><?= e($r['admin_note']) ?></span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
            <p class="empty">No payments yet.</p>
        <?php endif; ?>
    </div>
</section>
