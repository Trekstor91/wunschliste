<h1 class="page-title">Einstellungen</h1>
<?php require __DIR__ . '/_nav.php'; ?>
<form method="post" action="<?= e(url('/admin/einstellungen')) ?>" class="form" autocomplete="off">
  <?= csrf_field() ?>
  <section class="glass">
    <h2>Allgemein</h2>
    <div class="field-row">
      <label class="field"><span>Name der Seite</span><input type="text" name="site_name" value="<?= e($values['site_name'] ?: 'Wunschliste') ?>" maxlength="60"></label>
      <label class="field"><span>Basis-URL <small>(optional, z. B. https://wunsch.example.de)</small></span><input type="url" name="base_url" value="<?= e($values['base_url']) ?>" placeholder="automatisch: <?= e(base_url()) ?>"></label>
    </div>
    <p class="hint">Die Basis-URL wird für Links in E-Mails und zum Teilen benutzt. Leer lassen, wenn sie automatisch richtig erkannt wird.</p>
  </section>

  <section class="glass">
    <h2>E-Mail-Versand</h2>
    <p class="muted small">Wird für Einladungen und „Passwort vergessen“ gebraucht. Bei den meisten Webhostern funktioniert „PHP mail()“ ohne weitere Einstellungen. Zuverlässiger ist SMTP mit einem Postfach deines Anbieters.</p>
    <div class="field-row">
      <label class="field"><span>Versandart</span>
        <select name="mail_transport" data-transport>
          <option value="mail" <?= $values['mail_transport'] !== 'smtp' ? 'selected' : '' ?>>PHP mail() des Servers</option>
          <option value="smtp" <?= $values['mail_transport'] === 'smtp' ? 'selected' : '' ?>>SMTP</option>
        </select>
      </label>
      <label class="field"><span>Absender-Adresse</span><input type="email" name="mail_from" value="<?= e($values['mail_from']) ?>" placeholder="z. B. wunschliste@deine-domain.de"></label>
      <label class="field"><span>Absender-Name</span><input type="text" name="mail_from_name" value="<?= e($values['mail_from_name']) ?>" placeholder="Wunschliste"></label>
    </div>
    <div data-smtp-fields>
      <div class="field-row">
        <label class="field"><span>SMTP-Server</span><input type="text" name="smtp_host" value="<?= e($values['smtp_host']) ?>" placeholder="z. B. smtp.example.de"></label>
        <label class="field"><span>Port</span><input type="number" name="smtp_port" value="<?= e($values['smtp_port'] ?: '587') ?>" min="1" max="65535"></label>
        <label class="field"><span>Verschlüsselung</span>
          <select name="smtp_encryption">
            <option value="tls" <?= ($values['smtp_encryption'] ?: 'tls') === 'tls' ? 'selected' : '' ?>>STARTTLS (meist Port 587)</option>
            <option value="ssl" <?= $values['smtp_encryption'] === 'ssl' ? 'selected' : '' ?>>SSL/TLS (meist Port 465)</option>
            <option value="none" <?= $values['smtp_encryption'] === 'none' ? 'selected' : '' ?>>Keine</option>
          </select>
        </label>
      </div>
      <div class="field-row">
        <label class="field"><span>Benutzername</span><input type="text" name="smtp_user" value="<?= e($values['smtp_user']) ?>" autocomplete="off"></label>
        <label class="field"><span>Passwort <?= $values['smtp_pass_set'] ? '<small>(gespeichert – leer lassen, um es zu behalten)</small>' : '' ?></span><input type="password" name="smtp_pass" autocomplete="new-password"></label>
      </div>
      <?php if ($values['smtp_pass_set']): ?><label class="check"><input type="checkbox" name="smtp_pass_clear" value="1"> Gespeichertes SMTP-Passwort löschen</label><?php endif; ?>
    </div>
  </section>
  <div class="form-actions">
    <button class="btn btn-gold" type="submit">Einstellungen speichern</button>
  </div>
</form>

<section class="glass">
  <h2>Test</h2>
  <form method="post" action="<?= e(url('/admin/einstellungen/testmail')) ?>">
    <?= csrf_field() ?>
    <p class="muted small">Schickt eine Test-E-Mail an deine eigene Adresse. Erst speichern, dann testen.</p>
    <button class="btn btn-mint" type="submit">Test-E-Mail senden</button>
  </form>
</section>
