<?php
declare(strict_types=1);

function lists_index(): void
{
    $u = require_login();
    $lists = q_all(
        'SELECT l.*, (SELECT COUNT(*) FROM wishes w WHERE w.list_id = l.id) AS wish_count,
                (SELECT w.id FROM wishes w WHERE w.list_id = l.id ORDER BY w.sort_order, w.id LIMIT 1) AS first_wish
         FROM lists l WHERE l.user_id = ? ORDER BY (l.event_date IS NULL), l.event_date ASC, l.created_at DESC',
        [$u['id']]
    );
    view('lists/index', ['title' => 'Meine Listen', 'lists' => $lists]);
}

/** Lädt eine Liste und prüft, ob der aktuelle Nutzer sie bearbeiten darf */
function editable_list(string $id): array
{
    require_login();
    $list = find_list((int) $id);
    if (!$list) {
        not_found();
    }
    if (!can_edit_list($list)) {
        forbidden();
    }
    return $list;
}

function read_list_form(): array
{
    $data = [
        'title'       => str_limit(post('title'), 150),
        'occasion'    => str_limit(post('occasion'), 100),
        'event_date'  => post('event_date'),
        'description' => str_limit(post('description'), 2000),
    ];
    $error = null;
    if ($data['title'] === '') {
        $error = 'Bitte gib der Liste einen Namen.';
    }
    if ($data['event_date'] !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $data['event_date']);
        if (!$d || $d->format('Y-m-d') !== $data['event_date']) {
            $error = 'Das Datum ist ungültig.';
        }
    }
    return [$data, $error];
}

function list_create_form(): void
{
    require_login();
    view('lists/form', ['title' => 'Neue Liste', 'list' => null]);
}

function list_create_submit(): void
{
    $u = require_login();
    [$data, $error] = read_list_form();
    if ($error) {
        remember_input($data);
        flash('error', $error);
        redirect('/listen/neu');
    }
    q(
        'INSERT INTO lists (user_id, title, occasion, event_date, description, share_token) VALUES (?, ?, ?, ?, ?, ?)',
        [$u['id'], $data['title'], $data['occasion'] ?: null, $data['event_date'] ?: null, $data['description'] ?: null, new_share_token()]
    );
    $id = (int) db()->lastInsertId();
    flash('success', 'Liste angelegt. Füge jetzt deine Wünsche hinzu.');
    redirect('/listen/' . $id);
}

function list_show(string $id): void
{
    $list = editable_list($id);
    $wishes = list_wishes((int) $list['id']);
    $u = current_user();
    view('lists/show', [
        'title'      => $list['title'],
        'list'       => $list,
        'wishes'     => $wishes,
        'foreign'    => (int) $list['user_id'] !== (int) $u['id'],
    ]);
}

function list_edit_form(string $id): void
{
    $list = editable_list($id);
    view('lists/form', ['title' => 'Liste bearbeiten', 'list' => $list]);
}

function list_edit_submit(string $id): void
{
    $list = editable_list($id);
    [$data, $error] = read_list_form();
    if ($error) {
        remember_input($data);
        flash('error', $error);
        redirect('/listen/' . $list['id'] . '/bearbeiten');
    }
    q(
        'UPDATE lists SET title = ?, occasion = ?, event_date = ?, description = ? WHERE id = ?',
        [$data['title'], $data['occasion'] ?: null, $data['event_date'] ?: null, $data['description'] ?: null, $list['id']]
    );
    flash('success', 'Liste gespeichert.');
    redirect('/listen/' . $list['id']);
}

function list_delete(string $id): void
{
    $list = editable_list($id);
    foreach (q_all('SELECT image_path FROM wishes WHERE list_id = ?', [$list['id']]) as $w) {
        delete_uploaded_image($w['image_path']);
    }
    q('DELETE FROM lists WHERE id = ?', [$list['id']]);
    flash('success', 'Die Liste „' . $list['title'] . '“ wurde gelöscht.');
    redirect(is_admin() && (int) $list['user_id'] !== (int) current_user()['id'] ? '/admin/listen' : '/listen');
}

function list_new_link(string $id): void
{
    $list = editable_list($id);
    q('UPDATE lists SET share_token = ? WHERE id = ?', [new_share_token(), $list['id']]);
    flash('success', 'Neuer Link erstellt. Der alte Link funktioniert nicht mehr.');
    redirect('/listen/' . $list['id']);
}

function list_reorder(string $id): void
{
    $list = editable_list($id);
    $raw = json_decode(file_get_contents('php://input') ?: '[]', true);
    $ids = is_array($raw['ids'] ?? null) ? $raw['ids'] : [];
    $valid = array_map('intval', array_column(q_all('SELECT id FROM wishes WHERE list_id = ?', [$list['id']]), 'id'));
    $pos = 0;
    foreach ($ids as $wid) {
        $wid = (int) $wid;
        if (in_array($wid, $valid, true)) {
            q('UPDATE wishes SET sort_order = ? WHERE id = ? AND list_id = ?', [++$pos, $wid, $list['id']]);
        }
    }
    json_response(['ok' => true]);
}

/* ---------- Wünsche ---------- */

function read_wish_form(?array $existing): array
{
    $type = post('type', 'normal');
    if (!array_key_exists($type, WISH_TYPES)) {
        $type = 'normal';
    }
    $priceRaw = post('price');
    $data = [
        'title'     => str_limit(post('title'), 200),
        'url'       => post('url'),
        'price'     => $priceRaw === '' ? null : parse_price($priceRaw),
        'image_url' => post('image_url'),
        'type'      => $type,
        'quantity'  => $type === 'normal' ? max(1, min(999, (int) post('quantity', '1'))) : 1,
    ];
    $error = null;
    if ($data['title'] === '') {
        $error = 'Bitte gib dem Wunsch einen Titel.';
    } elseif ($data['url'] !== '' && !valid_http_url($data['url'])) {
        $error = 'Der Shop-Link ist ungültig. Er muss mit http:// oder https:// beginnen.';
    } elseif ($priceRaw !== '' && $data['price'] === null) {
        $error = 'Der Preis ist ungültig (Beispiel: 24,95).';
    } elseif ($data['image_url'] !== '' && !valid_http_url($data['image_url'])) {
        $error = 'Die Bild-URL ist ungültig.';
    }
    return [$data, $error];
}

function wish_create_form(string $listId): void
{
    $list = editable_list($listId);
    view('wishes/form', ['title' => 'Neuer Wunsch', 'list' => $list, 'wish' => null]);
}

function wish_create_submit(string $listId): void
{
    $list = editable_list($listId);
    [$data, $error] = read_wish_form(null);
    [$file, $uploadError] = $error ? [null, null] : store_uploaded_image('image');
    $error = $error ?? $uploadError;
    if ($error) {
        remember_input($_POST);
        flash('error', $error);
        redirect('/listen/' . $list['id'] . '/wunsch/neu');
    }
    $sort = (int) q_value('SELECT COALESCE(MAX(sort_order),0) + 1 FROM wishes WHERE list_id = ?', [$list['id']]);
    q(
        'INSERT INTO wishes (list_id, title, url, price, image_path, image_url, type, quantity, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $list['id'], $data['title'], $data['url'] ?: null, $data['price'],
            $file, $file ? null : ($data['image_url'] ?: null), $data['type'], $data['quantity'], $sort,
        ]
    );
    flash('success', 'Wunsch hinzugefügt.');
    redirect(isset($_POST['add_another']) ? '/listen/' . $list['id'] . '/wunsch/neu' : '/listen/' . $list['id']);
}

function editable_wish(string $id): array
{
    require_login();
    $wish = find_wish((int) $id);
    if (!$wish) {
        not_found();
    }
    $list = find_list((int) $wish['list_id']);
    if (!$list || !can_edit_list($list)) {
        forbidden();
    }
    return [$wish, $list];
}

function wish_edit_form(string $id): void
{
    [$wish, $list] = editable_wish($id);
    view('wishes/form', ['title' => 'Wunsch bearbeiten', 'list' => $list, 'wish' => $wish]);
}

function wish_edit_submit(string $id): void
{
    [$wish, $list] = editable_wish($id);
    [$data, $error] = read_wish_form($wish);
    [$file, $uploadError] = $error ? [null, null] : store_uploaded_image('image');
    $error = $error ?? $uploadError;
    if ($error) {
        remember_input($_POST);
        flash('error', $error);
        redirect('/wunsch/' . $wish['id'] . '/bearbeiten');
    }

    $imagePath = $wish['image_path'];
    $imageUrl = $data['image_url'] ?: null;
    if ($file) {
        delete_uploaded_image($imagePath);
        $imagePath = $file;
        $imageUrl = null;
    } elseif (isset($_POST['remove_image'])) {
        delete_uploaded_image($imagePath);
        $imagePath = null;
        $imageUrl = null;
    } elseif ($imageUrl && $imagePath) {
        // Neue Bild-URL ersetzt ein hochgeladenes Bild
        delete_uploaded_image($imagePath);
        $imagePath = null;
    }

    q(
        'UPDATE wishes SET title = ?, url = ?, price = ?, image_path = ?, image_url = ?, type = ?, quantity = ? WHERE id = ?',
        [$data['title'], $data['url'] ?: null, $data['price'], $imagePath, $imagePath ? null : $imageUrl, $data['type'], $data['quantity'], $wish['id']]
    );
    flash('success', 'Wunsch gespeichert.');
    redirect('/listen/' . $list['id']);
}

function wish_delete(string $id): void
{
    [$wish, $list] = editable_wish($id);
    delete_uploaded_image($wish['image_path']);
    q('DELETE FROM wishes WHERE id = ?', [$wish['id']]);
    flash('success', 'Wunsch gelöscht.');
    redirect('/listen/' . $list['id']);
}

function api_link_info(): void
{
    $u = require_login();
    if (!rate_limit_ok('linkinfo:' . $u['id'], 30, 600)) {
        json_response(['error' => 'Zu viele Abfragen. Bitte kurz warten.'], 429);
    }
    $raw = json_decode(file_get_contents('php://input') ?: '{}', true);
    $url = is_array($raw) && is_string($raw['url'] ?? null) ? trim($raw['url']) : '';
    $info = fetch_link_info($url);
    json_response($info);
}
