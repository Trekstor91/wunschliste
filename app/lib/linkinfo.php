<?php
declare(strict_types=1);

/**
 * Liest Titel, Bild und Preis aus einer Produktseite (Open Graph, JSON-LD, Microdata).
 * Viele große Shops blockieren automatische Abrufe – dann bleibt das Ergebnis leer.
 *
 * @return array{title:?string,image:?string,price:?float,error:?string}
 */
function fetch_link_info(string $url): array
{
    $result = ['title' => null, 'image' => null, 'price' => null, 'error' => null];
    if (!valid_http_url($url)) {
        $result['error'] = 'Ungültiger Link.';
        return $result;
    }
    if (!function_exists('curl_init')) {
        $result['error'] = 'Der Server unterstützt keine Link-Abfragen (cURL fehlt).';
        return $result;
    }

    $html = null;
    $current = $url;
    for ($i = 0; $i < 4; $i++) {
        $resp = safe_http_get($current);
        if ($resp['error']) {
            $result['error'] = $resp['error'];
            return $result;
        }
        if ($resp['location'] && $resp['status'] >= 300 && $resp['status'] < 400) {
            $current = resolve_url($current, $resp['location']);
            if (!valid_http_url($current)) {
                break;
            }
            continue;
        }
        if ($resp['status'] >= 400) {
            $result['error'] = 'Der Shop hat die Anfrage abgelehnt (HTTP ' . $resp['status'] . '). Bitte Daten von Hand eintragen.';
            return $result;
        }
        $html = $resp['body'];
        break;
    }
    if (!$html) {
        $result['error'] = 'Die Seite konnte nicht gelesen werden.';
        return $result;
    }

    $info = parse_product_html($html, $current);
    $info['error'] = null;
    if (!$info['title'] && !$info['image'] && $info['price'] === null) {
        $info['error'] = 'Keine Produktdaten gefunden. Bitte von Hand eintragen.';
    }
    return $info;
}

/** HTTP-GET mit Schutz gegen Zugriffe auf interne Adressen (SSRF) */
function safe_http_get(string $url): array
{
    $out = ['status' => 0, 'body' => '', 'location' => null, 'error' => null];
    $parts = parse_url($url);
    $host = $parts['host'] ?? '';
    $scheme = strtolower($parts['scheme'] ?? '');
    $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
    if ($host === '' || !in_array($port, [80, 443, 8080, 8443], true)) {
        $out['error'] = 'Dieser Link wird nicht unterstützt.';
        return $out;
    }
    $hostClean = trim($host, '[]');
    $ips = filter_var($hostClean, FILTER_VALIDATE_IP) ? [$hostClean] : (gethostbynamel($hostClean) ?: []);
    if (!$ips) {
        $out['error'] = 'Die Adresse wurde nicht gefunden.';
        return $out;
    }
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            $out['error'] = 'Dieser Link wird nicht unterstützt.';
            return $out;
        }
    }

    $body = '';
    $max = 3 * 1024 * 1024;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_RESOLVE        => [$hostClean . ':' . $port . ':' . $ips[0]],
        CURLOPT_ENCODING       => '',
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; Wunschliste/1.0; +link-preview)',
        CURLOPT_HTTPHEADER     => [
            'Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.8',
            'Accept-Language: de-DE,de;q=0.9,en;q=0.6',
        ],
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$out) {
            if (stripos($line, 'Location:') === 0) {
                $out['location'] = trim(substr($line, 9));
            }
            return strlen($line);
        },
        CURLOPT_WRITEFUNCTION  => function ($ch, $chunk) use (&$body, $max) {
            $body .= $chunk;
            return strlen($body) > $max ? 0 : strlen($chunk);
        },
    ]);
    curl_exec($ch);
    $out['status'] = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $errno = curl_errno($ch);
    curl_close($ch);
    if ($errno && $errno !== CURLE_WRITE_ERROR) {
        $out['error'] = 'Die Seite antwortet nicht.';
        return $out;
    }
    $out['body'] = $body;
    return $out;
}

function resolve_url(string $base, string $rel): string
{
    $rel = trim($rel);
    if ($rel === '') {
        return '';
    }
    if (preg_match('~^https?://~i', $rel)) {
        return $rel;
    }
    $b = parse_url($base);
    $origin = $b['scheme'] . '://' . $b['host'] . (isset($b['port']) ? ':' . $b['port'] : '');
    if (strpos($rel, '//') === 0) {
        return $b['scheme'] . ':' . $rel;
    }
    if ($rel[0] === '/') {
        return $origin . $rel;
    }
    $path = $b['path'] ?? '/';
    $dir = substr($path, 0, (int) strrpos($path, '/') + 1);
    return $origin . $dir . $rel;
}

function parse_product_html(string $html, string $pageUrl): array
{
    $r = ['title' => null, 'image' => null, 'price' => null];

    $prev = libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    if (!preg_match('/<meta[^>]+charset/i', substr($html, 0, 4096))) {
        $html = '<meta charset="utf-8">' . $html;
    }
    $doc->loadHTML($html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $xp = new DOMXPath($doc);

    $meta = function (array $names) use ($xp): ?string {
        foreach ($names as $n) {
            foreach (['property', 'name', 'itemprop'] as $attr) {
                $nodes = $xp->query('//meta[@' . $attr . '="' . $n . '"]/@content');
                if ($nodes && $nodes->length && trim($nodes->item(0)->nodeValue) !== '') {
                    return trim($nodes->item(0)->nodeValue);
                }
            }
        }
        return null;
    };

    // JSON-LD (schema.org Product)
    foreach ($xp->query('//script[@type="application/ld+json"]') ?: [] as $node) {
        $data = json_decode(trim($node->textContent), true);
        if (!is_array($data)) {
            continue;
        }
        $product = find_ld_product($data);
        if ($product) {
            $r['title'] = $r['title'] ?? (is_string($product['name'] ?? null) ? $product['name'] : null);
            $img = $product['image'] ?? null;
            if (is_array($img)) {
                $img = $img['url'] ?? ($img[0] ?? null);
                if (is_array($img)) {
                    $img = $img['url'] ?? null;
                }
            }
            if (is_string($img)) {
                $r['image'] = $r['image'] ?? $img;
            }
            $offers = $product['offers'] ?? null;
            if (is_array($offers)) {
                if (isset($offers[0])) {
                    $offers = $offers[0];
                }
                $p = $offers['price'] ?? ($offers['lowPrice'] ?? ($offers['priceSpecification']['price'] ?? null));
                if ($p !== null && $r['price'] === null) {
                    $r['price'] = parse_price((string) $p);
                }
            }
            break;
        }
    }

    $r['title'] = $r['title'] ?? $meta(['og:title', 'twitter:title', 'name']);
    if (!$r['title']) {
        $t = $xp->query('//title');
        if ($t && $t->length) {
            $r['title'] = trim($t->item(0)->textContent);
        }
    }
    $r['image'] = $r['image'] ?? $meta(['og:image', 'og:image:url', 'twitter:image', 'image']);
    if ($r['price'] === null) {
        $p = $meta(['product:price:amount', 'og:price:amount', 'price']);
        if ($p !== null) {
            $r['price'] = parse_price($p);
        }
    }

    if ($r['title']) {
        $r['title'] = mb_substr(trim(preg_replace('/\s+/u', ' ', html_entity_decode($r['title'], ENT_QUOTES, 'UTF-8'))), 0, 200);
    }
    if ($r['image']) {
        $r['image'] = resolve_url($pageUrl, html_entity_decode($r['image'], ENT_QUOTES, 'UTF-8'));
        if (!valid_http_url($r['image'])) {
            $r['image'] = null;
        }
    }
    return $r;
}

function find_ld_product(array $data): ?array
{
    $type = $data['@type'] ?? null;
    if ($type === 'Product' || (is_array($type) && in_array('Product', $type, true))) {
        return $data;
    }
    foreach (['@graph', 'mainEntity', 'itemListElement'] as $k) {
        if (isset($data[$k]) && is_array($data[$k])) {
            $found = find_ld_product($data[$k]);
            if ($found) {
                return $found;
            }
        }
    }
    if (array_is_list($data)) {
        foreach ($data as $item) {
            if (is_array($item) && ($found = find_ld_product($item))) {
                return $found;
            }
        }
    }
    return null;
}
