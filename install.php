<?php
/**
 * Wunschliste – Installations-Assistent
 * Legt app/config.php an, erstellt die Tabellen und das erste Admin-Konto.
 * Nach erfolgreicher Installation sperrt sich der Assistent selbst (config.php existiert).
 * Lösche diese Datei danach trotzdem vom Server.
 */
declare(strict_types=1);

$configFile = __DIR__ . '/app/config.php';
$errors = [];
$done = false;

function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$checks = [
    'PHP 8.1 oder neuer'           => version_compare(PHP_VERSION, '8.1.0', '>='),
    'PDO MySQL'                    => extension_loaded('pdo_mysql'),
    'mbstring'                     => extension_loaded('mbstring'),
    'fileinfo (Bild-Uploads)'      => extension_loaded('fileinfo'),
    'Ordner app/ beschreibbar'     => is_writable(__DIR__ . '/app'),
    'Ordner uploads/ beschreibbar' => is_dir(__DIR__ . '/uploads') && is_writable(__DIR__ . '/uploads'),
];
$optional = [
    'cURL (Daten aus Shop-Links holen)' => extension_loaded('curl'),
    'GD (Bilder verkleinern)'           => extension_loaded('gd'),
    'DOM (Shop-Seiten auslesen)'        => extension_loaded('dom'),
];

if (is_file($configFile)) {
    $locked = true;
} else {
    $locked = false;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $in = fn($k) => trim((string) ($_POST[$k] ?? ''));
        $db = ['host' => $in('db_host') ?: 'localhost', 'port' => (int) ($in('db_port') ?: 3306), 'name' => $in('db_name'), 'user' => $in('db_user'), 'pass' => (string) ($_POST['db_pass'] ?? '')];
        $siteName = $in('site_name') ?: 'Wunschliste';
        $name = $in('admin_name');
        $email = mb_strtolower($in('admin_email'));
        $pw = (string) ($_POST['admin_pass'] ?? '');
        $pw2 = (string) ($_POST['admin_pass2'] ?? '');
        $pretty = isset($_POST['pretty_urls']);

        if (in_array(false, $checks, true)) { $errors[] = 'Bitte zuerst die Voraussetzungen erfüllen.'; }
        if ($db['name'] === '' || $db['user'] === '') { $errors[] = 'Datenbankname und Benutzer sind Pflicht.'; }
        if ($name === '') { $errors[] = 'Bitte einen Namen für das Admin-Konto angeben.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Bitte eine gültige E-Mail-Adresse angeben.'; }
        if (mb_strlen($pw) < 8) { $errors[] = 'Das Passwort muss mindestens 8 Zeichen lang sein.'; }
        if ($pw !== $pw2) { $errors[] = 'Die Passwörter stimmen nicht überein.'; }

        if (!$errors) {
            try {
                $pdo = new PDO(
                    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['name']),
                    $db['user'], $db['pass'],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                $sql = file_get_contents(__DIR__ . '/app/schema.sql');
                foreach (array_filter(array_map('trim', explode(';', preg_replace('/^--.*$/m', '', $sql)))) as $stmt) {
                    $pdo->exec($stmt);
                }
                if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
                    $errors[] = 'In dieser Datenbank gibt es schon Nutzer. Die Tabellen wurden nicht verändert. Lege app/config.php von Hand an oder nutze eine leere Datenbank.';
                } else {
                    $st = $pdo->prepare('INSERT INTO users (name, email, password_hash, is_admin, is_active) VALUES (?, ?, ?, 1, 1)');
                    $st->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
                    $st = $pdo->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
                    $st->execute(['site_name', $siteName]);
                    $st->execute(['mail_transport', 'mail']);

                    $config = "<?php\n// Erzeugt von install.php am " . date('d.m.Y H:i') . "\nreturn " . var_export([
                        'db'          => $db,
                        'pretty_urls' => $pretty,
                        'base_url'    => '',
                        'debug'       => false,
                    ], true) . ";\n";
                    if (file_put_contents($configFile, $config, LOCK_EX) === false) {
                        $errors[] = 'app/config.php konnte nicht geschrieben werden. Prüfe die Schreibrechte.';
                    } else {
                        @chmod($configFile, 0640);
                        $done = true;
                    }
                }
            } catch (PDOException $e) {
                $errors[] = 'Datenbank-Fehler: ' . $e->getMessage();
            }
        }
    }
}
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/.');
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Installation – Wunschliste</title>
<link rel="stylesheet" href="assets/app.css">
</head>
<body>
<div class="glow" aria-hidden="true"><span class="g1"></span><span class="g2"></span><span class="g3"></span></div>
<main class="container main">
  <p class="brand" style="margin: 20px 0">wunsch<span>liste</span></p>

<?php if ($locked && !$done): ?>
  <section class="glass narrow-wide">
    <h1>Bereits installiert</h1>
    <p class="muted">Die Wunschliste ist schon eingerichtet. Bitte lösche <strong>install.php</strong> vom Server.</p>
    <a class="btn btn-gold" href="<?= h($base) ?>/">Zur Wunschliste</a>
  </section>
<?php elseif ($done): ?>
  <section class="glass narrow-wide">
    <h1>Fertig!</h1>
    <p>Die Wunschliste ist eingerichtet und dein Admin-Konto angelegt.</p>
    <div class="alert alert-info">Wichtig: Lösche jetzt die Datei <strong>install.php</strong> vom Server.</div>
    <a class="btn btn-gold" href="<?= h($base) ?>/<?= isset($_POST['pretty_urls']) ? 'login' : 'index.php/login' ?>">Zur Anmeldung</a>
  </section>
<?php else: ?>
  <section class="glass narrow-wide">
    <h1>Installation</h1>
    <h2>Voraussetzungen</h2>
    <ul class="plain-list">
      <?php foreach ($checks as $label => $ok): ?><li><?= $ok ? '✔' : '✘' ?> <?= h($label) ?></li><?php endforeach; ?>
      <?php foreach ($optional as $label => $ok): ?><li class="muted"><?= $ok ? '✔' : '–' ?> <?= h($label) ?> <small>(optional)</small></li><?php endforeach; ?>
    </ul>
  </section>

  <?php foreach ($errors as $err): ?><div class="alert alert-error narrow-wide"><?= h($err) ?></div><?php endforeach; ?>

  <form method="post" class="form narrow-wide" autocomplete="off">
    <section class="glass">
      <h2>Datenbank (MySQL / MariaDB)</h2>
      <p class="muted small">Die Zugangsdaten findest du im Kundenbereich deines Webhosters. Die Datenbank muss schon existieren.</p>
      <div class="field-row">
        <label class="field"><span>Server</span><input type="text" name="db_host" value="<?= h($_POST['db_host'] ?? 'localhost') ?>" required></label>
        <label class="field"><span>Port</span><input type="number" name="db_port" value="<?= h($_POST['db_port'] ?? '3306') ?>"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>Datenbankname</span><input type="text" name="db_name" value="<?= h($_POST['db_name'] ?? '') ?>" required></label>
        <label class="field"><span>Benutzer</span><input type="text" name="db_user" value="<?= h($_POST['db_user'] ?? '') ?>" required></label>
      </div>
      <label class="field"><span>Passwort</span><input type="password" name="db_pass"></label>
    </section>
    <section class="glass">
      <h2>Dein Admin-Konto</h2>
      <label class="field"><span>Name der Seite</span><input type="text" name="site_name" value="<?= h($_POST['site_name'] ?? 'Wunschliste') ?>"></label>
      <div class="field-row">
        <label class="field"><span>Dein Name</span><input type="text" name="admin_name" value="<?= h($_POST['admin_name'] ?? '') ?>" required></label>
        <label class="field"><span>E-Mail</span><input type="email" name="admin_email" value="<?= h($_POST['admin_email'] ?? '') ?>" required></label>
      </div>
      <div class="field-row">
        <label class="field"><span>Passwort (mind. 8 Zeichen)</span><input type="password" name="admin_pass" minlength="8" required autocomplete="new-password"></label>
        <label class="field"><span>Passwort wiederholen</span><input type="password" name="admin_pass2" minlength="8" required autocomplete="new-password"></label>
      </div>
      <label class="check"><input type="checkbox" name="pretty_urls" value="1" <?= ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !isset($_POST['pretty_urls']) ? '' : 'checked' ?>> Schöne Adressen (benötigt mod_rewrite; bei Problemen abwählen)</label>
    </section>
    <button class="btn btn-gold" type="submit">Jetzt installieren</button>
  </form>
<?php endif; ?>
</main>
</body>
</html>
