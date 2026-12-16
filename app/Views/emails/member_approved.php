<?php use App\Core\Settings; ?>
<p>Hi <?= e($name) ?>,</p>
<p>Good news: your account with the SUST Physics Alumni Association has been approved. You can now log in, read news and see upcoming events.</p>
<p>To use the alumni directory, the job board and event registration, become a General member (<?= e(money(Settings::get('annual_fee', '1000'))) ?> per year) or a Life member (<?= e(money(Settings::get('life_membership_fee', '10000'))) ?> once).</p>
<p><a href="<?= e(url('/membership')) ?>" style="display:inline-block;background:<?= e(App\Core\Theme::emailColors()[1]) ?>;color:<?= e(App\Core\Theme::emailColors()[0]) ?>;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold;">See membership options</a></p>
<p>Welcome back to the family!</p>
