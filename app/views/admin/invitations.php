<h1 class="page-title">Einladungen</h1>
<?php require __DIR__ . '/_nav.php'; ?>

<?php if ($newToken): $link = abs_url('/registrieren/' . $newToken); ?>
<section class="glass share-bar highlight">
  <div class="share-text">
    <strong>Neuer Einladungslink</strong>
    <input type="text" class="share-input" value="<?= e($link) ?>" readonly onclick="this.select()" aria-label="Einladungslink">
  </div>
  <div class="share-actions">
    <button type="button" class="btn btn-gold" data-copy="<?= e($link) ?>" data-share-title="Einladung zur Wunschliste"><?= icon('copy', 18) ?> Link kopieren</button>
  </div>
</section>
<?php endif; ?>

<section class="glass">
  <h2>Neue Einladung</h2>
  <form method="post" action="<?= e(url('/admin/einladungen')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="field-row">
      <label class="field">
        <span>E-Mail <small>(optional – bindet die Einladung an diese Adresse)</small></span>
        <input type="email" name="email" maxlength="190">
      </label>
      <label class="field">
        <span>Notiz <small>(optional, nur für dich)</small></span>
        <input type="text" name="note" maxlength="190" placeholder="z. B. Tante Anna">
      </label>
    </div>
    <div class="field-row">
      <label class="field">
        <span>Gültig für</span>
        <select name="days">
          <option value="3">3 Tage</option>
          <option value="7">7 Tage</option>
          <option value="14" selected>14 Tage</option>
          <option value="30">30 Tage</option>
          <option value="90">90 Tage</option>
        </select>
      </label>
      <label class="check align-end"><input type="checkbox" name="send_mail" value="1" checked> Link per E-Mail verschicken (wenn E-Mail angegeben)</label>
    </div>
    <button class="btn btn-gold" type="submit">Einladung erstellen</button>
  </form>
</section>

<section class="glass">
  <h2>Alle Einladungen</h2>
  <?php if (!$invitations): ?>
    <p class="muted">Noch keine Einladungen.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Für</th><th>Status</th><th>Erstellt</th><th>Gültig bis</th><th><span class="sr-only">Aktionen</span></th></tr></thead>
      <tbody>
      <?php foreach ($invitations as $inv):
          if ($inv['used_at']) { $status = 'Benutzt von ' . ($inv['used_by_name'] ?? '–'); $cls = 'badge-mint'; }
          elseif ($inv['revoked_at']) { $status = 'Widerrufen'; $cls = 'badge-dim'; }
          elseif (strtotime($inv['expires_at']) < time()) { $status = 'Abgelaufen'; $cls = 'badge-dim'; }
          else { $status = 'Offen'; $cls = 'badge-gold'; }
          $open = $status === 'Offen';
      ?>
        <tr>
          <td><?= e($inv['email'] ?: '–') ?><?php if ($inv['note']): ?><br><small class="muted"><?= e($inv['note']) ?></small><?php endif; ?></td>
          <td><span class="badge <?= $cls ?>"><?= e($status) ?></span></td>
          <td><?= e(format_date($inv['created_at'])) ?></td>
          <td><?= e(format_date($inv['expires_at'])) ?></td>
          <td class="actions">
            <?php if ($open): ?>
              <button type="button" class="btn btn-ghost btn-sm" data-copy="<?= e(abs_url('/registrieren/' . $inv['token'])) ?>"><?= icon('copy', 16) ?> Link</button>
              <form method="post" action="<?= e(url('/admin/einladungen/' . $inv['id'] . '/widerrufen')) ?>" class="inline" data-confirm="Einladung widerrufen?">
                <?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Widerrufen</button>
              </form>
            <?php else: ?>
              <form method="post" action="<?= e(url('/admin/einladungen/' . $inv['id'] . '/loeschen')) ?>" class="inline">
                <?= csrf_field() ?><button class="btn-icon btn-icon-sm" type="submit" aria-label="Eintrag löschen" title="Eintrag löschen"><?= icon('trash', 16) ?></button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
