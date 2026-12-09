<?php
/**
 * Segmenty pre podniky. Každý segment má sekcie; produkty sa vyberajú podľa slugov kategórií a/alebo kľúčových slov v názve.
 * Formát sekcie: [nadpis, [slugy kategórií], regex v názve (voliteľné)]
 */
return [
  'kancelarie' => ['Kancelárie', 'users', 'Čistá a upravená kancelária bez starostí', 'Toaletný papier, utierky, mydlá a čistiace prostriedky pre kancelárie, coworkingy a administratívne budovy.', [
    ['Papier a utierky', ['papierova-hygiena'], null],
    ['Hygiena rúk', ['mydla'], 'dezinfek'],
    ['Čistenie priestorov', ['cistiace-prostriedky'], null],
    ['Kuchynka a riad', ['umyvanie-riadu', 'domace-potreby'], null]]],
  'kaviarne' => ['Kaviarne', 'drop', 'Všetko pre prevádzku, kde záleží na detailoch', 'Umývanie riadu, utierky, čistiace prostriedky a hygiena rúk pre kaviarne, cukrárne a bistrá.', [
    ['Umývanie riadu', ['umyvanie-riadu'], null],
    ['Utierky a papier', ['papierova-hygiena'], null],
    ['Čistenie a dezinfekcia', ['cistiace-prostriedky'], 'dezinfek'],
    ['Hygiena rúk', ['mydla'], null],
    ['Pomôcky', ['domace-potreby'], 'hubk|rukavic|handr']]],
  'restauracie' => ['Reštaurácie', 'spray', 'Hygiena kuchyne aj sály na jednom mieste', 'Odmasťovače, prostriedky na riad, utierky a hygiena pre reštaurácie, jedálne a stravovacie zariadenia.', [
    ['Umývanie riadu a umývačky', ['umyvanie-riadu'], null],
    ['Čistiace prostriedky', ['cistiace-prostriedky'], null],
    ['Papier a utierky', ['papierova-hygiena'], null],
    ['Hygiena rúk', ['mydla'], null],
    ['Pomôcky a rukavice', ['domace-potreby'], null]]],
  'kina' => ['Kiná a kultúrne zariadenia', 'star', 'Čisté sály, toalety a vstupné priestory', 'Prostriedky pre kiná, divadlá a kultúrne domy: toalety, podlahy, osviežovače a hygiena návštevníkov.', [
    ['Toalety a papier', ['papierova-hygiena'], null],
    ['Hygiena rúk', ['mydla'], null],
    ['Čistenie podláh a povrchov', ['cistiace-prostriedky'], null],
    ['Osviežovače a vône', ['domace-potreby'], 'osvie|vzduch|sviec']]],
  'skoly' => ['Školy', 'award', 'Bezpečná hygiena pre žiakov aj personál', 'Mydlá, papier a čistiace prostriedky pre základné a stredné školy, jedálne a telocvične.', [
    ['Hygiena rúk', ['mydla'], null],
    ['Papier a utierky', ['papierova-hygiena'], null],
    ['Čistenie tried a chodieb', ['cistiace-prostriedky'], null],
    ['Šatne a telocvičňa', ['deodoranty', 'sprchovanie'], null]]],
  'skolky' => ['Škôlky a jasle', 'baby', 'Jemné a bezpečné pre najmenších', 'Vlhčené obrúsky, detská hygiena, jemné mydlá a čistiace prostriedky pre škôlky a detské skupiny.', [
    ['Detská hygiena', ['detska-hygiena', 'plienky'], null],
    ['Mydlá a umývanie rúk', ['mydla'], null],
    ['Papier a utierky', ['papierova-hygiena'], null],
    ['Čistenie a pranie', ['cistiace-prostriedky', 'pranie', 'avivaze'], null]]],
  'detske-domovy' => ['Detské domovy a sociálne služby', 'home', 'Pranie a hygiena pre veľké domácnosti', 'Veľké balenia pracích prostriedkov, hygieny a starostlivosti o telo pre detské domovy a zariadenia sociálnych služieb.', [
    ['Pranie a aviváže', ['pranie', 'avivaze'], null],
    ['Starostlivosť o telo', ['sprchovanie', 'mydla', 'sampony', 'deodoranty'], null],
    ['Detská hygiena', ['detska-hygiena', 'plienky'], null],
    ['Čistenie a papier', ['cistiace-prostriedky', 'papierova-hygiena'], null]]],
  'ubytovanie' => ['Ubytovanie a wellness', 'gift', 'Komfort pre hostí od prvej minúty', 'Sprchové gély, šampóny, mydlá, pranie a papier pre hotely, penzióny, apartmány a wellness.', [
    ['Kúpeľňa hostí', ['sprchovanie', 'sampony', 'mydla'], null],
    ['Pranie bielizne', ['pranie', 'avivaze'], null],
    ['Papier a hygiena', ['papierova-hygiena'], null],
    ['Čistenie izieb', ['cistiace-prostriedky'], null]]],
];
