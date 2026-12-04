<?php $u = current_user(); $site = setting('site_name', 'Wunschliste'); ?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1B1740">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<title><?= e(($title ?? '') !== '' ? $title . ' – ' . $site : $site) ?></title>
<link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700;800&family=DM+Sans:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
<script src="<?= e(asset('app.js')) ?>" defer></script>
</head>
<body data-csrf="<?= e(csrf_token()) ?>">
<div class="glow" aria-hidden="true"><span class="g1"></span><span class="g2"></span><span class="g3"></span></div>

<header class="topbar">
  <div class="container topbar-inner">
    <a class="brand" href="<?= e(url($u ? '/listen' : '/')) ?>"><?= e(mb_strtolower($site) === 'wunschliste' ? 'wunsch' : $site) ?><?php if (mb_strtolower($site) === 'wunschliste'): ?><span>liste</span><?php endif; ?></a>
    <?php if ($u): ?>
    <nav class="nav" aria-label="Hauptmenü">
      <a class="nav-link" href="<?= e(url('/listen')) ?>" title="Meine Listen"><?= icon('gift') ?><span>Meine Listen</span></a>
      <?php if ((int) $u['is_admin'] === 1): ?>
      <a class="nav-link" href="<?= e(url('/admin')) ?>" title="Admin"><?= icon('shield') ?><span>Admin</span></a>
      <?php endif; ?>
      <a class="nav-link" href="<?= e(url('/konto')) ?>" title="Mein Konto"><?= icon('user') ?><span>Konto</span></a>
      <form method="post" action="<?= e(url('/logout')) ?>" class="inline">
        <?= csrf_field() ?>
        <button class="nav-link" type="submit" title="Abmelden"><?= icon('logout') ?><span>Abmelden</span></button>
      </form>
    </nav>
    <?php endif; ?>
  </div>
</header>

<main class="container main">
  <?php foreach (take_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
</body>
</html>
