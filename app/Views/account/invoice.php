<!DOCTYPE html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title) ?></title><meta name="robots" content="noindex">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>"></head>
<body class="invoice-body">
<div class="inv-actions"><button class="btn" onclick="window.print()"><?= icon('print', 18) ?> Tlačiť / uložiť ako PDF</button><?php if (!empty($adminView)): ?><a class="btn btn--ghost" href="/admin/objednavky/<?= (int)$o['id'] ?>">Späť na objednávku</a><?php else: ?><a class="btn btn--ghost" href="javascript:history.back()">Späť</a><?php endif; ?></div>
<div class="invoice">
  <div class="inv-top"><div class="inv-logo"><img src="<?= asset('img/dromika-logo-white.png') ?>" alt="Dromika"></div>
    <div class="inv-title"><h1>FAKTÚRA – DAŇOVÝ DOKLAD</h1><span>č. <b><?= e($o['invoice_number']) ?></b></span></div></div>
  <div class="parties">
    <div><h4>Dodávateľ</h4><address><b><?= e(setting('company_name')) ?></b> · Dromika<br><?= e(setting('company_street')) ?><br><?= e(setting('company_zip')) ?> <?= e(setting('company_city')) ?><br>IČO: <?= e(setting('company_ico')) ?> · DIČ: <?= e(setting('company_dic')) ?><br>IČ DPH: <?= e(setting('company_icdph')) ?><br><span class="muted"><?= e(setting('company_register')) ?></span></address></div>
    <div><h4>Odberateľ</h4><address><b><?= e($o['company'] ?: ($o['first_name'] . ' ' . $o['last_name'])) ?></b><?= $o['company'] ? '<br>' . e($o['first_name'] . ' ' . $o['last_name']) : '' ?><br><?= e($o['street']) ?><br><?= e($o['zip']) ?> <?= e($o['city']) ?><br><?php if ($o['ico']): ?>IČO: <?= e($o['ico']) ?><?php endif; ?><?php if ($o['dic']): ?> · DIČ: <?= e($o['dic']) ?><?php endif; ?><?php if ($o['ic_dph']): ?><br>IČ DPH: <?= e($o['ic_dph']) ?><?php endif; ?></address></div>
  </div>
  <div class="meta"><div><span>Dátum vystavenia</span><b><?= d($o['invoice_issued_at']) ?></b></div><div><span>Dátum dodania</span><b><?= d($o['invoice_issued_at']) ?></b></div><div><span>Splatnosť</span><b><?= $o['payment_status'] === 'paid' ? 'Uhradené' : d($o['invoice_due_at']) ?></b></div><div><span>Objednávka</span><b><?= e($o['number']) ?></b></div></div>
  <table class="items"><thead><tr><th>Položka</th><th class="r">Ks</th><th class="r">Cena/ks s DPH</th><th class="r">DPH</th><th class="r">Spolu s DPH</th></tr></thead><tbody>
    <?php foreach ($inv['rows'] as $r): ?><tr><td><?= e($r['name']) ?><?= $r['ean'] ? '<br><small>EAN ' . e($r['ean']) . '</small>' : '' ?></td><td class="r" data-label="Ks"><?= (int)$r['qty'] ?></td><td class="r" data-label="Cena/ks s DPH"><?= money($r['unit']) ?></td><td class="r" data-label="DPH"><?= $r['vat'] !== null ? rtrim(rtrim(number_format($r['vat'], 1), '0'), '.') . "\u{00A0}%" : '' ?></td><td class="r" data-label="Spolu s DPH"><b><?= money($r['total']) ?></b></td></tr><?php endforeach; ?>
  </tbody></table>
  <div class="totals">
    <div><table class="vat-t"><thead><tr><th>Sadzba DPH</th><th class="r">Základ</th><th class="r">DPH</th><th class="r">Spolu</th></tr></thead><tbody>
      <?php foreach ($inv['vat'] as $v): ?><tr><td><?= rtrim(rtrim(number_format($v['rate'], 1), '0'), '.') ?> %</td><td class="r"><?= money($v['base']) ?></td><td class="r"><?= money($v['vat']) ?></td><td class="r"><?= money($v['gross']) ?></td></tr><?php endforeach; ?></tbody></table>
      <p class="small muted" style="margin-top:14px">Forma úhrady: <?= $o['payment_method'] === 'cod' ? 'dobierka' : 'platba online (' . Pricing::methodName($o['payment_method']) . ')' ?><?php $iban = trim((string)setting('company_iban')); // vzorový (samé nuly) sa na faktúru netlačí
        if (preg_replace('/^SK|[\s0]/', '', $iban) !== ''): ?><br>IBAN: <?= e($iban) ?><?= setting('company_bank') && setting('company_bank') !== 'Banka, a.s.' ? ' · ' . e(setting('company_bank')) : '' ?><?php endif; ?><br>Variabilný symbol: <?= e($o['number']) ?></p></div>
    <div><div class="grand"><span><?= $o['payment_status'] === 'paid' ? 'Uhradené' : 'Na úhradu' ?></span><span><?= money($inv['total']) ?></span></div></div>
  </div>
  <div class="foot"><span>Ďakujeme za nákup v obchode Dromika.</span><span><?= e(setting('company_email')) ?> · <?= e(setting('company_phone')) ?></span></div>
</div></body></html>
