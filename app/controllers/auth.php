<?php
declare(strict_types=1);

function login_form(): void
{
    if (current_user()) {
        redirect('/listen');
    }
    view('auth/login', ['title' => 'Anmelden']);
}

function login_submit(): void
{
    $email = normalize_email(post('email'));
    $password = $_POST['password'] ?? '';
    $bucket = 'login:' . client_ip();
    $bucketMail = 'login-mail:' . $email;

    if (!rate_limit_ok($bucket, 10, 900, false) || !rate_limit_ok($bucketMail, 5, 900, false)) {
        remember_input(['email' => $email]);
        flash('error', 'Zu viele Anmeldeversuche. Bitte warte 15 Minuten.');
        redirect('/login');
    }

    $user = q_one('SELECT * FROM users WHERE email = ?', [$email]);
    if (!$user || !is_string($password) || !password_verify($password, $user['password_hash'])) {
        rate_limit_hit($bucket);
        rate_limit_hit($bucketMail);
        remember_input(['email' => $email]);
        flash('error', 'E-Mail oder Passwort ist falsch.');
        redirect('/login');
    }
    if ((int) $user['is_active'] !== 1) {
        flash('error', 'Dein Konto ist gesperrt. Bitte wende dich an den Admin.');
        redirect('/login');
    }
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    rate_limit_clear($bucketMail);
    login_user($user);

    $target = $_SESSION['after_login'] ?? '';
    unset($_SESSION['after_login']);
    if (is_string($target) && $target !== '' && $target[0] === '/' && strpos($target, '//') !== 0) {
        header('Location: ' . $target, true, 303);
        exit;
    }
    redirect('/listen');
}

function logout_submit(): void
{
    logout_user();
    start_session();
    flash('success', 'Du bist abgemeldet.');
    redirect('/login');
}

function find_valid_invitation(string $token): ?array
{
    return q_one(
        'SELECT * FROM invitations WHERE token = ? AND used_at IS NULL AND revoked_at IS NULL AND expires_at > NOW()',
        [$token]
    );
}

function register_form(string $token): void
{
    $inv = find_valid_invitation($token);
    if (!$inv) {
        view('error', [
            'title'   => 'Einladung ungültig',
            'message' => 'Diese Einladung ist abgelaufen, wurde schon benutzt oder widerrufen. Bitte frag nach einer neuen Einladung.',
        ]);
        return;
    }
    if (current_user()) {
        flash('info', 'Du bist bereits angemeldet. Melde dich ab, um ein neues Konto anzulegen.');
        redirect('/listen');
    }
    view('auth/register', ['title' => 'Registrieren', 'invitation' => $inv, 'token' => $token]);
}

function register_submit(string $token): void
{
    $inv = find_valid_invitation($token);
    if (!$inv) {
        flash('error', 'Diese Einladung ist nicht mehr gültig.');
        redirect('/login');
    }
    $name = str_limit(post('name'), 100);
    $email = normalize_email($inv['email'] ?: post('email'));
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';
    remember_input(['name' => $name, 'email' => $email]);

    $error = null;
    if ($name === '') {
        $error = 'Bitte gib deinen Namen ein.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $error = 'Bitte gib eine gültige E-Mail-Adresse ein.';
    } elseif (!is_string($pw) || !is_string($pw2) || ($pwErr = validate_password($pw, $pw2))) {
        $error = $pwErr ?? 'Ungültiges Passwort.';
    } elseif (q_value('SELECT id FROM users WHERE email = ?', [$email])) {
        $error = 'Mit dieser E-Mail-Adresse gibt es schon ein Konto.';
    }
    if ($error) {
        flash('error', $error);
        redirect('/registrieren/' . $token);
    }

    $pdo = db();
    $pdo->beginTransaction();
    $locked = q_one('SELECT id FROM invitations WHERE id = ? AND used_at IS NULL FOR UPDATE', [$inv['id']]);
    if (!$locked) {
        $pdo->rollBack();
        flash('error', 'Diese Einladung wurde gerade schon benutzt.');
        redirect('/login');
    }
    q('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)', [$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
    $userId = (int) $pdo->lastInsertId();
    q('UPDATE invitations SET used_at = NOW(), used_by = ? WHERE id = ?', [$userId, $inv['id']]);
    $pdo->commit();

    clear_old();
    login_user(q_one('SELECT * FROM users WHERE id = ?', [$userId]));
    flash('success', 'Willkommen! Lege jetzt deine erste Wunschliste an.');
    redirect('/listen');
}

function forgot_form(): void
{
    view('auth/forgot', ['title' => 'Passwort vergessen']);
}

function forgot_submit(): void
{
    $email = normalize_email(post('email'));
    $ok = rate_limit_ok('forgot:' . client_ip(), 5, 3600) && rate_limit_ok('forgot-mail:' . $email, 3, 3600);
    if ($ok && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $user = q_one('SELECT * FROM users WHERE email = ? AND is_active = 1', [$email]);
        if ($user) {
            $token = create_password_reset((int) $user['id']);
            send_password_reset_mail($user, $token);
        }
    }
    // Immer dieselbe Antwort, damit niemand testen kann, welche Adressen registriert sind
    flash('success', 'Falls ein Konto mit dieser Adresse existiert, haben wir dir einen Link geschickt. Schau auch im Spam-Ordner nach.');
    redirect('/login');
}

function find_valid_reset(string $token): ?array
{
    return q_one(
        'SELECT pr.*, u.name, u.email FROM password_resets pr JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW() AND u.is_active = 1',
        [hash('sha256', $token)]
    );
}

function reset_form(string $token): void
{
    $reset = find_valid_reset($token);
    if (!$reset) {
        view('error', ['title' => 'Link ungültig', 'message' => 'Dieser Link ist abgelaufen oder wurde schon benutzt. Fordere einfach einen neuen an.']);
        return;
    }
    view('auth/reset', ['title' => 'Neues Passwort', 'token' => $token, 'reset' => $reset]);
}

function reset_submit(string $token): void
{
    $reset = find_valid_reset($token);
    if (!$reset) {
        flash('error', 'Dieser Link ist nicht mehr gültig.');
        redirect('/passwort-vergessen');
    }
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';
    $err = (is_string($pw) && is_string($pw2)) ? validate_password($pw, $pw2) : 'Ungültiges Passwort.';
    if ($err) {
        flash('error', $err);
        redirect('/passwort-zuruecksetzen/' . $token);
    }
    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $reset['user_id']]);
    q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$reset['user_id']]);
    rate_limit_clear('login-mail:' . $reset['email']);
    flash('success', 'Dein Passwort wurde geändert. Du kannst dich jetzt anmelden.');
    redirect('/login');
}
