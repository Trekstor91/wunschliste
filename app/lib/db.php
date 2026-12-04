<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config('db');
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $c['host'],
            (int) ($c['port'] ?? 3306),
            $c['name']
        );
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q_one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_value(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** Einstellungen aus der Tabelle settings (mit Cache) */
function setting(string $name, $default = null)
{
    static $cache = null;
    if ($name === '__reset__') {
        $cache = null;
        return null;
    }
    if ($cache === null) {
        $cache = [];
        try {
            foreach (q_all('SELECT name, value FROM settings') as $r) {
                $cache[$r['name']] = $r['value'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return (array_key_exists($name, $cache) && $cache[$name] !== null && $cache[$name] !== '')
        ? $cache[$name] : $default;
}

function save_setting(string $name, ?string $value): void
{
    q('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$name, $value]);
    setting('__reset__');
}

/**
 * Einfache Begrenzung: true, wenn in den letzten $seconds weniger als $max Einträge existieren.
 * Mit $hit = true wird gleichzeitig ein Eintrag gezählt.
 */
function rate_limit_ok(string $bucket, int $max, int $seconds, bool $hit = true): bool
{
    $bucket = substr($bucket, 0, 190);
    if (random_int(1, 50) === 1) {
        q('DELETE FROM rate_limits WHERE created_at < (NOW() - INTERVAL 1 DAY)');
    }
    $count = (int) q_value(
        'SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND created_at > (NOW() - INTERVAL ? SECOND)',
        [$bucket, $seconds]
    );
    if ($count >= $max) {
        return false;
    }
    if ($hit) {
        q('INSERT INTO rate_limits (bucket) VALUES (?)', [$bucket]);
    }
    return true;
}

function rate_limit_hit(string $bucket): void
{
    q('INSERT INTO rate_limits (bucket) VALUES (?)', [substr($bucket, 0, 190)]);
}

function rate_limit_clear(string $bucket): void
{
    q('DELETE FROM rate_limits WHERE bucket = ?', [substr($bucket, 0, 190)]);
}
