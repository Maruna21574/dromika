<?php
$ppe = (float)setting('points_per_euro');
$welcome = (int)setting('welcome_points', 0);
$pts = $me ? (int)$me['points'] : 0;
$icons = ['fixed' => 'tag', 'percent' => 'award', 'free_shipping' => 'truck', 'free_product' => 'gift'];
$ship = Pricing::shippingPrice('courier');
// hodnota odmeny v € (orientačne) a návratnosť v % z nákupu
$worth = function (array $r) use ($ship) {
    return match ($r['type']) { 'fixed' => (float)$r['value'], 'free_shipping' => $ship, default => 0.0 };
};
$best = 0.0; $bestR = null;
foreach ($rewards as $r) { $w = $worth($r); if ($w > 0 && $r['points_cost'] > 0 && $w / $r['points_cost'] > $best) { $best = $w / $r['points_cost']; $bestR = $r; } }
$backPct = $ppe > 0 ? round($best / max($ppe, .0001) * 100, 1) : 0; // koľko % z nákupu sa vráti (1 € = $ppe bodov)
$next = null; foreach ($rewards as $r) if ($r['points_cost'] > $pts) { $next = $r; break; }
$maxCost = $rewards ? max(array_column($rewards, 'points_cost')) : 1;
?>
<div class="container lp">
  <nav class="breadcrumbs"><a href="/">Domov</a> <?= icon('chevron-right') ?><span>Vernostný program</span></nav>

  <section class="lp-hero">
    <div class="lp-copy">
      <span class="kicker">Vernostný program Dromika</span>
      <h1>1 € = <em><?= $ppe == 1.0 ? '1 bod' : e(rtrim(rtrim(number_format($ppe, 2, ',', ''), '0'), ',')) . ' b.' ?>.</em><br>Každý nákup sa vám vráti.</h1>
      <p>Nakupujte ako doteraz. Za každé euro získate body a vymeníte ich za zľavy, dopravu zadarmo alebo darček. Bez poplatkov a bez zbytočných podmienok.</p>
      <div class="lp-cta">
        <a class="btn btn--light btn--lg" href="<?= $me ? '/ucet/body' : '/registracia' ?>"><?= $me ? 'Moje body a odmeny' : 'Vytvoriť účet' . ($welcome ? ' a získať ' . $welcome . ' bodov' : '') ?> <?= icon('arrow-right', 18) ?></a>
        <a class="btn btn--lg btn--ghost" style="color:#fff;border-color:rgba(255,255,255,.35)" href="#odmeny">Pozrieť odmeny</a>
      </div>
    </div>
    <div class="lp-card">
      <?php if ($me): ?>
        <small>Váš zostatok</small>
        <div class="big"><?= num($pts) ?> <span>bodov</span></div>
        <?php if ($next): $pct = min(100, round($pts / $next['points_cost'] * 100)); ?>
          <div class="bar"><i style="width:<?= $pct ?>%"></i></div>
          <p>Do odmeny <b><?= e($next['name']) ?></b> vám chýba <b><?= num($next['points_cost'] - $pts) ?> bodov</b>.</p>
        <?php else: ?><p>Máte dosť bodov na všetky odmeny. <a href="/ucet/body">Uplatniť odmenu</a></p><?php endif; ?>
      <?php else: ?>
        <small>Pre nových zákazníkov</small>
        <div class="big"><?= $welcome ? '+' . num($welcome) : '0 €' ?> <span><?= $welcome ? 'bodov na úvod' : 'poplatok za členstvo' ?></span></div>
        <p><?= $welcome ? 'Uvítací bonus pripíšeme hneď po registrácii – ešte pred prvým nákupom.' : 'Zapojiť sa môžete jednoducho vytvorením účtu.' ?></p>
        <a class="btn btn--sm" href="/registracia">Registrovať sa zadarmo</a>
      <?php endif; ?>
    </div>
  </section>

  <section class="section">
    <div class="sec-head"><div><h2>Ako to <em class="serif">funguje</em></h2><p>Štyri kroky, žiadne zložitosti.</p></div></div>
    <div class="lp-steps">
      <div><i>1</i><b>Vytvorte si účet</b><span>Trvá minútu a je zadarmo.<?= $welcome ? ' Dostanete ' . $welcome . ' bodov na úvod.' : '' ?></span></div>
      <div><i>2</i><b>Nakupujte</b><span>Za každé 1 € z hodnoty tovaru získate <?= e(rtrim(rtrim(number_format($ppe, 2, ',', ''), '0'), ',')) ?> bod.</span></div>
      <div><i>3</i><b>Body sa pripíšu</b><span>Po úhrade objednávky (pri dobierke po prevzatí). Stav vidíte v účte.</span></div>
      <div><i>4</i><b>Uplatnite odmenu</b><span>Vymeňte body za poukaz a použite ho v pokladni pri ďalšom nákupe.</span></div>
    </div>
  </section>

  <section class="section" id="odmeny">
    <div class="sec-head"><div><h2>Čo môžete <em class="serif">získať</em></h2><p>Čím viac bodov, tým väčšia odmena<?= $bestR && $backPct > 0 ? ' – najvýhodnejšia odmena vám vráti až ' . e(rtrim(rtrim(number_format($backPct, 1, ',', ''), '0'), ',')) . ' % z nákupu' : '' ?>.</p></div></div>
    <div class="lp-rewards">
      <?php foreach ($rewards as $r): $w = $worth($r); $can = $me && $pts >= $r['points_cost']; $pct = $me ? min(100, round($pts / max(1, $r['points_cost']) * 100)) : 0; ?>
        <article class="rw<?= $can ? ' can' : '' ?>">
          <span class="rw-ic"><?= icon($icons[$r['type']] ?? 'gift', 26) ?></span>
          <div class="rw-cost"><b><?= num($r['points_cost']) ?></b> bodov</div>
          <h3><?= e($r['name']) ?></h3>
          <p><?= e(Loyalty::describe($r)) ?></p>
          <?php if ($w > 0): ?><span class="rw-val">Hodnota <?= money($w) ?><?= $ppe > 0 ? ' · ' . e(rtrim(rtrim(number_format($w / ($r['points_cost'] / $ppe) * 100, 1, ',', ''), '0'), ',')) . ' % späť' : '' ?></span><?php endif; ?>
          <?php if ($me): ?>
            <div class="bar"><i style="width:<?= $pct ?>%"></i></div>
            <?php if ($can): ?><a class="btn btn--sm btn--block" href="/ucet/body">Uplatniť odmenu</a><?php else: ?><small>Chýba <?= num($r['points_cost'] - $pts) ?> bodov</small><?php endif; ?>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="section">
    <div class="lp-calc" data-ppe="<?= e((string)$ppe) ?>" data-welcome="<?= (int)$welcome ?>" data-rewards='<?= e(json_encode(array_map(fn($r) => ['n' => $r['name'], 'c' => (int)$r['points_cost']], $rewards), JSON_UNESCAPED_UNICODE)) ?>'>
      <div>
        <span class="kicker">Kalkulačka</span>
        <h2>Koľko by ste za rok získali?</h2>
        <p>Posuňte posuvník podľa toho, koľko mesačne zvyčajne nakupujete.</p>
        <label>Mesačný nákup: <b id="calc-m">40 €</b></label>
        <input type="range" id="calc-r" min="10" max="300" step="5" value="40">
      </div>
      <div class="lp-res">
        <div><small>Body za rok</small><b id="calc-p">0</b></div>
        <div><small>Prvá odmena za</small><b id="calc-t">–</b></div>
        <div class="wide"><small>Odmena, ktorú dosiahnete</small><b id="calc-n">–</b></div>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="lp-faq">
      <h2>Časté <em class="serif">otázky</em></h2>
      <details><summary>Kedy sa body pripíšu?<?= icon('plus', 20) ?></summary><p>Po úhrade objednávky. Pri platbe online hneď po potvrdení platby, pri dobierke po prevzatí zásielky. Body vidíte v účte v sekcii Body a odmeny.</p></details>
      <details><summary>Za čo získam body?<?= icon('plus', 20) ?></summary><p>Za hodnotu tovaru v objednávke, po odpočítaní zľavy. Doprava a poplatky sa do bodov nerátajú. Registrovaný zákazník môže nakupovať aj na firmu.</p></details>
      <details><summary>Ako uplatním odmenu?<?= icon('plus', 20) ?></summary><p>V účte v sekcii Body a odmeny vymeníte body za poukaz. Poukaz potom vyberiete v pokladni pri ďalšej objednávke a zľava sa započíta automaticky.</p></details>
      <details><summary>Čo sa stane s bodmi pri zrušení objednávky?<?= icon('plus', 20) ?></summary><p>Pripísané body sa odpočítajú a použitý poukaz sa vám vráti, aby ste ho mohli využiť pri inom nákupe.</p></details>
      <details><summary>Dajú sa body vyplatiť?<?= icon('plus', 20) ?></summary><p>Nie. Body nie sú peňažný nárok, dajú sa len vymeniť za odmeny z ponuky.</p></details>
    </div>
  </section>

  <section class="lp-end">
    <div><h2><?= $me ? 'Vaše body vás čakajú.' : 'Začnite zbierať ešte dnes.' ?></h2><p><?= $me ? 'Pozrite si zostatok a uplatnite odmenu.' : 'Registrácia je zadarmo' . ($welcome ? ' a hneď získate ' . $welcome . ' bodov.' : '.') ?></p></div>
    <a class="btn btn--light btn--lg" href="<?= $me ? '/ucet/body' : '/registracia' ?>"><?= $me ? 'Moje body' : 'Vytvoriť účet' ?> <?= icon('arrow-right', 18) ?></a>
  </section>
</div>
<script>
(() => {
  const c = document.querySelector('.lp-calc'); if (!c) return;
  const ppe = parseFloat(c.dataset.ppe) || 1, welcome = parseInt(c.dataset.welcome) || 0, rw = JSON.parse(c.dataset.rewards || '[]');
  const r = document.getElementById('calc-r'), m = document.getElementById('calc-m'), p = document.getElementById('calc-p'), t = document.getElementById('calc-t'), n = document.getElementById('calc-n');
  const fmt = x => new Intl.NumberFormat('sk-SK').format(Math.round(x));
  const upd = () => {
    const mon = +r.value, year = mon * 12 * ppe + welcome;
    m.textContent = fmt(mon) + ' €'; p.textContent = fmt(year);
    const first = rw[0];
    t.textContent = first ? (mon * ppe + welcome >= first.c ? 'hneď' : Math.ceil((first.c - welcome) / (mon * ppe)) + ' mes.') : '–';
    let best = null; rw.forEach(x => { if (year >= x.c) best = x; });
    n.textContent = best ? best.n : 'Zbierajte ďalej';
  };
  r.addEventListener('input', upd); upd();
})();
</script>
