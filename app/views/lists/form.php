<?php $editing = $list !== null; $v = fn($k) => old($k, $editing ? ($list[$k] ?? '') : ''); ?>
<a class="back-link" href="<?= e(url($editing ? '/listen/' . $list['id'] : '/listen')) ?>"><?= icon('back', 18) ?> Zurück</a>
<section class="glass narrow-wide">
  <h1><?= $editing ? 'Liste bearbeiten' : 'Neue Liste' ?></h1>
  <form method="post" action="<?= e(url($editing ? '/listen/' . $list['id'] . '/bearbeiten' : '/listen/neu')) ?>" class="form">
    <?= csrf_field() ?>
    <label class="field">
      <span>Name der Liste</span>
      <input type="text" name="title" value="<?= e($v('title')) ?>" maxlength="150" placeholder="z. B. Mein Wunschzettel" required <?= $editing ? '' : 'autofocus' ?>>
    </label>
    <div class="field-row">
      <label class="field">
        <span>Anlass <small>(optional)</small></span>
        <input type="text" name="occasion" value="<?= e($v('occasion')) ?>" maxlength="100" placeholder="z. B. Geburtstag" list="occasions">
        <datalist id="occasions">
          <option value="Geburtstag"><option value="Weihnachten"><option value="Hochzeit"><option value="Ostern"><option value="Einzug"><option value="Geburt">
        </datalist>
      </label>
      <label class="field">
        <span>Datum <small>(optional)</small></span>
        <input type="date" name="event_date" value="<?= e($v('event_date')) ?>">
      </label>
    </div>
    <label class="field">
      <span>Beschreibung <small>(optional, sehen deine Gäste)</small></span>
      <textarea name="description" rows="3" maxlength="2000" placeholder="z. B. Kleidergröße M, ich freue mich auch über Selbstgemachtes"><?= e($v('description')) ?></textarea>
    </label>
    <div class="form-actions">
      <button class="btn btn-gold" type="submit"><?= $editing ? 'Speichern' : 'Liste anlegen' ?></button>
    </div>
  </form>
</section>

<?php if ($editing): ?>
<section class="glass narrow-wide danger-zone">
  <h2>Liste löschen</h2>
  <p class="muted small">Löscht die Liste mit allen Wünschen und Reservierungen. Das lässt sich nicht rückgängig machen.</p>
  <form method="post" action="<?= e(url('/listen/' . $list['id'] . '/loeschen')) ?>" data-confirm="Liste „<?= e($list['title']) ?>“ wirklich löschen?">
    <?= csrf_field() ?>
    <button class="btn btn-danger" type="submit"><?= icon('trash', 18) ?> Liste löschen</button>
  </form>
</section>
<?php endif; ?>
