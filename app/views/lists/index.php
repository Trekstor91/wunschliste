<div class="page-head">
  <h1 class="page-title">Meine Listen</h1>
  <a class="btn btn-gold" href="<?= e(url('/listen/neu')) ?>"><?= icon('plus', 18) ?> Neue Liste</a>
</div>

<?php if (!$lists): ?>
  <section class="glass center-text empty">
    <div class="big-icon"><?= icon('gift', 34) ?></div>
    <h2>Noch keine Wunschliste</h2>
    <p class="muted">Lege eine Liste an, z. B. für deinen Geburtstag oder Weihnachten, und teile sie per Link.</p>
    <a class="btn btn-gold" href="<?= e(url('/listen/neu')) ?>">Erste Liste anlegen</a>
  </section>
<?php else: ?>
  <div class="list-cards">
    <?php foreach ($lists as $l): ?>
      <a class="glass list-card" href="<?= e(url('/listen/' . $l['id'])) ?>">
        <span class="list-card-icon"><?= icon('gift', 28) ?></span>
        <span class="list-card-body">
          <?php if ($l['occasion'] || $l['event_date']): ?>
            <span class="eyebrow"><?= e(trim(($l['occasion'] ?? '') . ($l['occasion'] && $l['event_date'] ? ' · ' : '') . format_date($l['event_date']))) ?></span>
          <?php endif; ?>
          <span class="list-card-title"><?= e($l['title']) ?></span>
          <span class="muted small"><?= (int) $l['wish_count'] ?> <?= (int) $l['wish_count'] === 1 ? 'Wunsch' : 'Wünsche' ?></span>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
