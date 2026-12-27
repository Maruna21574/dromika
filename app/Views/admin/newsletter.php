<?php $id = (int)$n['id']; $draft = $n['status'] === 'draft'; $sel = Newsletter::ids($n['product_ids']); $selU = Newsletter::emails($n['user_ids']); ?>
<div class="adm-head"><div><a class="small" href="/admin/newsletter">← Newsletter</a><h1><?= $id ? e($n['subject']) : 'Nový e-mail' ?></h1></div>
  <?php if ($id): ?><div class="acts"><a class="btn btn--sm btn--ghost" target="_blank" href="/admin/newsletter/<?= $id ?>/nahlad"><?= icon('eye', 16) ?> Náhľad</a>
    <form method="post" action="/admin/newsletter/<?= $id ?>"><?= csrf_field() ?><button class="btn btn--sm btn--ghost" name="action" value="copy">Vytvoriť kópiu</button></form></div><?php endif; ?></div>

<?php if (!$draft): ?>
<div class="panel"><div class="p-h"><h3>Odosielanie</h3></div><div class="p-b">
  <p id="nl-state" style="font-size:1.1rem">Odoslané <b><?= (int)$stats['sent'] ?></b> z <?= (int)$stats['total'] ?><?= $stats['failed'] ? ' · zlyhalo ' . (int)$stats['failed'] : '' ?></p>
  <?php if ($n['status'] === 'sending'): ?><p class="muted">Nechajte túto stránku otvorenú, kým sa odosielanie nedokončí. Ak ju zavriete, po opätovnom otvorení bude pokračovať.</p>
  <script>(async () => { const el = document.getElementById('nl-state');
    while (true) {
      const r = await fetch('/admin/newsletter/<?= $id ?>/davka', { method: 'POST', headers: { 'X-CSRF-Token': window.DR.csrf, 'X-Requested-With': 'fetch' } });
      if (!r.ok) { el.textContent = 'Odosielanie sa prerušilo. Obnovte stránku.'; return; }
      const s = await r.json(); el.textContent = 'Odoslané ' + s.sent + ' z ' + s.total + (s.failed ? ' · zlyhalo ' + s.failed : '');
      if (!s.queued) { el.textContent += ' – hotovo.'; return; }
      await new Promise(ok => setTimeout(ok, 3000));
    } })();</script><?php endif; ?>
</div></div>
<?php else: ?>
<form method="post" action="/admin/newsletter/<?= $id ?>" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="two"><div>
  <div class="panel"><div class="p-h"><h3>Obsah</h3></div><div class="p-b">
    <div class="field"><label>Predmet e-mailu</label><input class="input" name="subject" value="<?= e($n['subject']) ?>" maxlength="190" required placeholder="napr. Víkendové zľavy na pranie až −30 %"></div>
    <div class="field"><label>Veľký nadpis v e-maile</label><input class="input" name="headline" value="<?= e($n['headline']) ?>" maxlength="190"></div>
    <div class="field"><label>Text</label><textarea class="input" name="body" rows="5" style="height:auto"><?= e($n['body']) ?></textarea></div>
    <div class="field"><label>Grafika / banner (JPG alebo PNG, na šírku, do 3 MB)</label><input type="file" name="banner" accept="image/jpeg,image/png">
      <?php if ($n['banner'] !== ''): ?><img src="/uploads/newsletter/<?= e($n['banner']) ?>" alt="" style="max-width:100%;margin-top:10px;border-radius:12px"><label class="check"><input type="checkbox" name="remove_banner" value="1"> <span>Odstrániť banner</span></label><?php endif; ?></div>
    <div class="grid-2"><div class="field"><label>Text tlačidla (nepovinné)</label><input class="input" name="button_text" value="<?= e($n['button_text']) ?>" placeholder="Pozrieť všetky zľavy"></div>
    <div class="field"><label>Odkaz tlačidla</label><input class="input" name="button_url" value="<?= e($n['button_url']) ?>" placeholder="<?= e(abs_url('/produkty')) ?>"></div></div>
  </div></div>
  <div class="panel"><div class="p-h"><h3>Produkty v ponuke (najviac 12)</h3></div><div class="p-b">
    <?php if ($products): ?><input class="input" type="search" data-filter="#nl-prod" placeholder="Hľadať v zľavnených a vybraných…" style="margin-bottom:10px">
    <div id="nl-prod" style="max-height:280px;overflow:auto"><?php foreach ($products as $p): ?><label class="check" style="margin-bottom:6px"><input type="checkbox" name="products[]" value="<?= (int)$p['id'] ?>" <?= in_array((int)$p['id'], $sel, true) ? 'checked' : '' ?>> <span><?= e($p['name']) ?> — <b><?= money($p['price']) ?></b><?= (float)$p['old_price'] > (float)$p['price'] ? ' <s class="muted">' . money($p['old_price']) . '</s>' : '' ?></span></label><?php endforeach; ?></div>
    <?php else: ?><p class="muted">Zatiaľ nemáte žiadny zľavnený produkt (pôvodná cena vyššia ako predajná). Produkty pridajte cez EAN nižšie.</p><?php endif; ?>
    <div class="field" style="margin-top:12px"><label>Pridať ďalšie produkty podľa EAN (oddeľte čiarkou alebo novým riadkom)</label><textarea class="input" name="eans" rows="2" style="height:auto"></textarea></div>
  </div></div>
</div><div>
  <div class="panel"><div class="p-h"><h3>Komu</h3></div><div class="p-b">
    <label class="check"><input type="radio" name="audience" value="all" <?= $n['audience'] === 'all' ? 'checked' : '' ?>> <span>Všetkým so súhlasom (<?= count($customers) ?>)</span></label>
    <label class="check" style="margin:8px 0 12px"><input type="radio" name="audience" value="selected" <?= $n['audience'] === 'selected' ? 'checked' : '' ?>> <span>Iba vybraným:</span></label>
    <input class="input" type="search" data-filter="#nl-users" placeholder="Hľadať zákazníka…" style="margin-bottom:10px">
    <div id="nl-users" style="max-height:240px;overflow:auto"><?php foreach ($customers as $c): ?><label class="check" style="margin-bottom:6px"><input type="checkbox" name="users[]" value="<?= e($c['email']) ?>" <?= in_array(mb_strtolower($c['email']), $selU, true) ? 'checked' : '' ?>> <span><?= e(trim($c['first_name'] . ' ' . $c['last_name'])) ?> <small class="muted"><?= e($c['email']) ?></small></span></label><?php endforeach; ?></div>
  </div></div>
  <div class="panel"><div class="p-h"><h3>Skúška a odoslanie</h3></div><div class="p-b">
    <button class="btn btn--block btn--ghost" name="action" value="save" style="margin-bottom:16px">Uložiť koncept</button>
    <div class="field"><label>Skúšobný e-mail</label><input class="input" type="email" name="test_email" value="<?= e(setting('company_email')) ?>"></div>
    <button class="btn btn--block btn--ghost" name="action" value="test" style="margin-bottom:16px">Poslať skúšku</button>
    <button class="btn btn--block btn--accent btn--lg" name="action" value="send" onclick="return confirm('Naozaj odoslať e-mail zákazníkom? Nedá sa to vrátiť.')"><?= icon('mail', 18) ?> Odoslať zákazníkom</button>
  </div></div>
</div></div></form>
<script>document.querySelectorAll('[data-filter]').forEach(i => i.addEventListener('input', () => { const q = i.value.toLowerCase(); document.querySelectorAll(i.dataset.filter + ' label').forEach(l => l.style.display = l.textContent.toLowerCase().includes(q) ? '' : 'none'); }));</script>
<?php endif; ?>
