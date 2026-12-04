<h1 class="page-title">Admin</h1>
<?php require __DIR__ . '/_nav.php'; ?>
<div class="stats">
  <a class="glass stat" href="<?= e(url('/admin/nutzer')) ?>"><span class="stat-num"><?= $stats['users'] ?></span><span class="muted">Nutzer</span></a>
  <a class="glass stat" href="<?= e(url('/admin/listen')) ?>"><span class="stat-num"><?= $stats['lists'] ?></span><span class="muted">Listen</span></a>
  <a class="glass stat" href="<?= e(url('/admin/listen')) ?>"><span class="stat-num"><?= $stats['wishes'] ?></span><span class="muted">Wünsche</span></a>
  <a class="glass stat" href="<?= e(url('/admin/reservierungen')) ?>"><span class="stat-num"><?= $stats['reservations'] ?></span><span class="muted">Reservierungen</span></a>
  <a class="glass stat" href="<?= e(url('/admin/einladungen')) ?>"><span class="stat-num"><?= $stats['invitations'] ?></span><span class="muted">offene Einladungen</span></a>
</div>
<section class="glass">
  <h2>Schnellstart</h2>
  <div class="button-row">
    <a class="btn btn-gold" href="<?= e(url('/admin/einladungen')) ?>"><?= icon('plus', 18) ?> Jemanden einladen</a>
    <a class="btn btn-ghost" href="<?= e(url('/admin/einstellungen')) ?>">E-Mail einrichten</a>
  </div>
</section>
