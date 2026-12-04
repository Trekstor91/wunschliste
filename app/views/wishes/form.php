<?php
$editing = $wish !== null;
$v = fn($k, $d = '') => old($k, $editing ? ($wish[$k] ?? $d) : $d);
$price = old('price', $editing && $wish['price'] !== null ? number_format((float) $wish['price'], 2, ',', '') : '');
$type = $v('type', 'normal');
$currentImg = $editing ? wish_image_src($wish) : '';
$imageUrl = old('image_url', $editing ? ($wish['image_url'] ?? '') : '');
?>
<a class="back-link" href="<?= e(url('/listen/' . $list['id'])) ?>"><?= icon('back', 18) ?> <?= e($list['title']) ?></a>
<section class="glass narrow-wide">
  <h1><?= $editing ? 'Wunsch bearbeiten' : 'Neuer Wunsch' ?></h1>
  <form method="post" enctype="multipart/form-data" class="form" data-wish-form data-api="<?= e(url('/api/link-info')) ?>"
        action="<?= e(url($editing ? '/wunsch/' . $wish['id'] . '/bearbeiten' : '/listen/' . $list['id'] . '/wunsch/neu')) ?>">
    <?= csrf_field() ?>

    <label class="field">
      <span>Link zum Shop <small>(optional)</small></span>
      <div class="input-with-btn">
        <input type="url" name="url" value="<?= e($v('url')) ?>" maxlength="2000" placeholder="https://…" inputmode="url" data-url-input>
        <button type="button" class="btn btn-mint" data-fetch-info>Daten holen</button>
      </div>
      <small class="hint" data-fetch-status>Füge einen Link ein: Titel, Bild und Preis werden – wenn der Shop es zulässt – automatisch übernommen.</small>
    </label>

    <label class="field">
      <span>Was wünschst du dir?</span>
      <input type="text" name="title" value="<?= e($v('title')) ?>" maxlength="200" required data-title-input>
    </label>

    <div class="field-row">
      <label class="field">
        <span>Preis in € <small>(optional)</small></span>
        <input type="text" name="price" value="<?= e($price) ?>" inputmode="decimal" placeholder="z. B. 24,95" data-price-input>
      </label>
      <label class="field">
        <span>Art</span>
        <select name="type" data-type-select>
          <?php foreach (WISH_TYPES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $type === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>

    <label class="field" data-quantity-field>
      <span>Anzahl</span>
      <input type="number" name="quantity" value="<?= e((string) $v('quantity', '1')) ?>" min="1" max="999">
      <small class="hint">z. B. 6 Weingläser – Gäste können auch nur einzelne Stück reservieren.</small>
    </label>
    <p class="hint type-hint" data-type-hint="group">Mehrere Personen können sich eintragen und gemeinsam schenken. Das Geld sprechen sie untereinander ab.</p>
    <p class="hint type-hint" data-type-hint="unlimited">Kann beliebig oft verschenkt werden – ideal für Gutscheine oder Geldgeschenke.</p>

    <fieldset class="field image-field">
      <legend>Bild <small>(optional)</small></legend>
      <div class="image-preview tone-pink" data-image-preview>
        <img src="<?= e($currentImg) ?>" alt="" <?= $currentImg === '' ? 'hidden' : '' ?> referrerpolicy="no-referrer">
        <span class="wish-img-fallback" <?= $currentImg !== '' ? 'hidden' : '' ?>><?= icon('image', 34) ?></span>
      </div>
      <div class="image-inputs">
        <label class="btn btn-ghost file-btn">
          <?= icon('image', 18) ?> Foto hochladen
          <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" data-file-input>
        </label>
        <label class="field">
          <span class="small">oder Bild-URL</span>
          <input type="url" name="image_url" value="<?= e($imageUrl) ?>" maxlength="2000" placeholder="https://…/bild.jpg" data-image-url>
        </label>
        <?php if ($editing && $currentImg !== ''): ?>
          <label class="check"><input type="checkbox" name="remove_image" value="1"> Bild entfernen</label>
        <?php endif; ?>
      </div>
    </fieldset>

    <div class="form-actions">
      <button class="btn btn-gold" type="submit"><?= $editing ? 'Speichern' : 'Wunsch speichern' ?></button>
      <?php if (!$editing): ?>
        <button class="btn btn-ghost" type="submit" name="add_another" value="1">Speichern &amp; nächster</button>
      <?php endif; ?>
    </div>
  </form>
</section>
