<?php
declare(strict_types=1);

function account_form(): void
{
    $u = require_login();
    view('account', ['title' => 'Mein Konto', 'user' => $u]);
}

function account_submit(): void
{
    $u = require_login();
    $name = str_limit(post('name'), 100);
    $email = normalize_email(post('email'));
    if ($name === '') {
        flash('error', 'Bitte gib deinen Namen ein.');
        redirect('/konto');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        flash('error', 'Bitte gib eine gültige E-Mail-Adresse ein.');
        redirect('/konto');
    }
    if ($email !== $u['email']) {
        $pw = $_POST['current_password'] ?? '';
        if (!is_string($pw) || !password_verify($pw, $u['password_hash'])) {
            flash('error', 'Zum Ändern der E-Mail-Adresse bitte dein aktuelles Passwort eingeben.');
            redirect('/konto');
        }
        if (q_value('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $u['id']])) {
            flash('error', 'Diese E-Mail-Adresse wird schon verwendet.');
            redirect('/konto');
        }
    }
    q('UPDATE users SET name = ?, email = ? WHERE id = ?', [$name, $email, $u['id']]);
    flash('success', 'Gespeichert.');
    redirect('/konto');
}

function account_password(): void
{
    $u = require_login();
    $cur = $_POST['current_password'] ?? '';
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';
    if (!is_string($cur) || !password_verify($cur, $u['password_hash'])) {
        flash('error', 'Das aktuelle Passwort ist falsch.');
        redirect('/konto');
    }
    $err = (is_string($pw) && is_string($pw2)) ? validate_password($pw, $pw2) : 'Ungültiges Passwort.';
    if ($err) {
        flash('error', $err);
        redirect('/konto');
    }
    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    session_regenerate_id(true);
    flash('success', 'Dein Passwort wurde geändert.');
    redirect('/konto');
}
