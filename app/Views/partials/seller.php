<?php $phone = (string)setting('company_phone'); $mail = (string)setting('company_email'); ?>
<div class="seller">
  <div>
    <small>Potrebujete poradiť?</small>
    <a class="seller-tel" href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>"><?= e($phone) ?></a>
    <span>Denne 7:00–22:00 · <a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a></span>
  </div>
  <div>
    <small>Nakupujete od</small>
    <b>Dromika.sk</b>
    <span>IČO <?= e(setting('company_ico')) ?></span>
    <span><a href="/obchodne-podmienky" target="_blank">Obchodné podmienky</a> · <a href="/reklamacie" target="_blank">Reklamácie</a></span>
  </div>
</div>
