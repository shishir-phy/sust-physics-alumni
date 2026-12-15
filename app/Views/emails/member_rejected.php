<p>Hi <?= e($name) ?>,</p>
<p>We could not approve your registration with the SUST Physics Alumni Association.</p>
<?php if (!empty($note)): ?><p><strong>Reason:</strong> <?= e($note) ?></p><?php endif; ?>
<p>If you think this is a mistake, please reply to this email or contact the committee.</p>
