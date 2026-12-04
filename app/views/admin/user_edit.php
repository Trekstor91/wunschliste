<?php $self = (int) $user['id'] === (int) current_user()['id']; ?>
<a class="back-link" href="<?= e(url('/admin/nutzer')) ?>"><?= icon('back', 18) ?> Alle Nutzer</a>
<h1 class="page-title"><?= e($user['name']) ?></h1>
<div class="cols-2">
  <section class="glass">
    <h2>Profil &amp; Rechte</h2>
    <form method="post" action="<?= e(url('/admin/nutzer/' . $user['id'])) ?>" class="form">
      <?= csrf_field() ?>
      <label class="field"><span>Name</span><input type="text" name="name" value="<?= e($user['name']) ?>" maxlength="100" required></label>
      <label class="field"><span>E-Mail</span><input type="email" name="email" value="<?= e($user['email']) ?>" maxlength="190" required></label>
      <label class="check"><input type="checkbox" name="is_active" value="1" <?= (int) $user['is_active'] === 1 ? 'checked' : '' ?> <?= $self ? 'disabled' : '' ?>> Konto aktiv (gesperrte Nutzer können sich nicht anmelden, ihre Listen sind nicht erreichbar)</label>
      <label class="check"><input type="checkbox" name="is_admin" value="1" <?= (int) $user['is_admin'] === 1 ? 'checked' : '' ?> <?= $self ? 'disabled' : '' ?>> Admin-Rechte</label>
      <?php if ($self): ?><p class="hint">Deine eigenen Rechte kannst du hier nicht ändern.</p><?php endif; ?>
      <button class="btn btn-gold" type="submit">Speichern</button>
    </form>
  </section>
  <section class="glass">
    <h2>Passwort</h2>
    <form method="post" action="<?= e(url('/admin/nutzer/' . $user['id'] . '/reset-link')) ?>" class="form">
      <?= csrf_field() ?>
      <p class="muted small">Schickt einen Link an <?= e($user['email']) ?>, mit dem ein neues Passwort festgelegt werden kann.</p>
      <button class="btn btn-mint" type="submit">Reset-Link per E-Mail senden</button>
    </form>
    <hr>
    <form method="post" action="<?= e(url('/admin/nutzer/' . $user['id'] . '/passwort')) ?>" class="form">
      <?= csrf_field() ?>
      <label class="field"><span>Oder neues Passwort direkt setzen</span><input type="text" name="password" minlength="8" autocomplete="off" required></label>
      <button class="btn btn-ghost" type="submit">Passwort setzen</button>
    </form>
  </section>
</div>

<section class="glass">
  <h2>Listen von <?= e($user['name']) ?></h2>
  <?php if (!$lists): ?>
    <p class="muted">Keine Listen.</p>
  <?php else: ?>
    <ul class="plain-list">
      <?php foreach ($lists as $l): ?>
        <li><a href="<?= e(url('/listen/' . $l['id'])) ?>"><?= e($l['title']) ?></a> <span class="muted small"><?= e(format_date($l['event_date'])) ?></span></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<?php if (!$self): ?>
<section class="glass danger-zone">
  <h2>Nutzer löschen</h2>
  <p class="muted small">Löscht das Konto mit allen Listen, Wünschen und Reservierungen darauf.</p>
  <form method="post" action="<?= e(url('/admin/nutzer/' . $user['id'] . '/loeschen')) ?>" data-confirm="<?= e($user['name']) ?> und alle Listen endgültig löschen?">
    <?= csrf_field() ?>
    <button class="btn btn-danger" type="submit"><?= icon('trash', 18) ?> Nutzer löschen</button>
  </form>
</section>
<?php endif; ?>
