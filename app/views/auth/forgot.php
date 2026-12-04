<section class="glass narrow">
  <h1>Passwort vergessen</h1>
  <p class="muted">Gib deine E-Mail-Adresse ein. Wir schicken dir einen Link, mit dem du ein neues Passwort festlegen kannst.</p>
  <form method="post" action="<?= e(url('/passwort-vergessen')) ?>" class="form">
    <?= csrf_field() ?>
    <label class="field">
      <span>E-Mail</span>
      <input type="email" name="email" autocomplete="email" required autofocus>
    </label>
    <button class="btn btn-gold btn-block" type="submit">Link anfordern</button>
  </form>
  <p class="small center-text"><a href="<?= e(url('/login')) ?>">Zurück zur Anmeldung</a></p>
</section>
