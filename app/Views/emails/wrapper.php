<?php
$fb = setting('social_facebook') ?: SOCIAL_FACEBOOK; $ig = setting('social_instagram') ?: SOCIAL_INSTAGRAM;
$pill = 'display:inline-block;margin:0 4px;padding:9px 20px;border:1px solid #4a5f8f;border-radius:99px;color:#ffffff;text-decoration:none;font-size:13px;font-weight:bold';
?>
<!DOCTYPE html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#eef3fd;font-family:Arial,Helvetica,sans-serif;color:#1b2a47">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#eef3fd;padding:28px 12px"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:20px;overflow:hidden">
<tr><td align="center" style="background:#0b2455;padding:34px 28px 28px">
  <a href="<?= e(abs_url('/')) ?>"><img src="<?= e(abs_url('/assets/img/dromika-logo-white.png')) ?>" width="200" height="60" alt="Dromika" style="display:block;border:0;color:#ffffff;font-size:28px;font-weight:bold"></a>
  <div style="margin-top:12px;color:#8fb0ff;font-size:12px;font-weight:bold;letter-spacing:3px">DOMOV &middot; ČISTOTA &middot; STAROSTLIVOSŤ</div>
</td></tr>
<tr><td style="background:#f85156;height:6px;line-height:6px;font-size:0">&nbsp;</td></tr>
<tr><td style="padding:34px 32px;font-size:15px;line-height:1.65"><?= $body ?></td></tr>
<tr><td style="padding:0 32px 30px">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7fd;border-radius:14px"><tr>
    <td align="center" width="33%" style="padding:16px 6px;font-size:13px;font-weight:bold;color:#0b2455">&#128666;<br>Doručenie domov</td>
    <td align="center" width="34%" style="padding:16px 6px;font-size:13px;font-weight:bold;color:#0b2455">&#127873;<br>Body za nákupy</td>
    <td align="center" width="33%" style="padding:16px 6px;font-size:13px;font-weight:bold;color:#0b2455">&#8617;&#65039;<br>14 dní na vrátenie</td>
  </tr></table>
</td></tr>
<tr><td align="center" style="background:#0b2455;padding:28px 24px;color:#c9d6f0;font-size:13px;line-height:1.8">
  <div style="color:#ffffff;font-size:17px;font-weight:bold">Potrebujete poradiť?</div>
  <div><a href="tel:<?= e(str_replace(' ', '', setting('company_phone'))) ?>" style="color:#c9d6f0;text-decoration:none"><?= e(setting('company_phone')) ?></a> &middot; <a href="mailto:<?= e(setting('company_email')) ?>" style="color:#c9d6f0;text-decoration:none"><?= e(setting('company_email')) ?></a></div>
  <div style="margin-top:18px"><a href="<?= e($fb) ?>" style="<?= $pill ?>">Facebook</a><a href="<?= e($ig) ?>" style="<?= $pill ?>">Instagram</a></div>
</td></tr>
</table></td></tr></table></body></html>
