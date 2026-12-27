<?php
/* Packeta (Zásielkovňa) REST/XML API – https://docs.packeta.com */
final class Packeta
{
    private const URL = 'https://www.zasilkovna.cz/api/rest';

    public static function configured(): bool { return trim((string)setting('packeta_api_password', '')) !== ''; }

    /** ID výdajného miesta z uloženého textu „… (ID 123)“ alebo „… (ID 123:KOD)“ pri externom dopravcovi. */
    public static function pointId(string $text): string
    {
        return preg_match('/\(ID (\d+(?::[A-Za-z0-9\-]+)?)\)/', $text, $m) ? $m[1] : '';
    }

    /** Číslo podanej zásielky (Z123…) -> interné ID, inak 0. */
    public static function packetId(string $tracking): int
    {
        return preg_match('/^Z\s?([\d ]{6,})$/', trim($tracking), $m) ? (int)str_replace(' ', '', $m[1]) : 0;
    }

    public static function packetAttributes(array $o, string $point, float $weight): array
    {
        if (!preg_match('/^(\d+)(?::([A-Za-z0-9\-]+))?$/', trim($point), $m)) throw new RuntimeException('Zadajte ID výdajného miesta (číslo).');
        if ($weight <= 0) throw new RuntimeException('Zadajte hmotnosť balíka v kg.');
        $phone = preg_replace('/[^\d+]/', '', $o['phone']);
        if (str_starts_with($phone, '00')) $phone = '+' . substr($phone, 2);
        elseif (str_starts_with($phone, '0')) $phone = '+421' . substr($phone, 1);
        $cod = $o['payment_method'] === 'cod' && $o['payment_status'] !== 'paid';
        $a = [
            'number' => preg_replace('/[^A-Za-z0-9]/', '', $o['number']),
            'name' => mb_substr($o['first_name'], 0, 32), 'surname' => mb_substr($o['last_name'], 0, 32),
            'email' => $o['email'], 'phone' => $phone,
            'addressId' => $m[1],
            'cod' => $cod ? number_format((float)$o['total'], 2, '.', '') : '0',
            'value' => number_format((float)$o['total'], 2, '.', ''),
            'currency' => 'EUR',
            'weight' => number_format($weight, 2, '.', ''),
        ];
        if (!empty($m[2])) $a['carrierPickupPoint'] = $m[2];
        if ($sender = trim((string)setting('packeta_sender', ''))) $a['eshop'] = $sender;
        return $a;
    }

    /** Vytvorí zásielku a vráti jej číslo (Z…). */
    public static function createPacket(array $attributes): string
    {
        $r = self::call('createPacket', ['packetAttributes' => $attributes]);
        $barcode = (string)($r->barcode ?? '');
        if ($barcode === '' && (string)($r->id ?? '') !== '') $barcode = 'Z' . $r->id;
        if ($barcode === '') throw new RuntimeException('Packeta nevrátila číslo zásielky. Skontrolujte v Packete, či sa zásielka vytvorila.');
        return $barcode;
    }

    /** Štítok vo formáte PDF (binárny obsah). */
    public static function labelPdf(int $packetId): string
    {
        $r = self::call('packetLabelPdf', ['packetId' => $packetId, 'format' => 'A6 on A4', 'offset' => 0]);
        $pdf = base64_decode(trim((string)$r), true);
        if (!$pdf) throw new RuntimeException('Štítok sa nepodarilo stiahnuť.');
        return $pdf;
    }

    public static function buildXml(string $method, array $args): string
    {
        $xml = new SimpleXMLElement("<$method/>");
        $add = function (SimpleXMLElement $node, array $data) use (&$add) {
            foreach ($data as $k => $v) {
                if (is_array($v)) $add($node->addChild($k), $v);
                else $node->addChild($k, htmlspecialchars((string)$v, ENT_XML1, 'UTF-8'));
            }
        };
        $add($xml, $args);
        return $xml->asXML();
    }

    public static function parse(string $body): SimpleXMLElement
    {
        $prev = libxml_use_internal_errors(true);
        $x = simplexml_load_string($body);
        libxml_use_internal_errors($prev);
        if ($x === false) throw new RuntimeException('Packeta poslala neplatnú odpoveď.');
        if ((string)$x->status === 'ok') return $x->result;
        $msg = [(string)($x->string ?: $x->fault ?: 'neznáma chyba')];
        foreach ($x->xpath('detail//fault[name]') ?: [] as $f) $msg[] = $f->name . ': ' . $f->fault;
        throw new RuntimeException('Packeta: ' . implode(' | ', $msg));
    }

    private static function call(string $method, array $args): SimpleXMLElement
    {
        if (!self::configured()) throw new RuntimeException('V Nastaveniach chýba API heslo Packety.');
        $ch = curl_init(self::URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Content-Type: text/xml; charset=utf-8'],
            CURLOPT_POSTFIELDS => self::buildXml($method, ['apiPassword' => trim((string)setting('packeta_api_password'))] + $args),
        ]);
        $body = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
        if ($body === false) throw new RuntimeException('Spojenie s Packetou zlyhalo: ' . $err);
        return self::parse($body);
    }
}
