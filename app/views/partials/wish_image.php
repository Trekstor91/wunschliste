<?php
/** @var array $wish */
$src = wish_image_src($wish);
$tone = ['normal' => 'pink', 'group' => 'mint', 'unlimited' => 'gold'][$wish['type']] ?? 'pink';
?>
<div class="wish-img tone-<?= $tone ?>">
  <?php if ($src !== ''): ?>
    <img src="<?= e($src) ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.remove()">
  <?php endif; ?>
  <span class="wish-img-fallback"><?= icon($wish['type'] === 'group' ? 'users' : ($wish['type'] === 'unlimited' ? 'infinity' : 'gift'), 38) ?></span>
  <?php if ($wish['type'] === 'group'): ?>
    <span class="badge badge-mint">Gruppe</span>
  <?php elseif ($wish['type'] === 'unlimited'): ?>
    <span class="badge badge-gold">∞ unbegrenzt</span>
  <?php elseif ((int) $wish['quantity'] > 1): ?>
    <span class="badge badge-white"><?= (int) $wish['quantity'] ?> Stück</span>
  <?php endif; ?>
</div>
