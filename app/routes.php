<?php
/** @var Router $r */
// Obchod
$r->get('/', [ShopController::class, 'home']);
$r->get('/produkty', [ShopController::class, 'listing']);
$r->get('/kategoria/{slug}', [ShopController::class, 'listing']);
$r->get('/nakupny-zoznam', [ShopController::class, 'wishlist']);
$r->get('/api/zoznam', [ShopController::class, 'wishlistApi']);
$r->get('/produkt/{slug}', [ShopController::class, 'product']);
$r->get('/og/produkt/{slug}', [ShopController::class, 'ogProduct']);
$r->get('/hladat', [ShopController::class, 'search']);
$r->get('/api/suggest', [ShopController::class, 'suggest']);
$r->post('/api/chat', [ChatController::class, 'ask']);
$r->get('/sitemap.xml', [ShopController::class, 'sitemap']);
$r->get('/robots.txt', [ShopController::class, 'robots']);
$r->get('/feed/google.xml', [ShopController::class, 'feedGoogle']);
$r->get('/rychla-objednavka', [QuickController::class, 'show']);
$r->get('/api/rychle-hladat', [QuickController::class, 'search']);
$r->post('/rychla-objednavka/pridat', [QuickController::class, 'addAll']);
$r->post('/kontakt/sprava', [ContactController::class, 'send']);
$r->post('/poziadavka-na-tovar', [ContactController::class, 'productRequest']);
$r->get('/pre-podniky', [B2BController::class, 'index']);
$r->get('/pre-podniky/{slug}', [B2BController::class, 'segment']);
$r->post('/pre-podniky/dopyt', [B2BController::class, 'inquiry']);
foreach (['doprava-a-platba', 'obchodne-podmienky', 'ochrana-osobnych-udajov', 'reklamacie', 'kontakt', 'o-nas', 'vernostny-program', 'odstupenie-od-zmluvy', 'cookies'] as $pg) $r->get("/$pg", [ShopController::class, 'page']);

// Košík + pokladňa + platba
$r->get('/kosik', [CartController::class, 'show']);
$r->post('/kosik/pridat', [CartController::class, 'add']);
$r->post('/kosik/upravit', [CartController::class, 'update']);
$r->post('/kosik/odobrat', [CartController::class, 'remove']);
$r->post('/kosik/poziadavka', [CartController::class, 'extraSave']);
$r->get('/pokladna', [CheckoutController::class, 'show']);
$r->post('/pokladna', [CheckoutController::class, 'submit']);
$r->post('/pokladna/prepocet', [CheckoutController::class, 'recalc']);
$r->get('/objednavka/dakujeme/{number}', [CheckoutController::class, 'thanks']);
$r->get('/platba/navrat', [CheckoutController::class, 'paymentReturn']);
$r->get('/platba/notifikacia', [CheckoutController::class, 'paymentNotify']);
$r->post('/platba/stripe-webhook', [CheckoutController::class, 'stripeWebhook']);
$r->get('/platba/karta/{number}', [CheckoutController::class, 'card']);
$r->get('/platba/znova/{number}', [CheckoutController::class, 'retry']);
$r->get('/platba/demo/{number}', [CheckoutController::class, 'demo']);
$r->post('/platba/demo/{number}', [CheckoutController::class, 'demoPost']);
$r->get('/faktura/{number}/{token}', [AccountController::class, 'invoiceByToken']);

// Prihlásenie
$r->get('/prihlasenie', [AuthController::class, 'loginForm']);
$r->post('/prihlasenie', [AuthController::class, 'login']);
$r->get('/registracia', [AuthController::class, 'registerForm']);
$r->post('/registracia', [AuthController::class, 'register']);
$r->get('/overenie', [AuthController::class, 'verifyForm']);
$r->post('/overenie', [AuthController::class, 'verify']);
$r->post('/overenie/znova', [AuthController::class, 'resendCode']);
$r->post('/odhlasenie', [AuthController::class, 'logout']);
$r->get('/zabudnute-heslo', [AuthController::class, 'forgotForm']);
$r->post('/zabudnute-heslo', [AuthController::class, 'forgot']);
$r->get('/obnova-hesla/{token}', [AuthController::class, 'resetForm']);
$r->post('/obnova-hesla/{token}', [AuthController::class, 'reset']);

// Zákaznícky účet
$r->get('/ucet', [AccountController::class, 'dashboard']);
$r->get('/ucet/objednavky', [AccountController::class, 'orders']);
$r->get('/ucet/objednavky/{number}', [AccountController::class, 'order']);
$r->get('/ucet/objednavky/{number}/faktura', [AccountController::class, 'invoice']);
$r->get('/ucet/faktury', [AccountController::class, 'invoices']);
$r->get('/ucet/body', [AccountController::class, 'points']);
$r->post('/ucet/body/uplatnit', [AccountController::class, 'redeem']);
$r->get('/ucet/profil', [AccountController::class, 'profile']);
$r->post('/ucet/profil', [AccountController::class, 'saveProfile']);
$r->post('/ucet/fotka', [AccountController::class, 'saveAvatar']);
$r->post('/ucet/heslo', [AccountController::class, 'changePassword']);

// Administrácia
$r->get('/admin', [AdminController::class, 'dashboard']);
$r->get('/admin/objednavky', [AdminController::class, 'orders']);
$r->get('/admin/objednavky/{id}', [AdminController::class, 'order']);
$r->post('/admin/objednavky/{id}', [AdminController::class, 'orderAction']);
$r->get('/admin/objednavky/{id}/stitok', [AdminController::class, 'packetaLabel']);
$r->get('/admin/objednavky/{id}/faktura', [AdminController::class, 'invoice']);
$r->get('/admin/produkty', [AdminController::class, 'products']);
$r->get('/admin/produkty/novy', [AdminController::class, 'productForm']);
$r->get('/admin/produkty/{id}', [AdminController::class, 'productForm']);
$r->post('/admin/produkty/ulozit', [AdminController::class, 'productSave']);
$r->post('/produkt/{slug}/hodnotenie', [ReviewController::class, 'submit']);
$r->get('/admin/hodnotenia', [AdminController::class, 'reviews']);
$r->post('/admin/hodnotenia/{id}', [AdminController::class, 'reviewAction']);
$r->post('/admin/produkty/ceny', [AdminController::class, 'bulkPrices']);
$r->post('/admin/produkty/zmazat', [AdminController::class, 'bulkDelete']);
$r->post('/admin/produkty/{id}/akcia', [AdminController::class, 'productAction']);
$r->get('/admin/kategorie', [AdminController::class, 'categories']);
$r->post('/admin/kategorie', [AdminController::class, 'categorySave']);
$r->get('/admin/zakaznici', [AdminController::class, 'customers']);
$r->get('/admin/zakaznici/{id}', [AdminController::class, 'customer']);
$r->post('/admin/zakaznici/{id}', [AdminController::class, 'customerAction']);
$r->get('/admin/odmeny', [AdminController::class, 'rewards']);
$r->post('/admin/odmeny', [AdminController::class, 'rewardSave']);
$r->get('/admin/newsletter', [AdminController::class, 'newsletters']);
$r->get('/admin/newsletter/{id}', [AdminController::class, 'newsletter']);
$r->post('/admin/newsletter/{id}', [AdminController::class, 'newsletterSave']);
$r->get('/admin/newsletter/{id}/nahlad', [AdminController::class, 'newsletterPreview']);
$r->post('/admin/newsletter/{id}/davka', [AdminController::class, 'newsletterBatch']);
$r->get('/newsletter/odhlasit', [NewsletterController::class, 'unsubscribe']);
$r->post('/newsletter/odhlasit', [NewsletterController::class, 'unsubscribe']);
$r->get('/admin/nastavenia', [AdminController::class, 'settings']);
$r->post('/admin/nastavenia', [AdminController::class, 'settingsSave']);
