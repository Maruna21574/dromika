<?php $roots = array_values($tree); $icons = ['spray','drop','comb','face','tooth','razor','heart','baby','box','leaf','sparkle']; ?>
<div class="adm-head"><h1>Kategórie</h1></div>
<div class="two">
<div class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Kategória</th><th>Poradie</th><th class="num">Produkty</th><th></th></tr></thead><tbody>
<?php foreach ($tree as $c): foreach ([$c] + array_map(fn($x) => $x + ['child' => 1], $c['children']) as $i => $row): $child = !empty($row['child']); ?>
  <tr><td style="<?= $child ? 'padding-left:38px' : 'font-weight:700' ?>"><?= e($row['name']) ?> <?= $row['is_active'] ? '' : '<span class="badge">skrytá</span>' ?><br><small class="muted"><?= e($row['slug']) ?></small></td><td><?= (int)$row['sort_order'] ?></td><td class="num"><?= (int)$row['cnt'] ?></td>
  <td class="num"><button class="btn btn--ghost btn--sm" type="button" data-edit-cat='<?= e(json_encode(['id' => $row['id'], 'name' => $row['name'], 'parent_id' => $row['parent_id'], 'sort_order' => $row['sort_order'], 'icon' => $row['icon'], 'is_active' => $row['is_active']])) ?>'><?= icon('edit', 15) ?></button></td></tr>
<?php endforeach; endforeach; ?></tbody></table></div></div>
<div class="panel" style="position:sticky;top:20px"><div class="p-h"><h3 id="cat-form-title">Nová kategória</h3></div><div class="p-b">
  <form method="post" id="cat-form"><?= csrf_field() ?><input type="hidden" name="id" value="0">
    <div class="field"><label>Názov</label><input class="input" name="name" required></div>
    <div class="field"><label>Nadradená kategória</label><select class="input" name="parent_id"><option value="">— hlavná kategória —</option><?php foreach ($roots as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
    <div class="grid-2"><div class="field"><label>Poradie</label><input class="input" type="number" name="sort_order" value="0"></div><div class="field"><label>Ikona</label><select class="input" name="icon"><option value="">—</option><?php foreach ($icons as $i): ?><option><?= $i ?></option><?php endforeach; ?></select></div></div>
    <label class="switch"><input type="checkbox" name="is_active" value="1" checked> Aktívna</label>
    <button class="btn btn--block" type="submit">Uložiť</button>
    <button class="btn btn--ghost btn--block" type="button" id="cat-reset" style="margin-top:8px" hidden>Zrušiť úpravu</button>
  </form>
  <form method="post" id="cat-delete" hidden onsubmit="return confirm('Naozaj odstrániť kategóriu?')"><?= csrf_field() ?><input type="hidden" name="id"><input type="hidden" name="action" value="delete"><button class="btn btn--danger btn--sm" style="margin-top:12px">Odstrániť</button></form>
</div></div></div>
