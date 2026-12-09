<div class="container page">
  <nav class="breadcrumbs"><a href="/">Domov</a> <?= icon('chevron-right') ?><span>Nákupný zoznam</span></nav>
  <div class="wl-head"><div><h1>Nákupný zoznam</h1><p class="muted">Produkty, ktoré ste si uložili na neskôr. Zoznam sa pamätá v tomto zariadení.</p></div><button class="btn btn--ghost btn--sm" type="button" id="wl-clear" hidden>Vyprázdniť zoznam</button></div>
  <div class="products products--3" id="wl-grid" aria-live="polite"></div>
  <div class="wl-empty" id="wl-empty" hidden>
    <span><?= icon('heart', 34) ?></span><h2>Váš zoznam je zatiaľ prázdny</h2>
    <p>Kliknite na srdiečko pri produkte a nájdete ho tu. Hodí sa na pravidelné nákupy aj na porovnanie.</p>
    <a class="btn btn--lg" href="/produkty">Prejsť do obchodu <?= icon('arrow-right', 18) ?></a>
  </div>
</div>
