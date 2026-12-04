<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require APP_DIR . '/controllers/auth.php';
require APP_DIR . '/controllers/lists.php';
require APP_DIR . '/controllers/guest.php';
require APP_DIR . '/controllers/account.php';
require APP_DIR . '/controllers/admin.php';

// Pfad relativ zum App-Ordner ermitteln
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uri = rawurldecode($uri);
$base = base_path();
if ($base !== '' && strpos($uri, $base) === 0) {
    $uri = substr($uri, strlen($base));
}
if (strpos($uri, '/index.php') === 0) {
    $uri = substr($uri, strlen('/index.php'));
}
$path = '/' . trim($uri, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    verify_csrf();
}

$routes = [
    ['GET',  '#^/$#',                                  'home'],
    ['GET',  '#^/login$#',                             'login_form'],
    ['POST', '#^/login$#',                             'login_submit'],
    ['POST', '#^/logout$#',                            'logout_submit'],
    ['GET',  '#^/registrieren/([a-f0-9]{48})$#',       'register_form'],
    ['POST', '#^/registrieren/([a-f0-9]{48})$#',       'register_submit'],
    ['GET',  '#^/passwort-vergessen$#',                'forgot_form'],
    ['POST', '#^/passwort-vergessen$#',                'forgot_submit'],
    ['GET',  '#^/passwort-zuruecksetzen/([a-f0-9]{64})$#', 'reset_form'],
    ['POST', '#^/passwort-zuruecksetzen/([a-f0-9]{64})$#', 'reset_submit'],

    ['GET',  '#^/listen$#',                            'lists_index'],
    ['GET',  '#^/listen/neu$#',                        'list_create_form'],
    ['POST', '#^/listen/neu$#',                        'list_create_submit'],
    ['GET',  '#^/listen/(\d+)$#',                      'list_show'],
    ['GET',  '#^/listen/(\d+)/bearbeiten$#',           'list_edit_form'],
    ['POST', '#^/listen/(\d+)/bearbeiten$#',           'list_edit_submit'],
    ['POST', '#^/listen/(\d+)/loeschen$#',             'list_delete'],
    ['POST', '#^/listen/(\d+)/neuer-link$#',           'list_new_link'],
    ['POST', '#^/listen/(\d+)/reihenfolge$#',          'list_reorder'],
    ['GET',  '#^/listen/(\d+)/wunsch/neu$#',           'wish_create_form'],
    ['POST', '#^/listen/(\d+)/wunsch/neu$#',           'wish_create_submit'],
    ['GET',  '#^/wunsch/(\d+)/bearbeiten$#',           'wish_edit_form'],
    ['POST', '#^/wunsch/(\d+)/bearbeiten$#',           'wish_edit_submit'],
    ['POST', '#^/wunsch/(\d+)/loeschen$#',             'wish_delete'],
    ['POST', '#^/api/link-info$#',                     'api_link_info'],

    ['GET',  '#^/l/([a-f0-9]{32})$#',                  'guest_list'],
    ['POST', '#^/l/([a-f0-9]{32})/reservieren$#',      'guest_reserve'],

    ['GET',  '#^/konto$#',                             'account_form'],
    ['POST', '#^/konto$#',                             'account_submit'],
    ['POST', '#^/konto/passwort$#',                    'account_password'],

    ['GET',  '#^/admin$#',                             'admin_dashboard'],
    ['GET',  '#^/admin/einladungen$#',                 'admin_invitations'],
    ['POST', '#^/admin/einladungen$#',                 'admin_invitation_create'],
    ['POST', '#^/admin/einladungen/(\d+)/widerrufen$#', 'admin_invitation_revoke'],
    ['POST', '#^/admin/einladungen/(\d+)/loeschen$#',  'admin_invitation_delete'],
    ['GET',  '#^/admin/nutzer$#',                      'admin_users'],
    ['GET',  '#^/admin/nutzer/(\d+)$#',                'admin_user_edit'],
    ['POST', '#^/admin/nutzer/(\d+)$#',                'admin_user_update'],
    ['POST', '#^/admin/nutzer/(\d+)/passwort$#',       'admin_user_password'],
    ['POST', '#^/admin/nutzer/(\d+)/reset-link$#',     'admin_user_reset_link'],
    ['POST', '#^/admin/nutzer/(\d+)/loeschen$#',       'admin_user_delete'],
    ['GET',  '#^/admin/listen$#',                      'admin_lists'],
    ['GET',  '#^/admin/reservierungen$#',              'admin_reservations'],
    ['POST', '#^/admin/reservierungen/(\d+)/loeschen$#', 'admin_reservation_delete'],
    ['GET',  '#^/admin/einstellungen$#',               'admin_settings'],
    ['POST', '#^/admin/einstellungen$#',               'admin_settings_save'],
    ['POST', '#^/admin/einstellungen/testmail$#',      'admin_settings_testmail'],
];

try {
    foreach ($routes as [$m, $pattern, $handler]) {
        if ($m === $method && preg_match($pattern, $path, $match)) {
            array_shift($match);
            $handler(...$match);
            exit;
        }
    }
    not_found();
} catch (Throwable $e) {
    error_log('Wunschliste: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    $msg = config('debug') ? $e->getMessage() : 'Da ist etwas schiefgelaufen. Bitte versuche es später noch einmal.';
    view('error', ['title' => 'Fehler', 'message' => $msg]);
}

function home(): void
{
    redirect(current_user() ? '/listen' : '/login');
}
