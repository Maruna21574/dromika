<?php
$fb = setting('social_facebook') ?: SOCIAL_FACEBOOK; $ig = setting('social_instagram') ?: SOCIAL_INSTAGRAM;
$bg = abs_url('/assets/img/mail-bg.png');
$a = 'color:#0b2455;text-decoration:none;font-weight:bold';
?>
<!DOCTYPE html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#e9eef8;font-family:Arial,Helvetica,sans-serif;color:#1b2a47">
<table width="100%" cellpadding="0" cellspacing="0" background="<?= e($bg) ?>" style="background:#e9eef8 url('<?= e($bg) ?>') repeat"><tr><td align="center" style="padding:32px 12px">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #dbe3f2">
<tr><td style="background:#0b2455;font-size:0;line-height:0"><a href="<?= e(abs_url('/')) ?>"><img src="<?= e(abs_url('/assets/img/mail-header.png')) ?>" width="600" alt="Dromika" style="display:block;width:100%;max-width:600px;height:auto;border:0;color:#ffffff;font-size:24px;line-height:60px"></a></td></tr>
<tr><td style="padding:36px 36px 40px;font-size:15px;line-height:1.65"><?= $body ?></td></tr>
<tr><td style="padding:24px 36px;background:#f6f8fc;border-top:1px solid #dbe3f2;font-size:13px;line-height:1.7;color:#5d6b86">
  Máte otázku? Zavolajte na <a href="tel:<?= e(str_replace(' ', '', setting('company_phone'))) ?>" style="<?= $a ?>"><?= e(setting('company_phone')) ?></a> alebo napíšte na <a href="mailto:<?= e(setting('company_email')) ?>" style="<?= $a ?>"><?= e(setting('company_email')) ?></a>.
</td></tr>
</table>
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%"><tr><td align="center" style="padding:20px 12px 0;font-size:13px;color:#5d6b86">
  <a href="<?= e(abs_url('/')) ?>" style="<?= $a ?>">E-shop</a> &nbsp;|&nbsp; <a href="<?= e($fb) ?>" style="<?= $a ?>">Facebook</a> &nbsp;|&nbsp; <a href="<?= e($ig) ?>" style="<?= $a ?>">Instagram</a>
</td></tr></table>
</td></tr></table></body></html>
