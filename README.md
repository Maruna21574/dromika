# Dromika – e-shop s drogériou

PHP 8.1+ · MySQL/MariaDB · SCSS · vanilla JS · bez frameworku (beží na zdieľanom hostingu, napr. Websupport).

## Štruktúra

| Priečinok | Obsah |
|---|---|
| `index.php`, `.htaccess` | front controller + pravidlá Apache |
| `app/Core` | DB, router, košík, ceny, vernostný program, objednávky, GoPay, Stripe, e-maily |
| `app/Controllers`, `app/Views` | logika a šablóny (obchod, košík, pokladňa, účet, admin) |
| `assets/scss` → `assets/css/app.css` | štýly (skompilovaný CSS je súčasťou projektu) |
| `assets/js` | `app.js` (obchod), `admin.js` |
| `config/config.php` | **prístupy (DB, GoPay)** – nikdy nezverejňujte |
| `database/schema.sql` | schéma databázy |
| `tools/` | `install.php` (inštalácia), `scrape_dm.php` (import základného sortimentu), `catalog_map.php` |
| `uploads/products` | obrázky produktov |

## Lokálny vývoj (Laragon)

```bash
php tools/install.php --fresh --demo --admin=admin@dromika.sk --password=Admin1234!
php -S localhost:8080 -t . index.php       # alebo Laragon virtual host
sass assets/scss/main.scss assets/css/app.css --no-source-map --style=compressed
```

Demo účty (len lokálne): `admin@dromika.sk / Admin1234!`, zákazník `demo@dromika.sk / Demo1234!`.
V režime `env = dev` bez zapnutej platobnej brány sa pri opakovanej platbe zobrazí simulovaná platobná brána.

## Nasadenie na Websupport

1. V administrácii hostingu vytvorte databázu (MySQL) a poznačte si host, názov, používateľa a heslo.
2. Do phpMyAdmin importujte `database/dromika_dump.sql` (schéma + kategórie + produkty + odmeny + admin účet).
   *Ak SQL dump nemáte, spustite `php tools/install.php` cez SSH.*
3. Skopírujte `config/config.sample.php` → `config/config.php` a vyplňte: `env => 'production'`, `base_url => 'https://www.dromika.sk'`, údaje databázy (prípadne GoPay).
4. Nahrajte **celý obsah projektu** do priečinka `web/` (FTP/SFTP). Nahrávať netreba: `storage/cache`, `storage/logs/*`, `*.png` s logami z koreňa, `database/products.json`.
5. V `.htaccess` odkomentujte presmerovanie na HTTPS. Zapnite PHP 8.1+ (v nastaveniach hostingu) a SSL certifikát.
6. **Ihneď po prvom prihlásení zmeňte heslo admina** (Profil) a v *Admin → Nastavenia* vyplňte skutočné firemné údaje (IČO, DIČ, IČ DPH, IBAN) – použijú sa na faktúrach.
7. Priečinky `uploads/products` a `storage/logs` musia byť zapisovateľné (chmod 775).

## Online platby

GoPay aj Stripe sa zapínajú a vypínajú v *Admin → Nastavenia → Online platby*. Dobierka je dostupná vždy.

### GoPay

1. Zmluva a prístupy: <https://www.gopay.com> → *GoID*, *Client ID*, *Client Secret* (najprv sandbox).
2. V `config/config.php`:
   ```php
   'gopay' => ['sandbox' => true, 'goid' => '...', 'client_id' => '...', 'client_secret' => '...'],
   ```
3. Platba sa vytvára cez REST API (`app/Core/GoPay.php`); po návrate zákazníka a cez notifikáciu (`/platba/notifikacia`) sa **stav vždy overuje priamo v GoPay**, nie podľa údajov v URL.
4. Po otestovaní v sandboxe nastavte `'sandbox' => false` a ostré údaje. Notifikačná URL musí byť verejne dostupná (HTTPS).

### Stripe

Platí sa na vlastnej stránke obchodu (`/platba/karta/{číslo}`, Stripe Payment a Express Checkout Element), zákazník neodchádza na web Stripe.

1. V Stripe Dashboarde skopírujte *Publishable key* a *Secret key* (najprv `pk_test_…`, `sk_test_…`) do *Admin → Nastavenia* a zapnite Stripe.
2. V *Developers → Webhooks* pridajte endpoint `https://www.dromika.sk/platba/stripe-webhook` s udalosťami uvedenými v admine a *Signing secret* (`whsec_…`) vložte do nastavení. Test a ostrý režim majú vlastné webhooky aj kľúče.
3. Platobné metódy (karty, Apple Pay, Google Pay) sa zapínajú v Stripe Dashboarde → *Payment methods*. Pre Apple Pay treba v *Settings → Payment method domains* pridať `dromika.sk` aj `www.dromika.sk`.
4. S testovacím kľúčom vidí Stripe na ostrom webe iba prihlásený admin (testovacia karta `4242 4242 4242 4242`).

## Vernostný program

- Body: `Nastavenia → Bodov za 1 € nákupu` (predvolene 1 bod = 1 €).
- Body sa pripíšu po **úhrade** objednávky (pri dobierke po stave „Dokončená“). Pri zrušení sa odpočítajú a poukaz sa vráti.
- Odmeny (zľava v €/%, doprava zdarma, darčekový produkt) spravujete v *Admin → Vernostné odmeny*. Zákazník ich vymení za poukaz v účte a uplatní v pokladni.

## Produkty a EAN

- Každý produkt má **unikátny EAN** (kontrolná číslica sa overuje). Pri ručnom pridávaní to hlída formulár aj server.
- Import základného sortimentu: `php tools/scrape_dm.php --per=9` a potom `php tools/install.php`.
  Scraper je zdvorilý (pauzy, cache). **Texty a fotografie sú majetkom dm drogerie markt** – pred ostrou prevádzkou ich nahraďte vlastnými alebo získajte súhlas.

## Bezpečnosť (čo je implementované)

PDO prepared statements, `password_hash`, CSRF tokeny na všetkých POST, obmedzenie pokusov o prihlásenie, regenerácia session, `HttpOnly`/`SameSite` cookies, `.htaccess` blokuje `app/`, `config/`, `database/`, `tools/`, `storage/`, zákaz spúšťania PHP v `uploads/`, overenie typu obrázkov.
