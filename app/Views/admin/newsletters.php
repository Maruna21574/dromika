<div class="adm-head"><h1>Newsletter</h1><div class="acts"><a class="btn btn--sm btn--accent" href="/admin/newsletter/0"><?= icon('mail', 16) ?> Nový e-mail</a></div></div>
<div class="panel"><div class="p-b"><p>Súhlas so zasielaním noviniek má <b><?= (int)$subscribers ?></b> ľudí (účty aj nákupy bez účtu). Len im sa dá newsletter poslať.</p></div></div>
<div class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Predmet</th><th>Stav</th><th class="num">Odoslané</th><th>Vytvorený</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><a href="/admin/newsletter/<?= (int)$r['id'] ?>"><b><?= e($r['subject']) ?></b></a></td><td><?= ['draft' => 'Koncept', 'sending' => 'Odosiela sa', 'sent' => 'Odoslaný'][$r['status']] ?? e($r['status']) ?></td><td class="num"><?= (int)$r['sent_n'] ?></td><td><?= dt($r['created_at']) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="4" class="muted">Zatiaľ žiadny e-mail.</td></tr><?php endif; ?>
</tbody></table></div></div>
