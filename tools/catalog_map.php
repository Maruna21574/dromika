<?php
/**
 * Stromová štruktúra kategórií Dromika + dopyty, ktorými scraper
 * vyhľadáva základný sortiment. Kľúče = slug kategórie.
 * Formát: slug => [názov, ikona, [podkategórie: slug => [názov, [dopyty...]]]]
 */
return [
  'cistenie-domacnosti' => ['Čistenie domácnosti', 'spray', [
    'pranie'              => ['Pranie', ['prací prášok', 'prací gél', 'kapsuly na pranie']],
    'avivaze'             => ['Aviváže', ['aviváž', 'parfum na bielizeň']],
    'umyvanie-riadu'      => ['Umývanie riadu', ['prostriedok na umývanie riadu', 'tablety do umývačky riadu']],
    'cistiace-prostriedky'=> ['Čistiace prostriedky', ['čistič kúpeľne', 'čistič kuchyne', 'čistič na okná', 'WC čistič']],
    'papierova-hygiena'   => ['Papierová hygiena', ['toaletný papier', 'papierové utierky', 'hygienické vreckovky']],
    'domace-potreby'      => ['Domáce potreby', ['vrecia na odpad', 'špongie na riad', 'rukavice na upratovanie']],
  ]],
  'starostlivost-o-telo' => ['Starostlivosť o telo', 'drop', [
    'sprchovanie'         => ['Sprchovanie a kúpeľ', ['sprchový gél', 'pena do kúpeľa']],
    'telova-kozmetika'    => ['Telová kozmetika', ['telové mlieko', 'krém na ruky']],
    'deodoranty'          => ['Deodoranty', ['dezodorant roll-on', 'dezodorant sprej']],
    'mydla'               => ['Mydlá', ['tekuté mydlo', 'tuhé mydlo']],
  ]],
  'vlasy' => ['Vlasy', 'comb', [
    'sampony'             => ['Šampóny', ['šampón na vlasy', 'suchý šampón']],
    'kondicionery'        => ['Kondicionéry a masky', ['kondicionér na vlasy', 'maska na vlasy']],
    'styling'             => ['Styling', ['lak na vlasy', 'stylingová pena']],
  ]],
  'plet' => ['Pleť', 'face', [
    'cistenie-plete'      => ['Čistenie pleti', ['pleťová čistiaca pena', 'micelárna voda']],
    'plet-kremy'          => ['Pleťové krémy', ['denný pleťový krém', 'nočný pleťový krém']],
    'plet-masky'          => ['Masky a séra', ['pleťová maska', 'pleťové sérum']],
  ]],
  'ustna-hygiena' => ['Ústna hygiena', 'tooth', [
    'zubne-pasty'         => ['Zubné pasty', ['zubná pasta']],
    'zubne-kefky'         => ['Zubné kefky', ['zubná kefka', 'medzizubné kefky']],
    'ustne-vody'          => ['Ústne vody', ['ústna voda']],
  ]],
  'holenie-a-muzi' => ['Holenie a muži', 'razor', [
    'holenie'             => ['Holenie', ['holiaci strojček', 'pena na holenie', 'gél na holenie']],
    'muzska-starostlivost'=> ['Pánska starostlivosť', ['pánsky sprchový gél', 'balzam po holení']],
  ]],
  'intimna-hygiena' => ['Intímna hygiena', 'heart', [
    'vlozky-tampony'      => ['Vložky a tampóny', ['hygienické vložky', 'tampóny']],
    'intimna-kozmetika'   => ['Intímna kozmetika', ['intímna umývacia emulzia', 'intímne obrúsky']],
    'inkontinencia'       => ['Inkontinencia', ['inkontinencia']],
  ]],
  'dieta' => ['Dieťa', 'baby', [
    'plienky'             => ['Plienky', ['plienky', 'plienkové nohavičky']],
    'detska-hygiena'      => ['Detská hygiena', ['vlhčené obrúsky', 'detský šampón']],
    'dojcenske-potreby'   => ['Dojčenské potreby', ['dojčenská fľaša']],
  ]],
  'kancelaria' => ['Kancelária', 'edit', [
    'papier'               => ['Papier', ['xerografický papier']],
    'zosity-bloky'         => ['Zošity a bloky', ['blok']],
    'pisacie-potreby'      => ['Písacie potreby', ['pero']],
    'zakladace-archivacia' => ['Zakladače a archivácia', ['zakladač']],
    'drobne-potreby'       => ['Drobné kancelárske potreby', ['zošívačka']],
    'skolske-potreby'      => ['Školské a výtvarné potreby', ['pastelky']],
  ]],
];
