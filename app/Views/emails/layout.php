<!DOCTYPE html>
<html><head><meta charset="utf-8"><title><?= e($subject) ?></title></head>
<body style="margin:0;padding:0;background:#f3f5f9;font-family:Arial,Helvetica,sans-serif;color:#1d2433;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f5f9;padding:24px 0;">
<tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:8px;overflow:hidden;">
<tr><td style="background:#0f2a4a;color:#ffffff;padding:18px 24px;font-size:18px;font-weight:bold;">SUST Physics Alumni Association</td></tr>
<tr><td style="padding:24px;font-size:15px;line-height:1.6;"><?= $body ?></td></tr>
<tr><td style="padding:16px 24px;font-size:12px;color:#6b7385;border-top:1px solid #e5e8ef;">
You received this email because of an account on <a href="<?= e(url('/')) ?>" style="color:#6b7385;"><?= e(parse_url(url('/'), PHP_URL_HOST)) ?></a>.
</td></tr>
</table>
</td></tr>
</table>
</body></html>
