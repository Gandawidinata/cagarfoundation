/**
 * Latar dither dinamis halaman masuk.
 *
 * Bidang aliran (flow field) dihitung per sel grid, dikuantisasi dengan
 * matriks Bayer 4×4, lalu digambar sebagai kotak emas dengan ukuran
 * bertingkat di atas navy — pola halftone yang bergerak perlahan.
 * Gerak berhenti bila tab tersembunyi atau dijeda lewat tombol; melambat bila
 * sistem meminta gerak dikurangi (prefers-reduced-motion).
 */
(function () {
  'use strict';
  var canvas = document.querySelector('[data-dither]');
  if (!canvas || !canvas.getContext) return;

  var ctx = canvas.getContext('2d', { alpha: false });
  var CELL = 8;
  var NAVY = '#142B3D';
  var GOLD = '#C2A164';
  var SIZES = [0, 0.14, 0.28, 0.44, 0.62, 0.8];           // sisi kotak relatif terhadap sel
  var BAYER = [0, 8, 2, 10, 12, 4, 14, 6, 3, 11, 1, 9, 15, 7, 13, 5];
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  var dpr = 1, cols = 0, rows = 0, w = 0, h = 0;
  var pointer = { x: -9999, y: -9999, tx: -9999, ty: -9999, power: 0 };
  var raf = 0, last = 0, time = 0;

  function resize() {
    var rect = canvas.getBoundingClientRect();
    dpr = Math.min(window.devicePixelRatio || 1, 1.5);
    w = Math.max(1, Math.round(rect.width));
    h = Math.max(1, Math.round(rect.height));
    canvas.width = Math.round(w * dpr);
    canvas.height = Math.round(h * dpr);
    cols = Math.ceil(w / CELL) + 1;
    rows = Math.ceil(h / CELL) + 1;
    draw();
  }

  function field(x, y, t) {
    var u = x * 0.0032, v = y * 0.0032;
    var warp = Math.sin(v * 3.1 + t * 0.21) * 0.62 + Math.sin((u + v) * 2.3 - t * 0.16) * 0.38;
    var band = Math.sin(u * 4.4 - v * 5.8 + warp * 2.5 + t * 0.11);
    var fine = Math.sin(u * 9.3 + v * 3.4 + warp * 1.4 - t * 0.19);
    return 0.5 + 0.5 * (band * 0.78 + fine * 0.22);
  }

  function draw() {
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.fillStyle = NAVY;
    ctx.fillRect(0, 0, w, h);
    ctx.fillStyle = GOLD;
    var levels = SIZES.length - 1;
    var r2 = 150 * 150;
    for (var j = 0; j < rows; j++) {
      var y = j * CELL;
      for (var i = 0; i < cols; i++) {
        var x = i * CELL;
        var n = field(x, y, time);
        if (pointer.power > 0.01) {
          var dx = x - pointer.x, dy = y - pointer.y, d2 = dx * dx + dy * dy;
          if (d2 < r2) n += (1 - d2 / r2) * 0.3 * pointer.power;
        }
        // Kontras ditingkatkan lalu dikuantisasi dengan ambang Bayer.
        n = Math.min(1, Math.max(0, (n - 0.5) * 1.5 + 0.5));
        var level = Math.floor(n * levels + (BAYER[(j & 3) * 4 + (i & 3)] + 0.5) / 16);
        if (level <= 0) continue;
        if (level > levels) level = levels;
        var s = CELL * SIZES[level];
        var o = (CELL - s) / 2;
        ctx.fillRect(x + o, y + o, s, s);
      }
    }
  }

  function frame(now) {
    raf = requestAnimationFrame(frame);
    if (now - last < 42) return;                       // ±24 fps cukup untuk gerak lambat
    var dt = Math.min(0.1, (now - last) / 1000);
    last = now;
    time += dt * (reduce.matches ? 1.4 : 2.6);   // lebih pelan bila sistem meminta gerak dikurangi
    pointer.x += (pointer.tx - pointer.x) * 0.12;
    pointer.y += (pointer.ty - pointer.y) * 0.12;
    pointer.power *= 0.97;
    draw();
  }

  // Latar dianimasikan atas permintaan pemilik aplikasi. Pengguna dapat menjedanya
  // lewat tombol di pojok kiri bawah; pilihan disimpan di peramban.
  var paused = false;
  try { paused = localStorage.getItem('cagar-dither-paused') === '1'; } catch (e) {}
  var toggle = document.querySelector('[data-dither-toggle]');

  function syncToggle() {
    if (!toggle) return;
    toggle.setAttribute('aria-pressed', paused ? 'true' : 'false');
    toggle.setAttribute('aria-label', paused ? 'Jalankan animasi latar' : 'Jeda animasi latar');
    toggle.title = paused ? 'Jalankan animasi latar' : 'Jeda animasi latar';
    toggle.innerHTML = '<i data-lucide="' + (paused ? 'play' : 'pause') + '" class="icon"></i>';
    if (window.lucide) window.lucide.createIcons({ attrs: { 'stroke-width': 1.75 }, root: toggle });
  }

  function start() {
    cancelAnimationFrame(raf);
    if (paused || document.hidden) { draw(); return; }
    last = performance.now();
    raf = requestAnimationFrame(frame);
  }

  if (toggle) {
    toggle.addEventListener('click', function () {
      paused = !paused;
      try { localStorage.setItem('cagar-dither-paused', paused ? '1' : '0'); } catch (e) {}
      syncToggle();
      start();
    });
  }

  window.addEventListener('pointermove', function (e) {
    var rect = canvas.getBoundingClientRect();
    pointer.tx = e.clientX - rect.left;
    pointer.ty = e.clientY - rect.top;
    if (pointer.x < -999) { pointer.x = pointer.tx; pointer.y = pointer.ty; }
    pointer.power = 1;
  }, { passive: true });

  var resizeTimer;
  window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(resize, 120);
  });
  document.addEventListener('visibilitychange', start);

  time = 12;   // titik awal dengan komposisi pita yang seimbang
  resize();
  syncToggle();
  start();
})();
