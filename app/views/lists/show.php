<?php $share = list_share_url($list); ?>
<a class="back-link" href="<?= e(url($foreign ? '/admin/listen' : '/listen')) ?>"><?= icon('back', 18) ?> <?= $foreign ? 'Alle Listen' : 'Meine Listen' ?></a>

<?php if ($foreign): ?>
  <div class="alert alert-info">Du bearbeitest als Admin die Liste von <strong><?= e($list['owner_name']) ?></strong>.</div>
<?php endif; ?>

<section class="glass head-card">
  <span class="head-card-icon"><?= icon('gift', 30) ?></span>
  <div class="head-card-body">
    <?php if ($list['occasion'] || $list['event_date']): ?>
      <span class="eyebrow"><?= e(trim(($list['occasion'] ?? '') . ($list['occasion'] && $list['event_date'] ? ' · ' : '') . format_date($list['event_date']))) ?></span>
    <?php endif; ?>
    <h1><?= e($list['title']) ?></h1>
    <span class="muted small"><?= count($wishes) ?> <?= count($wishes) === 1 ? 'Wunsch' : 'Wünsche' ?> · Reservierungen bleiben für dich geheim</span>
  </div>
  <a class="btn-icon" href="<?= e(url('/listen/' . $list['id'] . '/bearbeiten')) ?>" aria-label="Liste bearbeiten" title="Liste bearbeiten"><?= icon('edit') ?></a>
</section>

<section class="glass share-bar">
  <div class="share-text">
    <strong>Liste teilen</strong>
    <input type="text" class="share-input" value="<?= e($share) ?>" readonly aria-label="Link zur Liste" onclick="this.select()">
  </div>
  <div class="share-actions">
    <button type="button" class="btn btn-gold" data-copy="<?= e($share) ?>" data-share-title="<?= e($list['title']) ?>"><?= icon('copy', 18) ?> Link kopieren</button>
    <a class="btn btn-ghost" href="<?= e($share) ?>" target="_blank" rel="noopener"><?= icon('eye', 18) ?> Vorschau</a>
    <form method="post" action="<?= e(url('/listen/' . $list['id'] . '/neuer-link')) ?>" class="inline" data-confirm="Neuen Link erstellen? Der bisherige Link funktioniert danach nicht mehr.">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-ghost">Neuer Link</button>
    </form>
  </div>
</section>

<div class="toolbar">
  <a class="btn btn-pink" href="<?= e(url('/listen/' . $list['id'] . '/wunsch/neu')) ?>"><?= icon('plus', 18) ?> Wunsch hinzufügen</a>
  <span class="toolbar-spacer"></span>
  <?php if (count($wishes) > 1): ?><span class="muted small hide-sm">Zum Sortieren am Griff ziehen</span><?php endif; ?>
  <?php require APP_DIR . '/views/partials/view_toggle.php'; ?>
</div>

<?php if (!$wishes): ?>
  <section class="glass center-text empty">
    <p class="muted">Noch keine Wünsche auf dieser Liste.</p>
    <a class="btn btn-pink" href="<?= e(url('/listen/' . $list['id'] . '/wunsch/neu')) ?>">Ersten Wunsch hinzufügen</a>
  </section>
<?php else: ?>
  <div class="wishes" data-wishes data-sortable data-reorder-url="<?= e(url('/listen/' . $list['id'] . '/reihenfolge')) ?>">
    <?php foreach ($wishes as $wish): ?>
      <article class="wish glass" data-id="<?= (int) $wish['id'] ?>">
        <button type="button" class="drag-handle" aria-label="Verschieben (Pfeiltasten)" title="Ziehen zum Sortieren"><?= icon('drag', 18) ?></button>
        <?php require APP_DIR . '/views/partials/wish_image.php'; ?>
        <div class="wish-body">
          <h3 class="wish-title"><?= e($wish['title']) ?></h3>
          <p class="wish-meta">
            <?php if ($wish['price'] !== null): ?><span class="price"><?= e(format_price($wish['price'])) ?></span><?php endif; ?>
            <?php if ($wish['type'] === 'group'): ?><span>Gruppengeschenk</span><?php endif; ?>
            <?php if ($wish['type'] === 'unlimited'): ?><span>beliebig oft</span><?php endif; ?>
            <?php if ($wish['url']): ?><a href="<?= e($wish['url']) ?>" target="_blank" rel="noopener noreferrer nofollow" class="shop-link">Shop <?= icon('link', 14) ?></a><?php endif; ?>
          </p>
        </div>
        <div class="wish-actions">
          <a class="btn btn-ghost btn-sm" href="<?= e(url('/wunsch/' . $wish['id'] . '/bearbeiten')) ?>">Bearbeiten</a>
          <form method="post" action="<?= e(url('/wunsch/' . $wish['id'] . '/loeschen')) ?>" class="inline" data-confirm="„<?= e($wish['title']) ?>“ löschen?">
            <?= csrf_field() ?>
            <button class="btn-icon btn-icon-sm" type="submit" aria-label="Löschen" title="Löschen"><?= icon('trash', 16) ?></button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
