<?php
use App\Core\Membership;
use App\Core\MemberId;
use App\Core\Payments;
$badge = ['pending' => 'badge-warning', 'approved' => 'badge-success', 'rejected' => 'badge-rejected'];
$isPdf = $pay['receipt_path'] && str_ends_with($pay['receipt_path'], '.pdf');
// Member ID to suggest when this approval starts a membership (or upgrades General -> Life).
$newIdType = null;
if ($member && $pay['status'] === 'pending') {
    if ($pay['purpose'] === 'life_membership' && MemberId::needsNew($member, 'life')) {
        $newIdType = 'life';
        $suggestId = MemberId::suggest('life', (int) date('Y'));
    } elseif ($pay['purpose'] === 'annual_fee' && $member['membership_type'] !== 'life' && MemberId::needsNew($member, 'general')) {
        $newIdType = 'general';
        $suggestId = MemberId::suggest('general', Membership::annualCoverage($member, (int) $pay['years'])[0]);
    }
}
?>
<p><a href="<?= url('/admin/payments') ?>">&larr; Payments</a></p>
<div class="admin-head">
    <h1><?= e(money($pay['amount'])) ?> · <?= e(Payments::describe($pay)) ?></h1>
    <span class="badge <?= $badge[$pay['status']] ?>"><?= e(ucfirst($pay['status'])) ?></span>
</div>

<?php if ($dupes): ?>
    <div class="alert alert-warning"><span>Check for duplicates:
        <?php foreach ($dupes as $d): ?><a href="<?= url('/admin/payments/' . $d['id']) ?>">#<?= $d['id'] ?></a> (<?= e($d['status']) ?>, <?= e(money($d['amount'])) ?>) <?php endforeach; ?>
        has the same transaction ID or is another pending payment for the same thing.</span></div>
<?php endif; ?>

<div class="admin-cols">
    <div>
        <div class="card">
            <h3>Check against the bank statement</h3>
            <dl class="details">
                <dt>Amount</dt><dd><strong><?= e(money($pay['amount'])) ?></strong></dd>
                <dt>Transaction ID</dt><dd class="mono"><strong><?= e($pay['transaction_ref']) ?></strong></dd>
                <dt>Transfer date</dt><dd><?= e(format_date($pay['transfer_date'], 'l, j F Y')) ?></dd>
                <dt>Paid into</dt><dd><?= $pay['to_bank'] ? e($pay['to_bank'] . ' · ' . $pay['to_account']) : '—' ?></dd>
                <dt>Account holder</dt><dd><?= e($pay['sender_name']) ?></dd>
                <dt>Paid from</dt><dd><?= e(trim(($pay['sender_bank'] ?? '') . ' ' . ($pay['sender_account'] ? '· ' . $pay['sender_account'] : ''))) ?: '—' ?></dd>
                <?php if ($pay['member_note']): ?><dt>Their note</dt><dd><?= e($pay['member_note']) ?></dd><?php endif; ?>
                <dt>Submitted</dt><dd><?= e(format_date($pay['created_at'], 'j M Y, g:i a')) ?></dd>
            </dl>
        </div>
        <?php if ($pay['receipt_path']): ?>
            <div class="card">
                <h3>Receipt</h3>
                <?php if ($isPdf): ?>
                    <p><a class="btn btn-sm" href="<?= url('/admin/payments/' . $pay['id'] . '/receipt') ?>" target="_blank">Open PDF receipt</a></p>
                <?php else: ?>
                    <a href="<?= url('/admin/payments/' . $pay['id'] . '/receipt') ?>" target="_blank"><img class="receipt-img" src="<?= url('/admin/payments/' . $pay['id'] . '/receipt') ?>" alt="Receipt"></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <div class="card">
            <h3>Payer</h3>
            <?php if ($member): ?>
                <p><a href="<?= url('/admin/members/' . $member['id']) ?>"><strong><?= e($member['full_name']) ?></strong></a><br>
                <span class="small"><?= e($member['email']) ?> · session <?= e($member['session']) ?></span><br>
                <span class="small">Member ID: <?= $member['member_id'] ? '<strong class="mono">' . e($member['member_id']) . '</strong>' : 'none yet' ?></span><br>
                <span class="small">Membership now: <?= e(Membership::label($member)) ?><?= $member['membership_paid_until'] ? ', paid until ' . e(format_date($member['membership_paid_until'])) : '' ?></span></p>
                <?php if ($pay['status'] === 'pending' && $pay['purpose'] === 'annual_fee'): [$f, $t] = Membership::annualCoverage($member, (int) $pay['years']); ?>
                    <p class="small">Approving adds <strong><?= (int) $pay['years'] ?> year<?= (int) $pay['years'] > 1 ? 's' : '' ?></strong>: covers <strong><?= $f ?><?= $t !== $f ? '–' . $t : '' ?></strong>.</p>
                <?php elseif ($pay['status'] === 'pending' && $pay['purpose'] === 'life_membership'): ?>
                    <p class="small">Approving makes them a <strong>life member</strong>.</p>
                <?php endif; ?>
            <?php else: ?>
                <p><strong><?= e($pay['sender_name']) ?></strong> (no account)<br><span class="small"><?= e($pay['payer_email']) ?></span></p>
            <?php endif; ?>
            <?php if ($pay['purpose'] === 'event'): ?>
                <p class="small">Event: <a href="<?= url('/events/' . $pay['event_slug']) ?>"><?= e($pay['event_title']) ?></a> · registration <?= e(str_replace('_', ' ', (string) $pay['reg_status'])) ?></p>
            <?php endif; ?>
            <?php if ($pay['purpose'] === 'donation'): ?>
                <p class="small">Donor list: <?= $pay['donor_display'] === 'name' ? 'show name' : 'anonymous' ?></p>
            <?php endif; ?>
        </div>

        <?php if ($pay['status'] === 'pending'): ?>
            <div class="card">
                <h3>Decision</h3>
                <form method="post" action="<?= url('/admin/payments/' . $pay['id'] . '/review') ?>" class="form">
                    <?= csrf_field() ?>
                    <?php if ($newIdType): ?>
                    <label>Member ID <small class="muted">(given on approval; <?= $newIdType === 'life' ? 'LM' : 'GM' ?>-year-number, year = when the membership started)</small>
                        <input type="text" name="member_id" value="<?= old('member_id', $suggestId) ?>" maxlength="20" pattern="(LM|GM)-[0-9]{4}-[0-9]{4,5}" class="mono" style="max-width:14rem">
                    </label>
                    <?php if ($member['member_id']): ?><p class="small muted">Their General ID <?= e($member['member_id']) ?> stays in their history.</p><?php endif; ?>
                    <?php endif; ?>
                    <label>Note <small class="muted">(required to reject; sent to the payer)</small>
                        <input type="text" name="note" maxlength="500" placeholder="e.g. No transfer with this ID found on 15 Dec">
                    </label>
                    <div class="btn-row">
                        <button class="btn btn-success" name="action" value="approve" data-confirm="Approve <?= e(money($pay['amount'])) ?>? Only do this after you have seen the money in the bank statement.">Approve</button>
                        <button class="btn btn-danger" name="action" value="reject">Reject</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="card">
                <h3><?= e(ucfirst($pay['status'])) ?></h3>
                <p class="small">by <?= e($pay['reviewer_name'] ?? '—') ?> on <?= e(format_date($pay['reviewed_at'], 'j M Y, g:i a')) ?></p>
                <?php if ($pay['admin_note']): ?><p class="small">Note: <?= e($pay['admin_note']) ?></p><?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
