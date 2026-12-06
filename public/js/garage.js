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

  // Confirm before destructive actions, then guard against double submits.
  // Every POST form gets a one-time `_once` token; the server ignores a token
  // it has already seen (see PreventDuplicateSubmit). Repeated taps while a
  // form is being sent are ignored here too.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var msg = form.getAttribute('data-confirm');
    if (msg) {
      if (form.dataset.confirmed) {
        delete form.dataset.confirmed; // confirmed once: let this submit through
      } else {
        e.preventDefault();
        askToConfirm(form, e.submitter, msg);
        return;
      }
    }
    if (String(form.method).toLowerCase() !== 'post') return;

    if (form.dataset.submitting) { e.preventDefault(); return; }
    form.dataset.submitting = '1';
    setTimeout(function () { delete form.dataset.submitting; }, 20000); // never lock a form for good

    var once = form.querySelector('input[name="_once"]');
    if (!once) {
      once = document.createElement('input');
      once.type = 'hidden';
      once.name = '_once';
      form.appendChild(once);
    }
    if (!once.value) once.value = oneTimeToken();

    // Where "back" should go after saving: the page address as the server rendered it.
    var page = document.querySelector('meta[name="page-url"]');
    if (page) {
      var back = form.querySelector('input[name="_back"]');
      if (!back) {
        back = document.createElement('input');
        back.type = 'hidden';
        back.name = '_back';
        form.appendChild(back);
      }
      back.value = page.content;
    }

    var btn = e.submitter || form.querySelector('button:not([type=button]), [type=submit]');
    if (btn && btn.classList.contains('btn') && !btn.closest('[data-photo-form]')) {
      btn.setAttribute('aria-busy', 'true');
      btn.classList.add('is-busy');
      if (!btn.querySelector('svg') && btn.textContent.trim().length < 30) btn.textContent = 'Saving…';
    }
  });

  // In-app "are you sure?" dialog. Falls back to the browser's confirm() where
  // the dialog isn't on the page (e.g. sign-in screens).
  function askToConfirm(form, submitter, msg) {
    var go = function () {
      form.dataset.confirmed = '1';
      var by = submitter && submitter.form === form ? submitter : undefined;
      if (form.requestSubmit) form.requestSubmit(by); else form.submit();
    };
    var dlg = document.getElementById('confirm-dlg');
    if (!dlg || !dlg.showModal) { if (confirm(msg)) go(); return; }

    dlg.querySelector('[data-confirm-title]').textContent = msg;
    var detail = form.getAttribute('data-confirm-detail') || '';
    var text = dlg.querySelector('[data-confirm-text]');
    text.textContent = detail;
    text.hidden = !detail;
    var ok = dlg.querySelector('[data-confirm-ok]');
    ok.textContent = form.getAttribute('data-confirm-label') || 'Yes, continue';
    ok.onclick = function () { dlg.close(); go(); };
    dlg.showModal();
    var cancel = dlg.querySelector('[data-close]');
    if (cancel) cancel.focus();
  }

  // Coming back to a page from history: forms are usable again.
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-submitting]').forEach(function (f) { delete f.dataset.submitting; });
  });

  function oneTimeToken() {
    if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
    var s = '';
    for (var i = 0; i < 4; i++) s += Math.random().toString(36).slice(2, 10);
    return s.slice(0, 32) || String(Date.now());
  }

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
      var box = form.closest('[data-photo-frame]') || (form.dataset.photoTarget && document.querySelector(form.dataset.photoTarget));
      if (box) { previewPhoto(box, file); box.classList.add('is-uploading'); }
      var label = form.querySelector('[data-photo-label]');
      if (label) label.textContent = 'Uploading…';
      // requestSubmit() fires a real submit event, which the phone app needs to
      // capture the file (plain form.submit() would send the form without it).
      if (form.requestSubmit) form.requestSubmit(); else form.submit();
    }
  });

  // Notification settings: show the options only while the switch is on.
  document.querySelectorAll('[data-notify-form]').forEach(function (form) {
    var toggle = form.querySelector('[data-notify-toggle]');
    var opts = form.querySelector('[data-notify-options]');
    if (!toggle || !opts) return;
    toggle.addEventListener('change', function () { opts.hidden = !toggle.checked; });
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
