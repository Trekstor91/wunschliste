<?php
declare(strict_types=1);

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('wunschliste');
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 30,
        'path'     => base_path() === '' ? '/' : base_path() . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 30));
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = random_token(32);
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || $sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            json_response(['error' => 'Sitzung abgelaufen. Bitte Seite neu laden.'], 419);
        }
        view('error', [
            'title'   => 'Sitzung abgelaufen',
            'message' => 'Das Formular war zu lange offen. Bitte lade die Seite neu und versuche es noch einmal.',
        ]);
        exit;
    }
}

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    $id = $_SESSION['user_id'] ?? null;
    if ($id) {
        $row = q_one('SELECT * FROM users WHERE id = ?', [$id]);
        if ($row && (int) $row['is_active'] === 1) {
            $user = $row;
        } else {
            unset($_SESSION['user_id']);
        }
    }
    return $user;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && (int) $u['is_admin'] === 1;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('info', 'Bitte melde dich zuerst an.');
        redirect('/login');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ((int) $u['is_admin'] !== 1) {
        forbidden();
    }
    return $u;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['csrf'] = random_token(32);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function validate_password(string $pw, string $pw2): ?string
{
    if (mb_strlen($pw) < 8) {
        return 'Das Passwort muss mindestens 8 Zeichen lang sein.';
    }
    if (strlen($pw) > 200) {
        return 'Das Passwort ist zu lang.';
    }
    if ($pw !== $pw2) {
        return 'Die beiden Passwörter stimmen nicht überein.';
    }
    return null;
}

function normalize_email(string $email): string
{
    return mb_strtolower(trim($email));
}

/** Darf der angemeldete Nutzer diese Liste bearbeiten? (Besitzer oder Admin) */
function can_edit_list(array $list): bool
{
    $u = current_user();
    return $u !== null && ((int) $list['user_id'] === (int) $u['id'] || (int) $u['is_admin'] === 1);
}

function create_password_reset(int $userId): string
{
    $token = random_token(32);
    q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$userId]);
    q(
        'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 2 HOUR)',
        [$userId, hash('sha256', $token)]
    );
    return $token;
}

function send_password_reset_mail(array $user, string $token): bool
{
    $link = abs_url('/passwort-zuruecksetzen/' . $token);
    $site = setting('site_name', 'Wunschliste');
    $body = "Hallo " . $user['name'] . ",\n\n"
        . "für dein Konto bei {$site} wurde ein neues Passwort angefordert.\n"
        . "Über diesen Link kannst du es festlegen (gültig für 2 Stunden):\n\n"
        . $link . "\n\n"
        . "Wenn du das nicht warst, kannst du diese E-Mail ignorieren.\n";
    return send_mail($user['email'], $user['name'], "Passwort zurücksetzen – {$site}", $body);
}
