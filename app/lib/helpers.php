<?php
declare(strict_types=1);

function config(string $key, $default = null)
{
    return $GLOBALS['config'][$key] ?? $default;
}

/** HTML-Escaping */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** Pfad des App-Ordners relativ zur Domain, z. B. "" oder "/wunschliste" */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $base = rtrim($dir, '/.');
    }
    return $base;
}

/** Absolute Basis-URL (für Links in E-Mails und zum Teilen) */
function base_url(): string
{
    $fixed = trim((string) setting('base_url', config('base_url', '')));
    if ($fixed !== '') {
        return rtrim($fixed, '/');
    }
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return (is_https() ? 'https://' : 'http://') . $host . base_path();
}

/** Interner Link, z. B. url('/listen/3') */
function url(string $path = '/'): string
{
    $path = '/' . ltrim($path, '/');
    if (config('pretty_urls', true)) {
        return base_path() . $path;
    }
    return base_path() . '/index.php' . $path;
}

function abs_url(string $path): string
{
    $rel = url($path);
    return base_url() . substr($rel, strlen(base_path()));
}

function asset(string $file): string
{
    $full = APP_ROOT . '/assets/' . $file;
    $v = is_file($full) ? filemtime($full) : 0;
    return base_path() . '/assets/' . $file . '?v=' . $v;
}

function redirect(string $path): void
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Formularwerte für erneutes Anzeigen nach Fehlern */
function old(string $key, $default = '')
{
    return $_SESSION['old'][$key] ?? $default;
}

function remember_input(array $data): void
{
    unset($data['password'], $data['password2'], $data['_csrf']);
    $_SESSION['old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

function view(string $name, array $data = [], string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_DIR . '/views/' . $name . '.php';
    $content = ob_get_clean();
    if ($layout === '') {
        echo $content;
        return;
    }
    require APP_DIR . '/views/' . $layout . '.php';
    clear_old();
}

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function not_found(): void
{
    http_response_code(404);
    view('error', ['title' => 'Nicht gefunden', 'message' => 'Diese Seite gibt es nicht (mehr).']);
    exit;
}

function forbidden(): void
{
    http_response_code(403);
    view('error', ['title' => 'Kein Zugriff', 'message' => 'Dafür hast du keine Berechtigung.']);
    exit;
}

function random_token(int $bytes = 24): string
{
    return bin2hex(random_bytes($bytes));
}

function format_price($price): string
{
    if ($price === null || $price === '') {
        return '';
    }
    return number_format((float) $price, 2, ',', '.') . ' €';
}

/** "24,95", "1.299,00", "24.95", "24 €" → 24.95 / null */
function parse_price(string $input): ?float
{
    $s = trim(str_replace(['€', 'EUR', ' ', "\u{00A0}"], '', $input));
    if ($s === '') {
        return null;
    }
    if (strpos($s, ',') !== false) {
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);
    } elseif (substr_count($s, '.') > 1) {
        $s = str_replace('.', '', $s);
    }
    if (!is_numeric($s)) {
        return null;
    }
    $v = round((float) $s, 2);
    return ($v < 0 || $v > 99999999) ? null : $v;
}

function format_date(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date('d.m.Y', $ts) : '';
}

function format_datetime(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date('d.m.Y H:i', $ts) : '';
}

function valid_http_url(string $url): bool
{
    if (strlen($url) > 2000 || !filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function str_limit(string $s, int $max): string
{
    return mb_substr($s, 0, $max);
}

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}

/** SVG-Icon (Stroke) aus kleiner Sammlung */
function icon(string $name, int $size = 20): string
{
    static $paths = [
        'back'     => '<path d="M15 18l-6-6 6-6"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'share'    => '<path d="M10 14a4 4 0 006 0l3-3a4 4 0 00-6-6l-1 1"/><path d="M14 10a4 4 0 00-6 0l-3 3a4 4 0 006 6l1-1"/>',
        'grid'     => '<rect x="4" y="4" width="7" height="7"/><rect x="13" y="4" width="7" height="7"/><rect x="4" y="13" width="7" height="7"/><rect x="13" y="13" width="7" height="7"/>',
        'list'     => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 6h1M4 12h1M4 18h1"/>',
        'gift'     => '<rect x="3" y="8" width="18" height="13" rx="2"/><path d="M12 8v13M3 12h18M12 8c-2-4-6-4-6-1.5S9 8 12 8zM12 8c2-4 6-4 6-1.5S15 8 12 8z"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13 7l4 4"/>',
        'trash'    => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'drag'     => '<path d="M9 5h.01M15 5h.01M9 12h.01M15 12h.01M9 19h.01M15 19h.01"/>',
        'link'     => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5"/>',
        'users'    => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20a6 6 0 0112 0M14 20a4 4 0 017-2.6"/>',
        'infinity' => '<path d="M7 9c-3 0-4 2-4 3s1 3 4 3c4 0 6-6 10-6 3 0 4 2 4 3s-1 3-4 3c-4 0-6-6-10-6z"/>',
        'logout'   => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        'image'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
        'check'    => '<path d="M5 12l5 5 9-10"/>',
        'copy'     => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 00-1-1H5a1 1 0 00-1 1v10a1 1 0 001 1h3"/>',
        'download' => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
        'filter'   => '<path d="M4 6h16M7 12h10M10 18h4"/>',
        'eye'      => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg aria-hidden="true" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' . $p . '</svg>';
}
