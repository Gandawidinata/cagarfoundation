/**
 * CAGAR FOUNDATION — interaksi antarmuka (Vanilla JS).
 * Tanpa skrip inline: seluruh perilaku dipasang lewat atribut data-*.
 */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  function icons(root) {
    if (window.lucide) window.lucide.createIcons({ attrs: { 'stroke-width': 1.75 }, nameAttr: 'data-lucide', root: root });
  }

  /* ---------- Ripple + status memuat pada tombol ---------- */
  document.addEventListener('pointerdown', function (e) {
    var btn = e.target.closest('.btn');
    if (!btn || btn.disabled) return;
    var rect = btn.getBoundingClientRect();
    var size = Math.max(rect.width, rect.height) * 2.2;
    var dot = document.createElement('span');
    dot.className = 'ripple';
    dot.style.width = dot.style.height = size + 'px';
    dot.style.left = (e.clientX - rect.left - size / 2) + 'px';
    dot.style.top = (e.clientY - rect.top - size / 2) + 'px';
    btn.appendChild(dot);
    dot.addEventListener('animationend', function () { dot.remove(); });
  });

  function setLoading(btn, text) {
    if (!btn || btn.classList.contains('is-loading')) return;
    btn.classList.add('is-loading');
    btn.setAttribute('aria-busy', 'true');
    var spinner = document.createElement('span');
    spinner.className = 'btn__spinner';
    btn.insertBefore(spinner, btn.firstChild);
    var label = $('[data-label]', btn);
    if (label && text) label.textContent = text;
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.dataset.submitted === '1') { e.preventDefault(); return; }
    if (form.dataset.confirm && form.dataset.confirmed !== '1') {
      e.preventDefault();
      confirmDialog(form.dataset.confirm, form.dataset.confirmLabel, form.dataset.confirmTone).then(function (ok) {
        if (ok) { form.dataset.confirmed = '1'; form.requestSubmit ? form.requestSubmit(form._submitter) : form.submit(); }
      });
      return;
    }
    if (form.hasAttribute('data-no-lock')) return;
    form.dataset.submitted = '1';
    var btn = e.submitter || $('button[type="submit"]', form);
    setLoading(btn, btn && btn.dataset.loadingText);
  });
  document.addEventListener('click', function (e) {
    var submit = e.target.closest('button[type="submit"]');
    if (submit && submit.form) submit.form._submitter = submit;
  });
  // Halaman yang dipulihkan dari cache tombol "kembali": buka kunci formulir.
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    $$('form[data-submitted]').forEach(function (f) { delete f.dataset.submitted; });
    $$('.btn.is-loading').forEach(function (b) { b.classList.remove('is-loading'); var s = $('.btn__spinner', b); if (s) s.remove(); });
  });

  /* ---------- Toast ---------- */
  function dismissToast(toast) {
    toast.classList.add('is-hiding');
    setTimeout(function () { toast.remove(); }, 260);
  }
  function initToasts() {
    $$('.toast').forEach(function (toast) {
      var close = $('.toast__close', toast);
      // Pesan galat menetap sampai ditutup pengguna; konfirmasi biasa hilang sendiri.
      if (toast.classList.contains('toast--error')) {
        if (close) close.addEventListener('click', function () { dismissToast(toast); });
        return;
      }
      var timer = setTimeout(function () { dismissToast(toast); }, 5000);
      toast.addEventListener('mouseenter', function () { clearTimeout(timer); });
      toast.addEventListener('mouseleave', function () { timer = setTimeout(function () { dismissToast(toast); }, 2500); });
      if (close) close.addEventListener('click', function () { dismissToast(toast); });
    });
  }
  function toast(message, type) {
    var host = $('.toasts');
    if (!host) return;
    var el = document.createElement('div');
    el.className = 'toast toast--' + (type || 'info');
    el.setAttribute('role', 'status');
    var text = document.createElement('div');
    text.className = 'toast__text';
    text.textContent = message;
    el.appendChild(text);
    host.appendChild(el);
    setTimeout(function () { dismissToast(el); }, 5000);
  }

  /* ---------- Modal ---------- */
  var lastFocus = null;
  function openModal(modal, trigger) {
    if (!modal) return;
    lastFocus = trigger || document.activeElement;
    if (trigger) fillModal(modal, trigger);
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    var focusable = $('[autofocus], input:not([type="hidden"]):not([disabled]), select, textarea, button:not(.modal__close)', $('.modal__body', modal) || modal);
    setTimeout(function () { (focusable || $('.modal__dialog', modal)).focus(); }, 60);
  }
  function closeModal(modal) {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    if (!$('.modal.is-open')) document.body.style.overflow = '';
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  // Mengisi formulir modal dari atribut data-fill-<nama> pada tombol pemicu.
  function fillModal(modal, trigger) {
    Object.keys(trigger.dataset).forEach(function (key) {
      if (key.indexOf('fill') !== 0) return;
      var name = key.slice(4).replace(/^[A-Z]/, function (c) { return c.toLowerCase(); }).replace(/[A-Z]/g, function (c) { return '_' + c.toLowerCase(); });
      var value = trigger.dataset[key];
      $$('[data-bind="' + name + '"]', modal).forEach(function (el) { el.textContent = value; });
      $$('[name="' + name + '"]', modal).forEach(function (el) {
        if (el.type === 'radio') el.checked = el.value === value;
        else if (el.type === 'checkbox') el.checked = value === '1';
        else el.value = value;
      });
    });
    if (trigger.dataset.fields) {
      var fields = JSON.parse(trigger.dataset.fields);
      Object.keys(fields).forEach(function (name) {
        $$('[name="' + name + '"]', modal).forEach(function (el) { el.value = fields[name]; });
      });
    }
    if (trigger.dataset.scores) {
      var scores = JSON.parse(trigger.dataset.scores);
      $$('.score input', modal).forEach(function (el) {
        var id = el.name.replace(/\D/g, '');
        el.checked = String(scores[id] || '') === el.value;
      });
      $$('.score', modal).forEach(updateScoreHint);
    }
    if (trigger.dataset.remote) loadRemote(modal, trigger.dataset.remote);
  }
  function loadRemote(modal, url) {
    var body = $('[data-remote-body]', modal);
    if (!body) return;
    body.innerHTML = '<div class="skeleton" style="width:40%"></div><div class="skeleton"></div><div class="skeleton"></div><div class="skeleton" style="width:70%"></div>';
    fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
      .then(function (html) { body.innerHTML = html; icons(body); })
      .catch(function () { body.innerHTML = '<div class="notice notice--danger">Rincian tidak dapat dimuat. Tutup jendela ini lalu coba lagi.</div>'; });
  }
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-modal-open]');
    if (opener) { e.preventDefault(); openModal($(opener.dataset.modalOpen), opener); return; }
    if (e.target.closest('[data-modal-close]') || e.target.classList.contains('modal__scrim')) {
      closeModal(e.target.closest('.modal'));
    }
  });

  function confirmDialog(message, label, tone) {
    return new Promise(function (resolve) {
      var modal = $('#confirm-modal');
      if (!modal) { resolve(window.confirm(message)); return; }
      $('[data-confirm-text]', modal).textContent = message;
      var ok = $('[data-confirm-ok]', modal);
      ok.textContent = label || 'Lanjutkan';
      ok.className = 'btn ' + (tone === 'danger' ? 'btn--danger-solid' : 'btn--primary');
      function done(result) {
        ok.removeEventListener('click', yes);
        modal.removeEventListener('click', no);
        closeModal(modal);
        resolve(result);
      }
      function yes() { done(true); }
      function no(e) { if (e.target.closest('[data-modal-close]') || e.target.classList.contains('modal__scrim')) done(false); }
      ok.addEventListener('click', yes);
      modal.addEventListener('click', no);
      openModal(modal);
    });
  }

  /* ---------- Dropdown profil ---------- */
  function initMenus() {
    $$('[data-menu-toggle]').forEach(function (btn) {
      var menu = $(btn.dataset.menuToggle);
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var open = !menu.classList.contains('is-open');
        menu.classList.toggle('is-open', open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) { var first = $('.menu__item', menu); if (first) first.focus(); }
      });
      document.addEventListener('click', function (e) {
        if (!menu.contains(e.target)) { menu.classList.remove('is-open'); btn.setAttribute('aria-expanded', 'false'); }
      });
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var modal = $$('.modal.is-open').pop();
    if (modal) { closeModal(modal); return; }
    $$('.menu.is-open').forEach(function (m) { m.classList.remove('is-open'); });
    $$('[data-menu-toggle]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
    document.body.classList.remove('nav-open');
  });

  /* ---------- Sidebar ---------- */
  function initSidebar() {
    var toggle = $('[data-nav-toggle]');
    if (toggle) toggle.addEventListener('click', function () { document.body.classList.toggle('nav-open'); });
    var scrim = $('.scrim');
    if (scrim) scrim.addEventListener('click', function () { document.body.classList.remove('nav-open'); });

    $$('[data-nav-group]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var group = btn.closest('.nav-group');
        var open = group.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        setTimeout(moveIndicator, 260);
      });
    });
    moveIndicator();
    $$('.sidebar__nav .nav-item').forEach(function (item) {
      item.addEventListener('mouseenter', function () { moveIndicator(item); });
      item.addEventListener('mouseleave', function () { moveIndicator(); });
    });
  }
  function moveIndicator(target) {
    var nav = $('.sidebar__nav'), bar = $('.nav-indicator');
    if (!nav || !bar) return;
    var item = (target && target.nodeType === 1) ? target : $('.nav-item.is-active', nav);
    if (!item) { bar.style.opacity = '0'; return; }
    var y = item.offsetTop + (item.offsetHeight - bar.offsetHeight) / 2;
    bar.style.transform = 'translateY(' + y + 'px)';
    bar.style.opacity = '1';
  }

  /* ---------- Hitung naik angka statistik ---------- */
  function initCounters() {
    $$('[data-count]').forEach(function (el) {
      var target = parseInt(el.dataset.count, 10) || 0;
      if (reduceMotion || target === 0) { el.textContent = target.toLocaleString('id-ID'); return; }
      var start = performance.now(), dur = 700;
      (function tick(now) {
        var p = Math.min(1, (now - start) / dur);
        var eased = 1 - Math.pow(1 - p, 3);
        el.textContent = Math.round(target * eased).toLocaleString('id-ID');
        if (p < 1) requestAnimationFrame(tick);
      })(start);
    });
  }

  /* ---------- Tabel sisi klien: pencarian + pagination ---------- */
  function initTables() {
    $$('[data-table]').forEach(function (wrap) {
      var rows = $$('tbody tr', wrap);
      var size = parseInt(wrap.dataset.pageSize || '20', 10);
      var search = $('[data-table-search]', wrap);
      var info = $('[data-table-info]', wrap);
      var pager = $('[data-table-pager]', wrap);
      var empty = $('[data-table-empty]', wrap);
      var page = 1, filtered = rows;

      function render() {
        var pages = Math.max(1, Math.ceil(filtered.length / size));
        page = Math.min(page, pages);
        rows.forEach(function (r) { r.hidden = true; });
        filtered.slice((page - 1) * size, page * size).forEach(function (r) { r.hidden = false; });
        if (empty) empty.hidden = filtered.length > 0;
        if (info) {
          info.textContent = filtered.length === 0 ? 'Tidak ada baris yang cocok'
            : 'Menampilkan ' + ((page - 1) * size + 1) + '–' + Math.min(filtered.length, page * size) + ' dari ' + filtered.length + ' baris';
        }
        if (!pager) return;
        pager.innerHTML = '';
        var add = function (label, target, opts) {
          var b = document.createElement('button');
          b.type = 'button';
          b.innerHTML = label;
          if (opts && opts.aria) b.setAttribute('aria-label', opts.aria);
          if (opts && opts.current) { b.className = 'is-current'; b.setAttribute('aria-current', 'page'); }
          b.disabled = !!(opts && opts.disabled);
          b.addEventListener('click', function () { page = target; render(); });
          pager.appendChild(b);
        };
        add('&lsaquo;', page - 1, { disabled: page === 1, aria: 'Halaman sebelumnya' });
        for (var i = 1; i <= pages; i++) {
          if (pages > 7 && i > 2 && i < pages - 1 && Math.abs(i - page) > 1) {
            if (i === 3 || i === pages - 2) { var gap = document.createElement('span'); gap.textContent = '…'; pager.appendChild(gap); }
            continue;
          }
          add(String(i), i, { current: i === page });
        }
        add('&rsaquo;', page + 1, { disabled: page === pages, aria: 'Halaman berikutnya' });
      }
      if (search) {
        search.addEventListener('input', function () {
          var q = search.value.trim().toLowerCase();
          filtered = rows.filter(function (r) { return !q || (r.dataset.search || r.textContent).toLowerCase().indexOf(q) !== -1; });
          page = 1;
          render();
        });
      }
      render();
    });
  }

  /* ---------- Formulir khusus ---------- */
  function updateScoreHint(group) {
    var hint = group.parentNode.querySelector('[data-score-hint]') || $('[data-score-hint="' + group.dataset.criterion + '"]');
    if (!hint) return;
    var checked = $('input:checked', group);
    var labels = JSON.parse(group.dataset.labels || '{}');
    hint.textContent = checked ? checked.value + ' — ' + (labels[checked.value] || '') : 'Belum dinilai';
  }
  function initForms() {
    $$('[data-toggle-password]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var input = $(btn.dataset.togglePassword);
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.innerHTML = '<i data-lucide="' + (show ? 'eye-off' : 'eye') + '" class="icon"></i>';
        icons(btn);
      });
    });
    $$('[data-autosubmit]').forEach(function (el) {
      el.addEventListener('change', function () { el.form.setAttribute('data-no-lock', ''); el.form.submit(); });
    });
    $$('.score').forEach(function (group) {
      group.addEventListener('change', function () { updateScoreHint(group); });
      updateScoreHint(group);
    });

    // Total bobot dihitung langsung saat diketik (dalam satuan 1/10000).
    var weightForm = $('[data-weights]');
    if (weightForm) {
      var total = $('[data-weight-total]', weightForm), box = $('.weight-total', weightForm), submit = $('[data-weight-submit]', weightForm);
      var recalc = function () {
        var units = 0, valid = true;
        $$('[data-weight]', weightForm).forEach(function (input) {
          var v = parseFloat(String(input.value).replace(',', '.'));
          if (isNaN(v) || v <= 0) { valid = false; return; }
          units += Math.round(v * 10000);
        });
        total.textContent = (units / 10000).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
        var ok = valid && units === 10000;
        box.classList.toggle('is-valid', ok);
        box.classList.toggle('is-invalid', !ok);
        $('[data-weight-msg]', weightForm).textContent = ok ? 'Total bobot sudah 1,00.'
          : (valid ? 'Total harus tepat 1,00 — selisih ' + ((units - 10000) / 10000).toLocaleString('id-ID', { maximumFractionDigits: 4, signDisplay: 'always' }) + '.'
                   : 'Setiap bobot harus berupa angka lebih besar dari 0.');
        if (submit) submit.disabled = !ok;
      };
      weightForm.addEventListener('input', recalc);
      recalc();
    }

    $$('[data-file-input]').forEach(function (input) {
      input.addEventListener('change', function () {
        var out = $(input.dataset.fileInput);
        if (out) out.textContent = input.files.length ? input.files[0].name + ' (' + Math.ceil(input.files[0].size / 1024) + ' KB)' : 'Belum ada berkas dipilih';
      });
    });
  }

  /* ---------- Halaman masuk ---------- */
  function initLogin() {
    var login = $('.login');
    if (!login) return;
    if (login.dataset.failed === '1' && !reduceMotion) {
      login.classList.add('is-shaking');
      login.addEventListener('animationend', function () { login.classList.remove('is-shaking'); }, { once: true });
    }
    if (login.dataset.failed === '1') { var pw = $('#password'); if (pw) pw.focus(); }
  }

  /* ---------- Laporan ---------- */
  function initReports() {
    $$('[data-print]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (btn.dataset.print === 'pdf') toast('Pada dialog cetak, pilih tujuan "Simpan sebagai PDF" lalu klik Simpan.', 'info');
        setTimeout(function () { window.print(); }, btn.dataset.print === 'pdf' ? 500 : 0);
      });
    });
    $$('[data-scroll-to]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var target = $(btn.dataset.scrollTo);
        if (target) target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    icons();
    initToasts();
    initMenus();
    initSidebar();
    initCounters();
    initTables();
    initForms();
    initLogin();
    initReports();
    var auto = $('[data-modal-autoopen]');
    if (auto) openModal(auto);
  });
})();
