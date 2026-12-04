<h1 class="page-title">Alle Listen</h1>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="glass">
  <?php if (!$lists): ?>
    <p class="muted">Noch keine Listen.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Liste</th><th>Von</th><th>Wünsche</th><th>Datum</th><th><span class="sr-only">Aktionen</span></th></tr></thead>
      <tbody>
      <?php foreach ($lists as $l): ?>
        <tr>
          <td><strong><?= e($l['title']) ?></strong><?php if ($l['occasion']): ?><br><small class="muted"><?= e($l['occasion']) ?></small><?php endif; ?></td>
          <td><?= e($l['owner_name']) ?></td>
          <td><?= (int) $l['wish_count'] ?></td>
          <td><?= e(format_date($l['event_date'])) ?></td>
          <td class="actions">
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/listen/' . $l['id'])) ?>"><?= icon('edit', 16) ?> Bearbeiten</a>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/reservierungen?liste=' . $l['id'] . ((int) $l['user_id'] === (int) current_user()['id'] ? '&eigene=1' : ''))) ?>">Reservierungen</a>
            <a class="btn-icon btn-icon-sm" href="<?= e(url('/l/' . $l['share_token'])) ?>" target="_blank" rel="noopener" aria-label="Gäste-Ansicht öffnen" title="Gäste-Ansicht"><?= icon('eye', 16) ?></a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
