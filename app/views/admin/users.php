<h1 class="page-title">Nutzer</h1>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="glass">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Name</th><th>E-Mail</th><th>Listen</th><th>Rolle</th><th>Status</th><th><span class="sr-only">Aktionen</span></th></tr></thead>
      <tbody>
      <?php foreach ($users as $usr): ?>
        <tr>
          <td><strong><?= e($usr['name']) ?></strong></td>
          <td><?= e($usr['email']) ?></td>
          <td><?= (int) $usr['list_count'] ?></td>
          <td><?= (int) $usr['is_admin'] === 1 ? '<span class="badge badge-gold">Admin</span>' : 'Nutzer' ?></td>
          <td><?= (int) $usr['is_active'] === 1 ? '<span class="badge badge-mint">Aktiv</span>' : '<span class="badge badge-dim">Gesperrt</span>' ?></td>
          <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/nutzer/' . $usr['id'])) ?>"><?= icon('edit', 16) ?> Verwalten</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="small muted">Neue Nutzer kommen über <a href="<?= e(url('/admin/einladungen')) ?>">Einladungen</a> dazu.</p>
</section>
