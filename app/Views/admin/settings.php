<div class="adm-head"><h1>Nastavenia obchodu</h1></div>
<form method="post" action="/admin/nastavenia"><?= csrf_field() ?>
<div class="two"><div>
  <div class="panel"><div class="p-h"><h3>Údaje predajcu (na faktúre)</h3></div><div class="p-b">
    <div class="field"><label>Obchodné meno</label><input class="input" name="company_name" value="<?= e($v['company_name']) ?>"></div>
    <div class="field"><label>Ulica a číslo</label><input class="input" name="company_street" value="<?= e($v['company_street']) ?>"></div>
    <div class="grid-2"><div class="field"><label>PSČ</label><input class="input" name="company_zip" value="<?= e($v['company_zip']) ?>"></div><div class="field"><label>Mesto</label><input class="input" name="company_city" value="<?= e($v['company_city']) ?>"></div></div>
    <div class="grid-3"><div class="field"><label>IČO</label><input class="input" name="company_ico" value="<?= e($v['company_ico']) ?>"></div><div class="field"><label>DIČ</label><input class="input" name="company_dic" value="<?= e($v['company_dic']) ?>"></div><div class="field"><label>IČ DPH</label><input class="input" name="company_icdph" value="<?= e($v['company_icdph']) ?>"></div></div>
    <div class="field"><label>Adresa prevádzky (ulica)</label><input class="input" name="shop_street" value="<?= e($v['shop_street']) ?>"></div><div class="grid-2"><div class="field"><label>PSČ prevádzky</label><input class="input" name="shop_zip" value="<?= e($v['shop_zip']) ?>"></div><div class="field"><label>Mesto prevádzky</label><input class="input" name="shop_city" value="<?= e($v['shop_city']) ?>"></div></div>
    <div class="field"><label>Zápis v registri</label><input class="input" name="company_register" value="<?= e($v['company_register']) ?>"></div>
    <div class="grid-2"><div class="field"><label>IBAN</label><input class="input" name="company_iban" value="<?= e($v['company_iban']) ?>"></div><div class="field"><label>Banka</label><input class="input" name="company_bank" value="<?= e($v['company_bank']) ?>"></div>
    <div class="grid-2"><div class="field"><label>Google Search Console – overovací kód</label><input class="input" name="gsc_verification" value="<?= e($v['gsc_verification']) ?>" placeholder="obsah z meta značky google-site-verification"></div><div class="field"><label>Bing Webmaster – overovací kód</label><input class="input" name="bing_verification" value="<?= e($v['bing_verification']) ?>"></div></div>
    <div class="grid-2"><div class="field"><label>Facebook (odkaz)</label><input class="input" name="social_facebook" value="<?= e($v['social_facebook']) ?>" placeholder="https://www.facebook.com/…"></div><div class="field"><label>Instagram (odkaz)</label><input class="input" name="social_instagram" value="<?= e($v['social_instagram']) ?>" placeholder="https://www.instagram.com/…"></div></div>
    <div class="field"><label>E-mail</label><input class="input" name="company_email" value="<?= e($v['company_email']) ?>"></div><div class="field"><label>Telefón</label><input class="input" name="company_phone" value="<?= e($v['company_phone']) ?>"></div></div>
    <div class="field"><label>E-mail, na ktorý chodia nové objednávky</label><input class="input" type="email" name="orders_email" value="<?= e($v['orders_email']) ?>"></div>
    <div class="field"><label>Otváracie hodiny zákazníckej podpory</label><input class="input" name="shop_open_hours" value="<?= e($v['shop_open_hours']) ?>"></div>
  </div></div></div>
<div>
  <div class="panel"><div class="p-h"><h3>Doprava a poplatky</h3></div><div class="p-b">
    <div class="field"><label>Kuriér (€)</label><input class="input" name="ship_courier" value="<?= e($v['ship_courier']) ?>"></div>
    <div class="field"><label>Kuriér – Žilinský kraj (€)</label><input class="input" name="ship_zilina" value="<?= e($v['ship_zilina']) ?>"></div>
    <div class="field"><label>Zásielkovňa (€)</label><input class="input" name="ship_packeta" value="<?= e($v['ship_packeta']) ?>"></div>
    <div class="field"><label>Zásielkovňa – API kľúč widgetu (výber výdajných miest)</label><input class="input" name="packeta_api_key" value="<?= e($v['packeta_api_key']) ?>" placeholder="client.packeta.com → Zákaznícka podpora"></div>
    <div class="field"><label>Zásielkovňa – API heslo (odosielanie zásielok z adminu)</label><input class="input" type="password" name="packeta_api_password" value="" autocomplete="new-password" placeholder="<?= $v['packeta_api_password'] !== '' ? 'uložené – nechajte prázdne, ak sa nemení' : 'client.packeta.com → Zákaznícka podpora' ?>"></div>
    <div class="grid-2"><div class="field"><label>Označenie odosielateľa v Packete</label><input class="input" name="packeta_sender" value="<?= e($v['packeta_sender']) ?>" placeholder="z Packety → Odosielatelia"></div>
    <div class="field"><label>Predvolená hmotnosť (kg)</label><input class="input" name="packeta_weight" value="<?= e($v['packeta_weight']) ?>"></div></div>
    <div class="field"><label>Mapy.cz – API kľúč (automatické dopĺňanie adries)</label><input class="input" name="mapy_api_key" value="<?= e($v['mapy_api_key']) ?>" placeholder="z developer.mapy.com"></div>
    <div class="field"><label>Dobierka – poplatok (€)</label><input class="input" name="cod_fee" value="<?= e($v['cod_fee']) ?>"></div>
    <div class="field"><label>Doprava zadarmo od (€)</label><input class="input" name="free_shipping_from" value="<?= e($v['free_shipping_from']) ?>"></div></div></div>
  <div class="panel"><div class="p-h"><h3>Vernostný program a faktúry</h3></div><div class="p-b">
    <div class="field"><label>Bodov za 1 € nákupu</label><input class="input" name="points_per_euro" value="<?= e($v['points_per_euro']) ?>"></div>
    <div class="field"><label>Uvítací bonus pri registrácii (body)</label><input class="input" name="welcome_points" value="<?= e($v['welcome_points']) ?>"></div>
    <div class="field"><label>Splatnosť faktúr (dni)</label><input class="input" name="invoice_due_days" value="<?= e($v['invoice_due_days']) ?>"></div>
    <div class="field"><label>Základná sadzba DPH (%) – doprava a poplatky</label><input class="input" name="default_vat" value="<?= e($v['default_vat']) ?>"></div></div></div>
  <button class="btn btn--block btn--lg" type="submit">Uložiť nastavenia</button>
</div></div></form>
