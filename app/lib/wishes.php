<?php
declare(strict_types=1);

const WISH_TYPES = [
    'normal'    => 'Normaler Wunsch',
    'group'     => 'Gruppengeschenk',
    'unlimited' => 'Unbegrenzt schenkbar (z. B. Gutschein)',
];

function find_list(int $id): ?array
{
    return q_one('SELECT l.*, u.name AS owner_name FROM lists l JOIN users u ON u.id = l.user_id WHERE l.id = ?', [$id]);
}

function find_list_by_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }
    return q_one(
        'SELECT l.*, u.name AS owner_name FROM lists l JOIN users u ON u.id = l.user_id
         WHERE l.share_token = ? AND u.is_active = 1',
        [$token]
    );
}

function find_wish(int $id): ?array
{
    return q_one('SELECT * FROM wishes WHERE id = ?', [$id]);
}

function list_wishes(int $listId): array
{
    return q_all('SELECT * FROM wishes WHERE list_id = ? ORDER BY sort_order ASC, id ASC', [$listId]);
}

/**
 * Reservierungen pro Wunsch einer Liste.
 * @return array<int, array{count:int, reserved:int, names:string[]}>
 */
function reservations_by_wish(int $listId): array
{
    $rows = q_all(
        'SELECT r.wish_id, r.guest_name, r.quantity FROM reservations r
         JOIN wishes w ON w.id = r.wish_id WHERE w.list_id = ? ORDER BY r.created_at ASC',
        [$listId]
    );
    $out = [];
    foreach ($rows as $r) {
        $id = (int) $r['wish_id'];
        $out[$id] = $out[$id] ?? ['count' => 0, 'reserved' => 0, 'names' => []];
        $out[$id]['count']++;
        $out[$id]['reserved'] += (int) $r['quantity'];
        $out[$id]['names'][] = $r['guest_name'] . ((int) $r['quantity'] > 1 ? ' (' . (int) $r['quantity'] . '×)' : '');
    }
    return $out;
}

/** Status eines Wunsches für die Gäste-Ansicht */
function wish_status(array $wish, ?array $res): array
{
    $res = $res ?? ['count' => 0, 'reserved' => 0, 'names' => []];
    $qty = max(1, (int) $wish['quantity']);
    $s = [
        'type'      => $wish['type'],
        'names'     => $res['names'],
        'count'     => $res['count'],
        'reserved'  => $res['reserved'],
        'quantity'  => $qty,
        'remaining' => null,
        'available' => true,
    ];
    if ($wish['type'] === 'normal') {
        $s['remaining'] = max(0, $qty - $res['reserved']);
        $s['available'] = $s['remaining'] > 0;
    }
    return $s;
}

/**
 * Reserviert einen Wunsch für einen Gast. Gibt null bei Erfolg oder eine Fehlermeldung zurück.
 */
function reserve_wish(int $wishId, int $listId, string $guestName, int $qty): ?string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $wish = q_one('SELECT * FROM wishes WHERE id = ? AND list_id = ? FOR UPDATE', [$wishId, $listId]);
        if (!$wish) {
            $pdo->rollBack();
            return 'Diesen Wunsch gibt es nicht mehr.';
        }
        if ($wish['type'] === 'normal') {
            $reserved = (int) q_value('SELECT COALESCE(SUM(quantity),0) FROM reservations WHERE wish_id = ?', [$wishId]);
            $remaining = max(1, (int) $wish['quantity']) - $reserved;
            if ($remaining <= 0) {
                $pdo->rollBack();
                return 'Dieser Wunsch wurde gerade schon von jemand anderem reserviert.';
            }
            $qty = max(1, min($qty, $remaining));
        } else {
            $qty = 1;
        }
        q('INSERT INTO reservations (wish_id, guest_name, quantity) VALUES (?, ?, ?)', [$wishId, $guestName, $qty]);
        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function new_share_token(): string
{
    return bin2hex(random_bytes(16));
}

function list_share_url(array $list): string
{
    return abs_url('/l/' . $list['share_token']);
}
