<p>Hi <?= e($name) ?>,</p>
<p>Someone asked to reset the password for your SUST Physics Alumni account. If it was you, choose a new password here:</p>
<p><a href="<?= e($link) ?>" style="display:inline-block;background:<?= e(App\Core\Theme::emailColors()[1]) ?>;color:<?= e(App\Core\Theme::emailColors()[0]) ?>;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold;">Reset my password</a></p>
<p style="font-size:13px;color:#6b7385;">Or paste this link into your browser: <?= e($link) ?><br>The link works for 1 hour. If you didn’t ask for this, you can ignore this email.</p>
