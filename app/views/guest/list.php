<?php
$guestName = $_SESSION['guest_name'] ?? '';
$meta = trim(($list['occasion'] ?? '') . ($list['occasion'] && $list['event_date'] ? ' · ' : '') . format_date($list['event_date']));
?>
<?php if ($isOwner): ?>
  <div class="alert alert-info">
    Das ist deine eigene Liste, so sehen sie deine Gäste. Reservierungen werden dir nicht angezeigt – die Überraschung bleibt.
    <a href="<?= e(url('/listen/' . $list['id'])) ?>">Liste bearbeiten</a>
  </div>
<?php endif; ?>

<section class="glass head-card">
  <span class="head-card-icon"><?= icon('gift', 30) ?></span>
  <div class="head-card-body">
    <?php if ($meta !== ''): ?><span class="eyebrow"><?= e($meta) ?></span><?php endif; ?>
    <h1><?= e($list['title']) ?></h1>
    <span class="muted small">
      Wunschliste von <?= e($list['owner_name']) ?> · <?= count($wishes) ?> <?= count($wishes) === 1 ? 'Wunsch' : 'Wünsche' ?><?php if (!$isOwner && $taken > 0): ?> · <?= $taken ?> schon vergeben<?php endif; ?>
    </span>
  </div>
</section>

<?php if (!empty($list['description'])): ?>
  <section class="glass description"><?= nl2br(e($list['description'])) ?></section>
<?php endif; ?>

<?php if ($wishes): ?>
<div class="toolbar" data-guest-toolbar>
  <label class="select-wrap">
    <span class="sr-only">Sortieren</span>
    <?= icon('filter', 18) ?>
    <select data-sort>
      <option value="order">Reihenfolge der Liste</option>
      <option value="price-asc">Preis aufsteigend</option>
      <option value="price-desc">Preis absteigend</option>
      <option value="new">Neueste zuerst</option>
    </select>
  </label>
  <?php if (!$isOwner): ?>
  <div class="chips" role="group" aria-label="Filter">
    <button type="button" class="chip" data-filter="all" aria-pressed="true">Alle</button>
    <button type="button" class="chip" data-filter="free" aria-pressed="false">Noch frei</button>
  </div>
  <?php endif; ?>
  <span class="toolbar-spacer"></span>
  <?php require APP_DIR . '/views/partials/view_toggle.php'; ?>
</div>
<?php endif; ?>

<?php if (!$wishes): ?>
  <section class="glass center-text empty"><p class="muted">Auf dieser Liste stehen noch keine Wünsche.</p></section>
<?php else: ?>
<div class="wishes" data-wishes>
  <?php foreach ($wishes as $i => $wish):
      $s = $statuses[(int) $wish['id']];
      $wid = (int) $wish['id'];
  ?>
  <article class="wish glass<?= (!$isOwner && !$s['available']) ? ' is-taken' : '' ?>" id="wunsch-<?= $wid ?>"
           data-order="<?= $i ?>" data-price="<?= $wish['price'] !== null ? e($wish['price']) : '' ?>"
           data-created="<?= e(strtotime($wish['created_at'])) ?>" data-free="<?= $s['available'] ? '1' : '0' ?>">
    <?php require APP_DIR . '/views/partials/wish_image.php'; ?>
    <div class="wish-body">
      <h3 class="wish-title"><?= e($wish['title']) ?></h3>
      <p class="wish-meta">
        <?php if ($wish['price'] !== null): ?><span class="price"><?= e(format_price($wish['price'])) ?></span><?php endif; ?>
        <?php if ($wish['url']): ?><a href="<?= e($wish['url']) ?>" target="_blank" rel="noopener noreferrer nofollow" class="shop-link">Zum Shop <?= icon('link', 14) ?></a><?php endif; ?>
      </p>

      <?php if (!$isOwner): ?>
        <?php if ($wish['type'] === 'normal' && $s['quantity'] > 1): ?>
          <div class="progress" aria-hidden="true"><span style="width: <?= (int) round(min(1, $s['reserved'] / $s['quantity']) * 100) ?>%"></span></div>
          <p class="status"><?= (int) $s['reserved'] ?> von <?= (int) $s['quantity'] ?> reserviert<?= $s['remaining'] > 0 ? ' · ' . (int) $s['remaining'] . ' noch frei' : '' ?></p>
        <?php elseif ($wish['type'] === 'group'): ?>
          <p class="status"><?= $s['count'] === 0 ? 'Gruppengeschenk – mach als Erste/r mit' : ($s['count'] === 1 ? '1 Person macht mit' : $s['count'] . ' Personen machen mit') ?></p>
        <?php elseif ($wish['type'] === 'unlimited'): ?>
          <p class="status"><?= $s['count'] === 0 ? 'Kann beliebig oft geschenkt werden' : 'Schon ' . $s['count'] . '× verschenkt' ?></p>
        <?php elseif (!$s['available']): ?>
          <p class="status status-taken"><?= icon('check', 14) ?> Vergeben</p>
        <?php endif; ?>
        <?php if ($s['names']): ?>
          <p class="names small"><?= $wish['type'] === 'group' ? 'Dabei: ' : 'Von: ' ?><?= e(implode(', ', $s['names'])) ?></p>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <?php if (!$isOwner && $s['available']): ?>
      <div class="wish-actions">
        <?php
          $label = ['normal' => $s['quantity'] > 1 ? 'Stück reservieren' : 'Reservieren', 'group' => 'Mitmachen', 'unlimited' => 'Ich schenke das'][$wish['type']];
          $cls = ['normal' => 'btn-pink', 'group' => 'btn-mint-outline', 'unlimited' => 'btn-gold'][$wish['type']];
        ?>
        <button type="button" class="btn <?= $cls ?> btn-block" data-open-dialog="dlg-<?= $wid ?>"><?= e($label) ?></button>
      </div>

      <dialog class="dialog glass" id="dlg-<?= $wid ?>" aria-labelledby="dlg-title-<?= $wid ?>">
        <form method="post" action="<?= e(url('/l/' . $list['share_token'] . '/reservieren')) ?>" class="form">
          <?= csrf_field() ?>
          <input type="hidden" name="wish_id" value="<?= $wid ?>">
          <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <h2 id="dlg-title-<?= $wid ?>"><?= e($wish['title']) ?></h2>
          <p class="muted small">
            <?php if ($wish['type'] === 'group'): ?>
              Trag dich ein, um beim Gruppengeschenk mitzumachen. Die anderen sehen deinen Namen und können sich mit dir absprechen.
            <?php elseif ($wish['type'] === 'unlimited'): ?>
              Dieser Wunsch kann beliebig oft verschenkt werden. Andere Gäste sehen deinen Namen.
            <?php else: ?>
              Andere Gäste sehen, dass du das besorgst. <?= e($list['owner_name']) ?> sieht es nicht.
            <?php endif; ?>
          </p>
          <label class="field">
            <span>Dein Name</span>
            <input type="text" name="guest_name" value="<?= e($guestName) ?>" maxlength="100" required autocomplete="name" data-guest-name>
          </label>
          <?php if ($wish['type'] === 'normal' && $s['remaining'] > 1): ?>
            <label class="field">
              <span>Wie viele Stück? <small>(<?= (int) $s['remaining'] ?> frei)</small></span>
              <input type="number" name="quantity" value="1" min="1" max="<?= (int) $s['remaining'] ?>">
            </label>
          <?php endif; ?>
          <p class="hint">Eine Reservierung kann nur der Admin wieder aufheben.</p>
          <div class="form-actions">
            <button type="submit" class="btn btn-gold">Verbindlich eintragen</button>
            <button type="button" class="btn btn-ghost" data-close-dialog>Abbrechen</button>
          </div>
        </form>
      </dialog>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
</div>
<?php if (!$isOwner): ?><p class="muted small center-text empty-filter" data-empty-filter hidden>Alle Wünsche sind schon vergeben.</p><?php endif; ?>
<?php endif; ?>
