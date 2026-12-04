<?php
declare(strict_types=1);

function admin_dashboard(): void
{
    require_admin();
    $stats = [
        'users'        => (int) q_value('SELECT COUNT(*) FROM users'),
        'lists'        => (int) q_value('SELECT COUNT(*) FROM lists'),
        'wishes'       => (int) q_value('SELECT COUNT(*) FROM wishes'),
        'reservations' => (int) q_value('SELECT COUNT(*) FROM reservations'),
        'invitations'  => (int) q_value('SELECT COUNT(*) FROM invitations WHERE used_at IS NULL AND revoked_at IS NULL AND expires_at > NOW()'),
    ];
    view('admin/dashboard', ['title' => 'Admin', 'stats' => $stats]);
}

/* ---------- Einladungen ---------- */

function admin_invitations(): void
{
    require_admin();
    $invitations = q_all(
        'SELECT i.*, u.name AS used_by_name FROM invitations i LEFT JOIN users u ON u.id = i.used_by
         ORDER BY i.created_at DESC LIMIT 200'
    );
    $newToken = $_SESSION['new_invitation'] ?? null;
    unset($_SESSION['new_invitation']);
    view('admin/invitations', ['title' => 'Einladungen', 'invitations' => $invitations, 'newToken' => $newToken]);
}

function admin_invitation_create(): void
{
    $admin = require_admin();
    $email = normalize_email(post('email'));
    $note = str_limit(post('note'), 190);
    $days = max(1, min(90, (int) post('days', '14')));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Die E-Mail-Adresse ist ungültig.');
        redirect('/admin/einladungen');
    }
    if ($email !== '' && q_value('SELECT id FROM users WHERE email = ?', [$email])) {
        flash('error', 'Mit dieser E-Mail-Adresse gibt es schon ein Konto.');
        redirect('/admin/einladungen');
    }
    $token = random_token(24);
    q(
        'INSERT INTO invitations (token, email, note, created_by, expires_at) VALUES (?, ?, ?, ?, NOW() + INTERVAL ? DAY)',
        [$token, $email ?: null, $note ?: null, $admin['id'], $days]
    );
    $_SESSION['new_invitation'] = $token;

    if ($email !== '' && isset($_POST['send_mail'])) {
        $site = setting('site_name', 'Wunschliste');
        $link = abs_url('/registrieren/' . $token);
        $body = "Hallo,\n\n" . $admin['name'] . " lädt dich zu {$site} ein – dort kannst du eigene Wunschlisten anlegen und teilen.\n\n"
            . "Über diesen Link legst du dein Konto an (gültig für {$days} Tage):\n\n{$link}\n\nViel Spaß!\n";
        if (send_mail($email, '', "Einladung zu {$site}", $body)) {
            flash('success', 'Einladung erstellt und per E-Mail an ' . $email . ' verschickt.');
        } else {
            flash('error', 'Einladung erstellt, aber die E-Mail konnte nicht verschickt werden. Teile den Link einfach selbst.');
        }
    } else {
        flash('success', 'Einladung erstellt. Kopiere den Link und schicke ihn weiter.');
    }
    redirect('/admin/einladungen');
}

function admin_invitation_revoke(string $id): void
{
    require_admin();
    q('UPDATE invitations SET revoked_at = NOW() WHERE id = ? AND used_at IS NULL', [(int) $id]);
    flash('success', 'Einladung widerrufen.');
    redirect('/admin/einladungen');
}

function admin_invitation_delete(string $id): void
{
    require_admin();
    q('DELETE FROM invitations WHERE id = ?', [(int) $id]);
    flash('success', 'Einladung gelöscht.');
    redirect('/admin/einladungen');
}

/* ---------- Nutzer ---------- */

function admin_users(): void
{
    require_admin();
    $users = q_all(
        'SELECT u.*, (SELECT COUNT(*) FROM lists l WHERE l.user_id = u.id) AS list_count
         FROM users u ORDER BY u.name'
    );
    view('admin/users', ['title' => 'Nutzer', 'users' => $users]);
}

function admin_find_user(string $id): array
{
    $user = q_one('SELECT * FROM users WHERE id = ?', [(int) $id]);
    if (!$user) {
        not_found();
    }
    return $user;
}

function admin_user_edit(string $id): void
{
    require_admin();
    $user = admin_find_user($id);
    $lists = q_all('SELECT * FROM lists WHERE user_id = ? ORDER BY created_at DESC', [$user['id']]);
    view('admin/user_edit', ['title' => $user['name'], 'user' => $user, 'lists' => $lists]);
}

function admin_user_update(string $id): void
{
    $admin = require_admin();
    $user = admin_find_user($id);
    $self = (int) $user['id'] === (int) $admin['id'];
    $name = str_limit(post('name'), 100);
    $email = normalize_email(post('email'));
    $isAdmin = isset($_POST['is_admin']) ? 1 : 0;
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Name und gültige E-Mail-Adresse sind Pflicht.');
        redirect('/admin/nutzer/' . $user['id']);
    }
    if (q_value('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $user['id']])) {
        flash('error', 'Diese E-Mail-Adresse wird schon verwendet.');
        redirect('/admin/nutzer/' . $user['id']);
    }
    if ($self) {
        // Sich selbst nicht aussperren
        $isAdmin = 1;
        $isActive = 1;
    }
    q('UPDATE users SET name = ?, email = ?, is_admin = ?, is_active = ? WHERE id = ?', [$name, $email, $isAdmin, $isActive, $user['id']]);
    flash('success', 'Nutzer gespeichert.');
    redirect('/admin/nutzer/' . $user['id']);
}

function admin_user_password(string $id): void
{
    require_admin();
    $user = admin_find_user($id);
    $pw = $_POST['password'] ?? '';
    $err = is_string($pw) ? validate_password($pw, $pw) : 'Ungültiges Passwort.';
    if ($err) {
        flash('error', $err);
        redirect('/admin/nutzer/' . $user['id']);
    }
    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $user['id']]);
    flash('success', 'Neues Passwort für ' . $user['name'] . ' gesetzt. Teile es auf sicherem Weg mit.');
    redirect('/admin/nutzer/' . $user['id']);
}

function admin_user_reset_link(string $id): void
{
    require_admin();
    $user = admin_find_user($id);
    $token = create_password_reset((int) $user['id']);
    if (send_password_reset_mail($user, $token)) {
        flash('success', 'Link zum Zurücksetzen an ' . $user['email'] . ' geschickt.');
    } else {
        flash('error', 'E-Mail konnte nicht verschickt werden. Prüfe die E-Mail-Einstellungen oder setze ein Passwort direkt.');
    }
    redirect('/admin/nutzer/' . $user['id']);
}

function admin_user_delete(string $id): void
{
    $admin = require_admin();
    $user = admin_find_user($id);
    if ((int) $user['id'] === (int) $admin['id']) {
        flash('error', 'Du kannst dich nicht selbst löschen.');
        redirect('/admin/nutzer/' . $user['id']);
    }
    foreach (q_all('SELECT w.image_path FROM wishes w JOIN lists l ON l.id = w.list_id WHERE l.user_id = ?', [$user['id']]) as $w) {
        delete_uploaded_image($w['image_path']);
    }
    q('DELETE FROM users WHERE id = ?', [$user['id']]);
    flash('success', 'Nutzer „' . $user['name'] . '“ und alle Listen wurden gelöscht.');
    redirect('/admin/nutzer');
}

/* ---------- Listen ---------- */

function admin_lists(): void
{
    require_admin();
    $lists = q_all(
        'SELECT l.*, u.name AS owner_name,
                (SELECT COUNT(*) FROM wishes w WHERE w.list_id = l.id) AS wish_count
         FROM lists l JOIN users u ON u.id = l.user_id ORDER BY u.name, l.created_at DESC'
    );
    view('admin/lists', ['title' => 'Alle Listen', 'lists' => $lists]);
}

/* ---------- Reservierungen ---------- */

function admin_reservations(): void
{
    $admin = require_admin();
    $showOwn = isset($_GET['eigene']);
    $listFilter = (int) ($_GET['liste'] ?? 0);
    $sql = 'SELECT r.*, w.title AS wish_title, w.type AS wish_type, w.quantity AS wish_quantity,
                   l.id AS list_id, l.title AS list_title, l.user_id AS owner_id, u.name AS owner_name
            FROM reservations r
            JOIN wishes w ON w.id = r.wish_id
            JOIN lists l ON l.id = w.list_id
            JOIN users u ON u.id = l.user_id
            WHERE 1 = 1';
    $params = [];
    if (!$showOwn) {
        $sql .= ' AND l.user_id <> ?';
        $params[] = $admin['id'];
    }
    if ($listFilter > 0) {
        $sql .= ' AND l.id = ?';
        $params[] = $listFilter;
    }
    $sql .= ' ORDER BY r.created_at DESC LIMIT 500';
    $rows = q_all($sql, $params);
    $hiddenOwn = $showOwn ? 0 : (int) q_value(
        'SELECT COUNT(*) FROM reservations r JOIN wishes w ON w.id = r.wish_id JOIN lists l ON l.id = w.list_id WHERE l.user_id = ?',
        [$admin['id']]
    );
    $lists = q_all('SELECT l.id, l.title, u.name AS owner_name FROM lists l JOIN users u ON u.id = l.user_id ORDER BY u.name, l.title');
    view('admin/reservations', [
        'title'       => 'Reservierungen',
        'rows'        => $rows,
        'showOwn'     => $showOwn,
        'hiddenOwn'   => $hiddenOwn,
        'lists'       => $lists,
        'listFilter'  => $listFilter,
    ]);
}

function admin_reservation_delete(string $id): void
{
    require_admin();
    q('DELETE FROM reservations WHERE id = ?', [(int) $id]);
    flash('success', 'Reservierung aufgehoben. Der Wunsch ist wieder frei.');
    $back = post('back');
    if ($back !== '' && preg_match('#^/admin/reservierungen(\?[a-z0-9=&]*)?$#i', $back)) {
        header('Location: ' . url($back), true, 303);
        exit;
    }
    redirect('/admin/reservierungen');
}

/* ---------- Einstellungen ---------- */

const SETTING_KEYS = [
    'site_name', 'base_url', 'mail_transport', 'mail_from', 'mail_from_name',
    'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_user',
];

function admin_settings(): void
{
    require_admin();
    $values = [];
    foreach (SETTING_KEYS as $k) {
        $values[$k] = setting($k, '');
    }
    $values['smtp_pass_set'] = setting('smtp_pass', '') !== '';
    view('admin/settings', ['title' => 'Einstellungen', 'values' => $values]);
}

function admin_settings_save(): void
{
    require_admin();
    $v = [];
    foreach (SETTING_KEYS as $k) {
        $v[$k] = str_limit(post($k), 255);
    }
    if ($v['site_name'] === '') {
        $v['site_name'] = 'Wunschliste';
    }
    if ($v['base_url'] !== '' && !valid_http_url($v['base_url'])) {
        flash('error', 'Die Basis-URL ist ungültig.');
        redirect('/admin/einstellungen');
    }
    if ($v['mail_from'] !== '' && !filter_var($v['mail_from'], FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Die Absender-Adresse ist ungültig.');
        redirect('/admin/einstellungen');
    }
    if (!in_array($v['mail_transport'], ['mail', 'smtp'], true)) {
        $v['mail_transport'] = 'mail';
    }
    if (!in_array($v['smtp_encryption'], ['tls', 'ssl', 'none'], true)) {
        $v['smtp_encryption'] = 'tls';
    }
    $v['smtp_port'] = (string) max(1, min(65535, (int) ($v['smtp_port'] ?: 587)));
    $v['base_url'] = rtrim($v['base_url'], '/');
    foreach ($v as $k => $val) {
        save_setting($k, $val);
    }
    $pass = $_POST['smtp_pass'] ?? '';
    if (is_string($pass) && $pass !== '') {
        save_setting('smtp_pass', $pass);
    }
    if (isset($_POST['smtp_pass_clear'])) {
        save_setting('smtp_pass', '');
    }
    flash('success', 'Einstellungen gespeichert.');
    redirect('/admin/einstellungen');
}

function admin_settings_testmail(): void
{
    $admin = require_admin();
    $ok = send_mail($admin['email'], $admin['name'], 'Test-E-Mail – ' . setting('site_name', 'Wunschliste'), "Hallo,\n\ndie E-Mail-Einstellungen funktionieren.\n");
    flash($ok ? 'success' : 'error', $ok
        ? 'Test-E-Mail an ' . $admin['email'] . ' verschickt.'
        : 'Test-E-Mail konnte nicht verschickt werden. Details stehen im PHP-Fehlerlog des Servers.');
    redirect('/admin/einstellungen');
}
