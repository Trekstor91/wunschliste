<section class="glass narrow">
  <div class="big-icon"><?= icon('gift', 34) ?></div>
  <h1>Konto anlegen</h1>
  <p class="muted">Du wurdest eingeladen. Lege dein Konto an und erstelle danach deine erste Wunschliste.</p>
  <form method="post" action="<?= e(url('/registrieren/' . $token)) ?>" class="form">
    <?= csrf_field() ?>
    <label class="field">
      <span>Dein Name</span>
      <input type="text" name="name" value="<?= e(old('name')) ?>" maxlength="100" autocomplete="name" required autofocus>
    </label>
    <label class="field">
      <span>E-Mail</span>
      <?php if (!empty($invitation['email'])): ?>
        <input type="email" value="<?= e($invitation['email']) ?>" disabled>
        <small class="hint">Die Einladung gilt für diese Adresse.</small>
      <?php else: ?>
        <input type="email" name="email" value="<?= e(old('email')) ?>" maxlength="190" autocomplete="email" required>
      <?php endif; ?>
    </label>
    <label class="field">
      <span>Passwort <small>(mind. 8 Zeichen)</small></span>
      <input type="password" name="password" minlength="8" autocomplete="new-password" required>
    </label>
    <label class="field">
      <span>Passwort wiederholen</span>
      <input type="password" name="password2" minlength="8" autocomplete="new-password" required>
    </label>
    <button class="btn btn-gold btn-block" type="submit">Konto anlegen</button>
  </form>
</section>
