/* Wunschliste – Bedienung im Browser (ohne externe Bibliotheken) */
(function () {
  'use strict';

  var csrf = document.body.getAttribute('data-csrf') || '';
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  function toast(msg) {
    var t = $('#toast');
    if (!t) { return; }
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(toast._t);
    toast._t = setTimeout(function () { t.classList.remove('show'); }, 2600);
  }

  function store(key, val) {
    try { if (val === undefined) { return localStorage.getItem(key); } localStorage.setItem(key, val); } catch (e) { return null; }
  }

  /* ---------- Kachel-/Listenansicht ---------- */
  var wishes = $('[data-wishes]');
  var toggles = $$('[data-view]');
  function applyView(view) {
    if (!wishes) { return; }
    wishes.classList.toggle('view-rows', view === 'rows');
    toggles.forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-view') === view ? 'true' : 'false'); });
  }
  if (toggles.length) {
    applyView(store('wl_view') === 'rows' ? 'rows' : 'grid');
    toggles.forEach(function (b) {
      b.addEventListener('click', function () {
        var v = b.getAttribute('data-view');
        store('wl_view', v);
        applyView(v);
      });
    });
  }

  /* ---------- Sortieren & Filtern (Gäste-Ansicht) ---------- */
  var sortSel = $('[data-sort]');
  var filter = 'all';
  function num(el, attr) { var v = el.getAttribute(attr); return v === '' || v === null ? null : parseFloat(v); }
  function applySortFilter() {
    if (!wishes) { return; }
    var items = $$('.wish', wishes);
    var mode = sortSel ? sortSel.value : 'order';
    items.sort(function (a, b) {
      if (mode === 'price-asc' || mode === 'price-desc') {
        var pa = num(a, 'data-price'), pb = num(b, 'data-price');
        if (pa === null && pb === null) { return num(a, 'data-order') - num(b, 'data-order'); }
        if (pa === null) { return 1; }
        if (pb === null) { return -1; }
        return mode === 'price-asc' ? pa - pb : pb - pa;
      }
      if (mode === 'new') { return num(b, 'data-created') - num(a, 'data-created') || num(b, 'data-order') - num(a, 'data-order'); }
      return num(a, 'data-order') - num(b, 'data-order');
    });
    var visible = 0;
    items.forEach(function (el) {
      wishes.appendChild(el);
      var show = filter === 'all' || el.getAttribute('data-free') === '1';
      el.hidden = !show;
      if (show) { visible++; }
    });
    var empty = $('[data-empty-filter]');
    if (empty) { empty.hidden = visible > 0; }
  }
  if (sortSel) {
    var savedSort = store('wl_sort');
    if (savedSort && sortSel.querySelector('option[value="' + savedSort + '"]')) { sortSel.value = savedSort; }
    sortSel.addEventListener('change', function () { store('wl_sort', sortSel.value); applySortFilter(); });
    applySortFilter();
  }
  $$('[data-filter]').forEach(function (b) {
    b.addEventListener('click', function () {
      filter = b.getAttribute('data-filter');
      $$('[data-filter]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      applySortFilter();
    });
  });

  /* ---------- Dialoge zum Reservieren ---------- */
  var savedName = store('wl_guest_name');
  $$('[data-guest-name]').forEach(function (inp) { if (!inp.value && savedName) { inp.value = savedName; } });
  $$('[data-open-dialog]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = document.getElementById(b.getAttribute('data-open-dialog'));
      if (!d) { return; }
      if (typeof d.showModal === 'function') { d.showModal(); } else { d.setAttribute('open', ''); }
      var inp = $('[data-guest-name]', d);
      if (inp && !inp.value) { inp.focus(); }
    });
  });
  $$('dialog').forEach(function (d) {
    d.addEventListener('click', function (ev) { if (ev.target === d) { d.close(); } });
    var form = $('form', d);
    if (form) {
      form.addEventListener('submit', function () {
        var inp = $('[data-guest-name]', form);
        if (inp && inp.value.trim()) { store('wl_guest_name', inp.value.trim()); }
        var btn = $('button[type=submit]', form);
        if (btn) { btn.disabled = true; btn.textContent = 'Wird eingetragen …'; }
      });
    }
  });
  $$('[data-close-dialog]').forEach(function (b) {
    b.addEventListener('click', function () { var d = b.closest('dialog'); if (d) { d.close(); } });
  });

  /* ---------- Bestätigungen ---------- */
  $$('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) { ev.preventDefault(); }
    });
  });

  /* ---------- Link kopieren / teilen ---------- */
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var text = b.getAttribute('data-copy');
      var title = b.getAttribute('data-share-title');
      if (title && navigator.share && window.matchMedia('(pointer: coarse)').matches) {
        navigator.share({ title: title, url: text }).catch(function () {});
        return;
      }
      var done = function () { toast('Link kopiert'); };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done, function () { fallbackCopy(text); done(); });
      } else { fallbackCopy(text); done(); }
    });
  });
  function fallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
    document.body.appendChild(ta); ta.select();
    try { document.execCommand('copy'); } catch (e) { /* ignorieren */ }
    document.body.removeChild(ta);
  }

  /* ---------- Formular "Wunsch" ---------- */
  var wishForm = $('[data-wish-form]');
  if (wishForm) {
    var typeSel = $('[data-type-select]', wishForm);
    var qtyField = $('[data-quantity-field]', wishForm);
    var preview = $('[data-image-preview]', wishForm);
    var previewImg = preview ? $('img', preview) : null;
    var previewFallback = preview ? $('.wish-img-fallback', preview) : null;
    var imgUrl = $('[data-image-url]', wishForm);
    var fileInput = $('[data-file-input]', wishForm);

    var updateType = function () {
      var t = typeSel.value;
      if (qtyField) { qtyField.hidden = t !== 'normal'; }
      $$('[data-type-hint]', wishForm).forEach(function (h) { h.classList.toggle('show', h.getAttribute('data-type-hint') === t); });
    };
    typeSel.addEventListener('change', updateType);
    updateType();

    var showPreview = function (src) {
      if (!previewImg) { return; }
      if (src) {
        previewImg.onerror = function () { previewImg.hidden = true; previewFallback.hidden = false; };
        previewImg.src = src; previewImg.hidden = false; previewFallback.hidden = true;
      } else {
        previewImg.removeAttribute('src'); previewImg.hidden = true; previewFallback.hidden = false;
      }
    };
    if (imgUrl) {
      imgUrl.addEventListener('change', function () { if (!fileInput.files.length) { showPreview(imgUrl.value.trim()); } });
    }
    if (fileInput) {
      fileInput.addEventListener('change', function () {
        var f = fileInput.files[0];
        if (f) { showPreview(URL.createObjectURL(f)); }
      });
    }

    var fetchBtn = $('[data-fetch-info]', wishForm);
    var urlInput = $('[data-url-input]', wishForm);
    var status = $('[data-fetch-status]', wishForm);
    var titleInput = $('[data-title-input]', wishForm);
    var priceInput = $('[data-price-input]', wishForm);
    var fetchInfo = function (auto) {
      var u = urlInput.value.trim();
      if (!/^https?:\/\//i.test(u)) { if (!auto) { status.textContent = 'Bitte zuerst einen Link mit https:// einfügen.'; } return; }
      fetchBtn.disabled = true;
      status.textContent = 'Daten werden geholt …';
      fetch(wishForm.getAttribute('data-api'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ url: u }),
        credentials: 'same-origin'
      }).then(function (r) { return r.json(); }).then(function (data) {
        var got = [];
        if (data.title && (!titleInput.value || !auto)) { titleInput.value = data.title; got.push('Titel'); }
        if (data.price !== null && data.price !== undefined && (!priceInput.value || !auto)) {
          priceInput.value = String(Number(data.price).toFixed(2)).replace('.', ','); got.push('Preis');
        }
        if (data.image && (!fileInput.files.length) && (!imgUrl.value || !auto)) { imgUrl.value = data.image; showPreview(data.image); got.push('Bild'); }
        status.textContent = got.length ? 'Übernommen: ' + got.join(', ') + '. Bitte kurz prüfen.' : (data.error || 'Keine Daten gefunden.');
      }).catch(function () {
        status.textContent = 'Abruf fehlgeschlagen. Bitte Daten von Hand eintragen.';
      }).then(function () { fetchBtn.disabled = false; });
    };
    fetchBtn.addEventListener('click', function () { fetchInfo(false); });
    urlInput.addEventListener('paste', function () { setTimeout(function () { if (!titleInput.value) { fetchInfo(true); } }, 50); });
  }

  /* ---------- Einstellungen: SMTP-Felder ---------- */
  var transport = $('[data-transport]');
  if (transport) {
    var smtp = $('[data-smtp-fields]');
    var upd = function () { smtp.hidden = transport.value !== 'smtp'; };
    transport.addEventListener('change', upd); upd();
  }

  /* ---------- Sortieren per Drag & Drop (Maus und Touch) ---------- */
  var sortable = $('[data-sortable]');
  if (sortable) {
    var dragEl = null, startY = 0, startX = 0, pointerId = null;
    var cards = function () { return $$('.wish', sortable); };

    var onMove = function (ev) {
      if (!dragEl || ev.pointerId !== pointerId) { return; }
      ev.preventDefault();
      dragEl.style.transform = 'translate(' + (ev.clientX - startX) + 'px,' + (ev.clientY - startY) + 'px)';
      var target = null;
      cards().forEach(function (c) {
        c.classList.remove('drop-target');
        if (c === dragEl) { return; }
        var r = c.getBoundingClientRect();
        if (ev.clientX >= r.left && ev.clientX <= r.right && ev.clientY >= r.top && ev.clientY <= r.bottom) { target = c; }
      });
      if (target) { target.classList.add('drop-target'); }
      dragEl._target = target;
      // Automatisch scrollen am Bildschirmrand
      if (ev.clientY < 70) { window.scrollBy(0, -12); } else if (ev.clientY > window.innerHeight - 70) { window.scrollBy(0, 12); }
    };
    var onUp = function (ev) {
      if (!dragEl || ev.pointerId !== pointerId) { return; }
      var target = dragEl._target;
      dragEl.classList.remove('dragging');
      dragEl.style.transform = '';
      cards().forEach(function (c) { c.classList.remove('drop-target'); });
      if (target) {
        var list = cards();
        if (list.indexOf(dragEl) < list.indexOf(target)) { target.after(dragEl); } else { target.before(dragEl); }
        saveOrder();
      }
      dragEl = null;
      document.removeEventListener('pointermove', onMove);
      document.removeEventListener('pointerup', onUp);
      document.removeEventListener('pointercancel', onUp);
    };
    sortable.addEventListener('pointerdown', function (ev) {
      var handle = ev.target.closest('.drag-handle');
      if (!handle) { return; }
      ev.preventDefault();
      dragEl = handle.closest('.wish');
      pointerId = ev.pointerId;
      startX = ev.clientX; startY = ev.clientY;
      dragEl._target = null;
      dragEl.classList.add('dragging');
      document.addEventListener('pointermove', onMove, { passive: false });
      document.addEventListener('pointerup', onUp);
      document.addEventListener('pointercancel', onUp);
    });
    // Tastatur: Griff fokussieren und Pfeiltasten benutzen
    sortable.addEventListener('keydown', function (ev) {
      var handle = ev.target.closest('.drag-handle');
      if (!handle) { return; }
      var card = handle.closest('.wish');
      if (ev.key === 'ArrowUp' || ev.key === 'ArrowLeft') {
        if (card.previousElementSibling) { card.previousElementSibling.before(card); handle.focus(); saveOrder(); }
        ev.preventDefault();
      } else if (ev.key === 'ArrowDown' || ev.key === 'ArrowRight') {
        if (card.nextElementSibling) { card.nextElementSibling.after(card); handle.focus(); saveOrder(); }
        ev.preventDefault();
      }
    });
    var saveOrder = function () {
      var ids = cards().map(function (c) { return parseInt(c.getAttribute('data-id'), 10); });
      fetch(sortable.getAttribute('data-reorder-url'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ ids: ids }),
        credentials: 'same-origin'
      }).then(function (r) { toast(r.ok ? 'Reihenfolge gespeichert' : 'Speichern fehlgeschlagen'); })
        .catch(function () { toast('Speichern fehlgeschlagen'); });
    };
  }
})();
