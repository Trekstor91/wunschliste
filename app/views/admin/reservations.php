<?php
$query = [];
if ($showOwn) { $query[] = 'eigene=1'; }
if ($listFilter) { $query[] = 'liste=' . $listFilter; }
$back = '/admin/reservierungen' . ($query ? '?' . implode('&', $query) : '');
$typeLabel = ['normal' => '', 'group' => 'Gruppe', 'unlimited' => 'unbegrenzt'];
?>
<h1 class="page-title">Reservierungen</h1>
<?php require __DIR__ . '/_nav.php'; ?>

<?php if (!$showOwn && $hiddenOwn > 0): ?>
  <div class="alert alert-info">
    <?= $hiddenOwn ?> Reservierung<?= $hiddenOwn === 1 ? '' : 'en' ?> auf deinen eigenen Listen <?= $hiddenOwn === 1 ? 'ist' : 'sind' ?> ausgeblendet, damit die Überraschung bleibt.
    <a href="<?= e(url('/admin/reservierungen?eigene=1' . ($listFilter ? '&liste=' . $listFilter : ''))) ?>">Trotzdem anzeigen</a>
  </div>
<?php endif; ?>

<section class="glass">
  <form method="get" action="<?= e(url('/admin/reservierungen')) ?>" class="filter-row">
    <?php if ($showOwn): ?><input type="hidden" name="eigene" value="1"><?php endif; ?>
    <label class="field">
      <span>Liste</span>
      <select name="liste" onchange="this.form.submit()">
        <option value="0">Alle Listen</option>
        <?php foreach ($lists as $l): ?>
          <option value="<?= (int) $l['id'] ?>" <?= $listFilter === (int) $l['id'] ? 'selected' : '' ?>><?= e($l['owner_name'] . ' – ' . $l['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <noscript><button class="btn btn-ghost" type="submit">Filtern</button></noscript>
    <?php if ($showOwn): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/reservierungen' . ($listFilter ? '?liste=' . $listFilter : ''))) ?>">Eigene wieder ausblenden</a><?php endif; ?>
  </form>

  <?php if (!$rows): ?>
    <p class="muted">Keine Reservierungen.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Wunsch</th><th>Liste</th><th>Gast</th><th>Menge</th><th>Am</th><th><span class="sr-only">Aktionen</span></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= e($r['wish_title']) ?></strong><?php if ($typeLabel[$r['wish_type']]): ?> <span class="badge badge-dim"><?= e($typeLabel[$r['wish_type']]) ?></span><?php endif; ?></td>
          <td><?= e($r['list_title']) ?><br><small class="muted">von <?= e($r['owner_name']) ?></small></td>
          <td><?= e($r['guest_name']) ?></td>
          <td><?= (int) $r['quantity'] ?><?= $r['wish_type'] === 'normal' && (int) $r['wish_quantity'] > 1 ? ' / ' . (int) $r['wish_quantity'] : '' ?></td>
          <td><?= e(format_datetime($r['created_at'])) ?></td>
          <td class="actions">
            <form method="post" action="<?= e(url('/admin/reservierungen/' . $r['id'] . '/loeschen')) ?>" class="inline" data-confirm="Reservierung von <?= e($r['guest_name']) ?> für „<?= e($r['wish_title']) ?>“ aufheben?">
              <?= csrf_field() ?>
              <input type="hidden" name="back" value="<?= e($back) ?>">
              <button class="btn btn-ghost btn-sm" type="submit">Aufheben</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
