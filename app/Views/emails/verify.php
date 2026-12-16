<p>Hi <?= e($name) ?>,</p>
<p>Thanks for registering with the SUST Physics Alumni Association. Please confirm your email address:</p>
<p><a href="<?= e($link) ?>" style="display:inline-block;background:<?= e(App\Core\Theme::emailColors()[1]) ?>;color:<?= e(App\Core\Theme::emailColors()[0]) ?>;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold;">Confirm my email</a></p>
<p style="font-size:13px;color:#6b7385;">Or paste this link into your browser: <?= e($link) ?><br>The link works for 48 hours.</p>
<p>After you confirm, the committee will review your membership.</p>
