<?php
declare(strict_types=1);

function guest_list(string $token): void
{
    $list = find_list_by_token($token);
    if (!$list) {
        http_response_code(404);
        view('error', [
            'title'   => 'Liste nicht gefunden',
            'message' => 'Diese Wunschliste gibt es nicht oder der Link wurde erneuert. Frag am besten nach dem aktuellen Link.',
        ]);
        return;
    }
    $u = current_user();
    // Der Besitzer sieht seine eigene Liste ohne Reservierungen – die Überraschung bleibt erhalten.
    $isOwner = $u !== null && (int) $u['id'] === (int) $list['user_id'];
    $wishes = list_wishes((int) $list['id']);
    $res = $isOwner ? [] : reservations_by_wish((int) $list['id']);

    $statuses = [];
    $taken = 0;
    foreach ($wishes as $w) {
        $s = wish_status($w, $res[(int) $w['id']] ?? null);
        $statuses[(int) $w['id']] = $s;
        if ($w['type'] === 'normal' && !$s['available']) {
            $taken++;
        }
    }

    header('X-Robots-Tag: noindex, nofollow');
    view('guest/list', [
        'title'    => $list['title'],
        'list'     => $list,
        'wishes'   => $wishes,
        'statuses' => $statuses,
        'taken'    => $taken,
        'isOwner'  => $isOwner,
        'noindex'  => true,
    ]);
}

function guest_reserve(string $token): void
{
    $list = find_list_by_token($token);
    if (!$list) {
        not_found();
    }
    $back = '/l/' . $token;
    $u = current_user();
    if ($u !== null && (int) $u['id'] === (int) $list['user_id']) {
        flash('info', 'Das ist deine eigene Liste – hier kannst du nichts reservieren.');
        redirect($back);
    }

    $name = str_limit(preg_replace('/\s+/u', ' ', post('guest_name')), 100);
    $wishId = (int) post('wish_id');
    $qty = (int) post('quantity', '1');

    if (post('website') !== '') {
        // Honigtopf-Feld: von Bots ausgefüllt
        redirect($back);
    }
    if ($name === '') {
        flash('error', 'Bitte gib deinen Namen an, damit die anderen wissen, wer etwas besorgt.');
        redirect($back . '#wunsch-' . $wishId);
    }
    if (!rate_limit_ok('reserve:' . client_ip(), 40, 3600)) {
        flash('error', 'Zu viele Reservierungen in kurzer Zeit. Bitte später noch einmal versuchen.');
        redirect($back);
    }

    $error = reserve_wish($wishId, (int) $list['id'], $name, $qty);
    if ($error) {
        flash('error', $error);
    } else {
        $_SESSION['guest_name'] = $name;
        $wish = find_wish($wishId);
        $msg = match ($wish['type'] ?? 'normal') {
            'group'     => 'Du bist beim Gruppengeschenk „' . $wish['title'] . '“ dabei. Sprecht euch am besten direkt ab.',
            'unlimited' => 'Super! „' . $wish['title'] . '“ ist für dich eingetragen.',
            default     => '„' . ($wish['title'] ?? '') . '“ ist jetzt für dich reserviert. Danke!',
        };
        flash('success', $msg . ' Falls du dich vertan hast, kann der Admin die Reservierung wieder aufheben.');
    }
    redirect($back . '#wunsch-' . $wishId);
}
