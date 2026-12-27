<?php
/**
 * Segmenty pre podniky – iba základný spotrebný tovar, ktorý prevádzka minie každý mesiac.
 * Sekcia: [nadpis, [slugy kategórií], regex v názve alebo null]. Ak sú zadané kategórie aj regex, musia platiť OBE.
 */
$TP   = ['Toaletný papier', ['papierova-hygiena'], 'toaletn'];
$UT   = ['Papierové utierky', ['papierova-hygiena'], 'utierk|uterák', 'kozmetick'];
$SERV = ['Servítky a vreckovky', ['papierova-hygiena'], 'servít|vreckov'];
$MYD  = ['Mydlo a dezinfekcia rúk', ['mydla', 'cistiace-prostriedky'], 'mydl|dezinfek'];
$RIAD = ['Saponát na riad', ['umyvanie-riadu'], 'riad|jar|fairy|pur|clin|frosch', 'umývačk|umyvack|úmyvačk|tablet|kapsul|kapsl|soľ|lešti|gél do|caps'];
$UMYV = ['Do umývačky riadu', ['umyvanie-riadu'], 'umývačk|umyvack|tablet|kapsul|finish|somat|soľ|lešti'];
$WC   = ['WC a kúpeľňa', ['cistiace-prostriedky'], 'wc|toalet|domestos|savo|harpic|kúpeľ|bref'];
$POV  = ['Čistenie povrchov a podláh', ['cistiace-prostriedky'], 'podlah|univerz|povrch|okn|sklo|mr\\. proper|cif|ajax|odmast|odmasť|kuchyn'];
$VREC = ['Vrecia na odpad', ['domace-potreby'], 'vrec|vreck'];
$POM  = ['Rukavice, hubky a handry', ['domace-potreby'], 'rukavic|hubk|handr|utierka|mikrovl|mop'];
$VON  = ['Osviežovače vzduchu', ['domace-potreby', 'cistiace-prostriedky'], 'osviež|osviez|air wick|glade|ambi pur|vôň'];
$PAP  = ['Kancelársky papier', ['papier'], null];
$PIS  = ['Perá a písacie potreby', ['pisacie-potreby'], 'pero|ceruz|zvýraz|popisov|fix'];
$ZAK  = ['Zakladače a obaly', ['zakladace-archivacia'], null];
$DROB = ['Drobné kancelárske potreby', ['drobne-potreby', 'zosity-bloky'], 'lepiac|spink|spon|bloč|blok|zošív|nožnic|batér|post-it|záložk'];
$PRAN = ['Pranie', ['pranie', 'avivaze'], null];
$VLH  = ['Vlhčené obrúsky', ['detska-hygiena', 'papierova-hygiena', 'intimna-kozmetika'], 'vlhčen'];
$INK  = ['Inkontinencia', ['inkontinencia'], null];
$TELO = ['Sprchovanie a starostlivosť o telo', ['sprchovanie', 'telova-kozmetika'], null];
$DET  = ['Detská hygiena', ['detska-hygiena'], null];
$PLI  = ['Plienky', ['plienky'], null];

return [
  'kaviarne' => ['Kaviarne a bistrá', 'drop', 'Čo kaviareň minie každý mesiac', 'Saponát, tablety do umývačky, utierky, servítky, mydlo a čistiace prostriedky pre kaviarne, cukrárne a bistrá.', [$RIAD, $UMYV, $UT, $SERV, $MYD, $TP, $POV, $WC, $VREC, $POM]],
  'restauracie' => ['Reštaurácie', 'spray', 'Spotrebný tovar pre kuchyňu aj sálu', 'Umývanie riadu, odmasťovače, utierky, servítky, hygiena rúk a vrecia na odpad pre reštaurácie a jedálne.', [$UMYV, $RIAD, $POV, $UT, $SERV, $MYD, $TP, $WC, $VREC, $POM]],
  'kancelarie' => ['Kancelárie a firmy', 'users', 'Čistá kancelária a všetko na písanie', 'Toaletný papier, utierky, mydlo, kuchynka a kancelárske potreby pre firmy, kancelárie a coworkingy.', [$TP, $UT, $MYD, $RIAD, $UMYV, $PAP, $PIS, $ZAK, $DROB, $WC, $VREC, $VON]],
  'skoly' => ['Základné a stredné školy', 'award', 'Hygiena pre žiakov a papier pre učiteľov', 'Toaletný papier, utierky, mydlo, čistiace prostriedky a kancelárske potreby pre školy.', [$TP, $UT, $MYD, $WC, $POV, $VREC, $PAP, $PIS, $DROB, $POM]],
  'skolky' => ['Škôlky a jasle', 'baby', 'Jemná hygiena pre najmenších', 'Vlhčené obrúsky, detská hygiena, plienky, papier, mydlo a čistiace prostriedky pre škôlky a jasle.', [$VLH, $DET, $PLI, $TP, $UT, $MYD, $WC, $POV, $PRAN, $VREC]],
  'vysoke-skoly' => ['Vysoké školy a internáty', 'award', 'Toalety, kuchynky a kancelárie fakúlt', 'Spotrebný tovar pre fakulty, internáty a študentské domovy: papier, hygiena, čistenie a kancelárske potreby.', [$TP, $UT, $MYD, $WC, $POV, $RIAD, $VREC, $PAP, $PIS, $DROB]],
  'domovy-dochodcov' => ['Domovy dôchodcov a sociálne služby', 'home', 'Starostlivosť o klientov každý deň', 'Inkontinenčné pomôcky, vlhčené obrúsky, hygiena tela, pranie a čistenie pre domovy dôchodcov a zariadenia sociálnych služieb.', [$INK, $VLH, $TELO, $MYD, $TP, $UT, $PRAN, $WC, $POV, $POM]],
  'ubytovanie' => ['Ubytovanie a penzióny', 'gift', 'Pripravená izba pre každého hosťa', 'Toaletný papier, mydlá, sprchové gély, pranie a čistiace prostriedky pre penzióny, hotely a apartmány.', [$TP, $MYD, $TELO, $PRAN, $WC, $POV, $UT, $VREC, $VON]],
];
