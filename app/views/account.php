<h1 class="page-title">Mein Konto</h1>
<div class="cols-2">
  <section class="glass">
    <h2>Profil</h2>
    <form method="post" action="<?= e(url('/konto')) ?>" class="form">
      <?= csrf_field() ?>
      <label class="field">
        <span>Name</span>
        <input type="text" name="name" value="<?= e($user['name']) ?>" maxlength="100" required>
      </label>
      <label class="field">
        <span>E-Mail</span>
        <input type="email" name="email" value="<?= e($user['email']) ?>" maxlength="190" required>
      </label>
      <label class="field">
        <span>Aktuelles Passwort <small>(nur nötig, wenn du die E-Mail änderst)</small></span>
        <input type="password" name="current_password" autocomplete="current-password">
      </label>
      <button class="btn btn-gold" type="submit">Speichern</button>
    </form>
  </section>
  <section class="glass">
    <h2>Passwort ändern</h2>
    <form method="post" action="<?= e(url('/konto/passwort')) ?>" class="form">
      <?= csrf_field() ?>
      <label class="field">
        <span>Aktuelles Passwort</span>
        <input type="password" name="current_password" autocomplete="current-password" required>
      </label>
      <label class="field">
        <span>Neues Passwort <small>(mind. 8 Zeichen)</small></span>
        <input type="password" name="password" minlength="8" autocomplete="new-password" required>
      </label>
      <label class="field">
        <span>Neues Passwort wiederholen</span>
        <input type="password" name="password2" minlength="8" autocomplete="new-password" required>
      </label>
      <button class="btn btn-ghost" type="submit">Passwort ändern</button>
    </form>
  </section>
</div>
