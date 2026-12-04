<section class="glass narrow">
  <h1>Neues Passwort</h1>
  <p class="muted">Hallo <?= e($reset['name']) ?>, lege hier dein neues Passwort fest.</p>
  <form method="post" action="<?= e(url('/passwort-zuruecksetzen/' . $token)) ?>" class="form">
    <?= csrf_field() ?>
    <label class="field">
      <span>Neues Passwort <small>(mind. 8 Zeichen)</small></span>
      <input type="password" name="password" minlength="8" autocomplete="new-password" required autofocus>
    </label>
    <label class="field">
      <span>Passwort wiederholen</span>
      <input type="password" name="password2" minlength="8" autocomplete="new-password" required>
    </label>
    <button class="btn btn-gold btn-block" type="submit">Passwort speichern</button>
  </form>
</section>
