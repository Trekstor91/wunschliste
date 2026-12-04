<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
$items = [
    '/admin'                => 'Übersicht',
    '/admin/einladungen'    => 'Einladungen',
    '/admin/nutzer'         => 'Nutzer',
    '/admin/listen'         => 'Listen',
    '/admin/reservierungen' => 'Reservierungen',
    '/admin/einstellungen'  => 'Einstellungen',
];
?>
<nav class="subnav" aria-label="Admin-Bereich">
  <?php foreach ($items as $p => $label):
      $active = $p === '/admin' ? str_ends_with(rtrim($path, '/'), '/admin') : str_contains($path, $p);
  ?>
    <a href="<?= e(url($p)) ?>" class="chip"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
