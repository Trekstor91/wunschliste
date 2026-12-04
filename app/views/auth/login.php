<section class="glass narrow">
  <div class="big-icon"><?= icon('gift', 34) ?></div>
  <h1>Willkommen zurück</h1>
  <p class="muted">Melde dich an, um deine Wunschlisten zu verwalten.</p>
  <form method="post" action="<?= e(url('/login')) ?>" class="form">
    <?= csrf_field() ?>
    <label class="field">
      <span>E-Mail</span>
      <input type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required autofocus>
    </label>
    <label class="field">
      <span>Passwort</span>
      <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <button class="btn btn-gold btn-block" type="submit">Anmelden</button>
  </form>
  <p class="small center-text"><a href="<?= e(url('/passwort-vergessen')) ?>">Passwort vergessen?</a></p>
  <p class="small muted center-text">Noch kein Konto? Die Registrierung ist nur mit Einladung möglich.</p>
</section>
