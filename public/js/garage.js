// Garage Log — tiny helpers, no build step.
(function () {
  // Open / close <dialog> via data attributes.
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-open]');
    if (opener) {
      var dlg = document.getElementById(opener.getAttribute('data-open'));
      if (dlg) { e.preventDefault(); dlg.showModal(); var f = dlg.querySelector('input:not([type=hidden]),select'); if (f) f.focus(); }
    }
    if (e.target.closest('[data-close]')) {
      var d = e.target.closest('dialog'); if (d) d.close();
    }
    if (e.target.matches('dialog')) { e.target.close(); } // click on backdrop
    if (e.target.closest('[data-theme-toggle]')) {
      var root = document.documentElement;
      var dark = root.dataset.theme !== 'dark';
      if (dark) root.dataset.theme = 'dark'; else delete root.dataset.theme;
      try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (err) {}
    }
    if (e.target.closest('[data-nav-toggle]')) { document.body.classList.toggle('nav-open'); }
    else if (document.body.classList.contains('nav-open') && !e.target.closest('.sidebar')) { document.body.classList.remove('nav-open'); }
  });

  // Confirm before destructive actions.
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !confirm(msg)) e.preventDefault();
  });

  // Show chosen file names in file drops.
  document.addEventListener('change', function (e) {
    if (e.target.matches('.filedrop input[type=file]')) {
      var out = e.target.closest('.filedrop').querySelector('[data-files]');
      if (out) out.textContent = Array.prototype.map.call(e.target.files, function (f) { return f.name; }).join(', ') || out.getAttribute('data-files');
      if (e.target.name === 'photo') {
        var panel = e.target.closest('.panel');
        var frame = panel && panel.querySelector('[data-photo-frame]');
        if (frame && e.target.files[0] && checkPhoto(e.target)) previewPhoto(frame, e.target.files[0]);
      }
    }

    // Vehicle photo on cards / vehicle page: preview straight away, then upload.
    if (e.target.matches('[data-photo-form] input[type=file]')) {
      var input = e.target, form = input.closest('form'), file = input.files[0];
      if (!file || !checkPhoto(input)) return;
      var box = form.closest('[data-photo-frame]');
      if (box) { previewPhoto(box, file); box.classList.add('is-uploading'); }
      var label = form.querySelector('[data-photo-label]');
      if (label) label.textContent = 'Uploading…';
      form.submit();
    }
  });

  var PHOTO_MAX_MB = 10;
  function checkPhoto(input) {
    var f = input.files[0];
    var msg = null;
    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) msg = 'Please choose a JPG, PNG or WEBP photo.';
    else if (f.size > PHOTO_MAX_MB * 1024 * 1024) msg = 'That photo is too large (' + (f.size / 1048576).toFixed(1) + ' MB). Please choose one under ' + PHOTO_MAX_MB + ' MB.';
    if (msg) { alert(msg); input.value = ''; return false; }
    return true;
  }

  function previewPhoto(frame, file) {
    var img = frame.querySelector('img');
    if (!img) {
      img = document.createElement('img');
      img.alt = '';
      var ph = frame.querySelector('.placeholder');
      if (ph) ph.replaceWith(img); else frame.prepend(img);
    }
    img.src = URL.createObjectURL(file);
  }

  // Fuel form: fill in total or price per litre automatically.
  document.querySelectorAll('[data-fuel-form]').forEach(function (form) {
    var l = form.querySelector('[name=litres]'), p = form.querySelector('[name=price_per_litre]'), t = form.querySelector('[name=total_cost]');
    var last = null;
    function calc() {
      var L = parseFloat(l.value), P = parseFloat(p.value), T = parseFloat(t.value);
      if (last !== 't' && L > 0 && P > 0) t.value = (L * P).toFixed(2);
      else if (last === 't' && L > 0 && T > 0) p.value = (T / L).toFixed(3);
    }
    l.addEventListener('input', function () { calc(); });
    p.addEventListener('input', function () { last = 'p'; calc(); });
    t.addEventListener('input', function () { last = 't'; calc(); });
  });

  // Service form: picking a job type when title is empty suggests one.
  document.querySelectorAll('[data-service-form]').forEach(function (form) {
    var title = form.querySelector('[name=title]');
    form.addEventListener('change', function (e) {
      if (!e.target.matches('[name="types[]"]') || title.dataset.touched) return;
      var names = Array.prototype.map.call(form.querySelectorAll('[name="types[]"]:checked'), function (c) { return c.dataset.name; });
      title.placeholder = names.slice(0, 3).join(' + ') || 'e.g. 50,000 km service';
    });
    title.addEventListener('input', function () { title.dataset.touched = '1'; });
  });
  // Vehicle form: switching car / motorcycle / scooter updates hints,
  // the silhouette and which maintenance templates are offered.
  document.querySelectorAll('[data-vehicle-form]').forEach(function (form) {
    var hints = JSON.parse(form.dataset.hints || '{}');
    var starters = JSON.parse(form.dataset.starters || '{}');
    var box = form.querySelector('[data-preset-chips]');
    if (box) box.addEventListener('change', function () { box.dataset.touched = '1'; });

    function apply(type) {
      var h = hints[type] || {};
      [['make', h.make], ['model', h.model], ['nickname', h.nick]].forEach(function (p) {
        var el = form.querySelector('[name=' + p[0] + ']'); if (el && p[1]) el.placeholder = p[1];
      });
      form.querySelectorAll('[data-silhouette]').forEach(function (svg) { svg.hidden = svg.dataset.silhouette !== type; });
      if (!box) return;
      var reset = !box.dataset.touched;
      box.querySelectorAll('.chip').forEach(function (chip) {
        var ok = chip.dataset.applies.split(',').indexOf(type) !== -1;
        var input = chip.querySelector('input');
        chip.hidden = !ok;
        if (!ok) input.checked = false;
        else {
          var labels = JSON.parse(chip.dataset.labels || '{}');
          chip.querySelector('small').textContent = labels[type] || '';
          if (reset) input.checked = (starters[type] || []).indexOf(chip.dataset.name) !== -1;
        }
      });
    }
    form.querySelectorAll('[name=type]').forEach(function (r) {
      r.addEventListener('change', function () { if (r.checked) apply(r.value); });
    });
  });

  // Service form: only show job types that fit the chosen vehicle
  // (ticked ones always stay visible).
  document.querySelectorAll('[data-service-form]').forEach(function (form) {
    var sel = form.querySelector('[name=vehicle_id]');
    if (!sel) return;
    function filter() {
      var type = (sel.selectedOptions[0] || {}).dataset ? sel.selectedOptions[0].dataset.type : 'car';
      form.querySelectorAll('[data-chip-group]').forEach(function (group) {
        var any = false;
        group.querySelectorAll('.chip').forEach(function (chip) {
          var a = chip.dataset.applies;
          var show = !a || a.split(',').indexOf(type) !== -1 || chip.querySelector('input').checked;
          chip.hidden = !show; any = any || show;
        });
        group.hidden = !any;
      });
    }
    sel.addEventListener('change', filter);
  });
})();
