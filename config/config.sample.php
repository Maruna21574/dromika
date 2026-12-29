<?php
// Skopírujte ako config/config.php a upravte údaje (config.php sa nikdy nenahráva do verejného repozitára).
return [
    'env'      => 'production',            // 'dev' zobrazuje chyby a demo platbu
    'base_url' => 'https://www.dromika.sk', // bez lomky na konci – používa sa v e-mailoch a callbackoch platobných brán
    'db' => ['host' => 'localhost', 'name' => 'dromika', 'user' => 'dromika', 'pass' => '', 'charset' => 'utf8mb4'],
    // Zapnutie/vypnutie brán a kľúče pre Stripe sú v Admin → Nastavenia.
    'gopay' => [
        'sandbox'       => true,           // false = ostrá brána (gate.gopay.cz)
        'goid'          => '',
        'client_id'     => '',
        'client_secret' => '',
    ],
    'anthropic' => ['api_key' => '', 'model' => 'claude-opus-5-5'],
    'mail' => ['from' => 'objednavky@dromika.sk', 'from_name' => 'Dromika',
        'smtp' => ['host' => 'smtp.m1.websupport.sk', 'port' => 465, 'user' => 'objednavky@dromika.sk', 'password' => '']],
];
