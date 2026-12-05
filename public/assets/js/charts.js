/**
 * Grafik dashboard (Chart.js). Data dibaca dari elemen
 * <script type="application/json" id="dashboard-data"> yang diisi server dari database.
 */
(function () {
  'use strict';
  var source = document.getElementById('dashboard-data');
  if (!source || !window.Chart) return;
  var data = JSON.parse(source.textContent);
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  var NAVY = '#142B3D', NAVY2 = '#34586D', GOLD = '#C2A164', MUTED = '#647480', GRID = '#E0E5E8';
  var SUCCESS = '#287A54', DANGER = '#B84040', NEUTRAL = '#B8C3CA';

  Chart.defaults.font.family = '"DM Sans", "Segoe UI", sans-serif';
  Chart.defaults.font.size = 12;
  Chart.defaults.color = MUTED;
  Chart.defaults.animation = reduce ? false : { duration: 600, easing: 'easeOutCubic' };
  Chart.defaults.plugins.legend.display = false;
  Chart.defaults.plugins.tooltip.backgroundColor = NAVY;
  Chart.defaults.plugins.tooltip.padding = 10;
  Chart.defaults.plugins.tooltip.cornerRadius = 6;
  Chart.defaults.plugins.tooltip.titleFont = { family: '"Manrope", sans-serif', weight: '700', size: 12 };

  var fmt = function (v, d) { return Number(v).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d }); };

  var weights = document.getElementById('chart-weights');
  if (weights) {
    new Chart(weights, {
      type: 'bar',
      data: {
        labels: data.weights.map(function (w) { return w.code; }),
        datasets: [{
          data: data.weights.map(function (w) { return w.weight; }),
          backgroundColor: data.weights.map(function (w) { return w.attribute === 'cost' ? GOLD : NAVY2; }),
          borderRadius: 4, maxBarThickness: 34
        }]
      },
      options: {
        maintainAspectRatio: false,
        scales: {
          x: { grid: { display: false }, border: { color: GRID }, ticks: { font: { weight: '600' }, color: NAVY } },
          y: { beginAtZero: true, grid: { color: GRID }, border: { display: false }, ticks: { callback: function (v) { return fmt(v, 2); } } }
        },
        plugins: {
          tooltip: {
            callbacks: {
              title: function (items) { var w = data.weights[items[0].dataIndex]; return w.code + ' · ' + w.name; },
              label: function (item) { var w = data.weights[item.dataIndex]; return 'Bobot ' + fmt(w.weight, 2) + ' · ' + (w.attribute === 'cost' ? 'Cost' : 'Benefit'); }
            }
          }
        }
      }
    });
  }

  function doughnut(id, values, colors, labels) {
    var el = document.getElementById(id);
    if (!el) return;
    var total = values.reduce(function (a, b) { return a + b; }, 0);
    new Chart(el, {
      type: 'doughnut',
      data: {
        labels: labels,
        datasets: [{
          data: total === 0 ? [1] : values,
          backgroundColor: total === 0 ? ['#EEF1F3'] : colors,
          borderWidth: 2, borderColor: '#FFFFFF', hoverOffset: 4
        }]
      },
      options: {
        maintainAspectRatio: false, cutout: '68%',
        plugins: {
          tooltip: {
            enabled: total > 0,
            callbacks: { label: function (item) { return ' ' + item.label + ': ' + item.raw + ' (' + fmt(item.raw / total * 100, 1) + '%)'; } }
          }
        }
      }
    });
  }

  doughnut('chart-eligibility',
    [data.eligibility.layak, data.eligibility.menunggu, data.eligibility.tidak_layak],
    [SUCCESS, NEUTRAL, DANGER], ['Layak', 'Menunggu verifikasi', 'Tidak layak']);

  doughnut('chart-selection',
    [data.selection.disetujui, data.selection.direkomendasikan, data.selection.menunggu, data.selection.tidak_disetujui],
    [SUCCESS, GOLD, NEUTRAL, DANGER], ['Disetujui', 'Direkomendasikan', 'Menunggu verifikasi', 'Tidak disetujui']);
})();
