<script>
(function(){
  const fmtRp = v => 'Rp ' + Number(v||0).toLocaleString('id-ID');
  const labels = @json($labels);
  const cur = @json($thisPeriod);
  const prev = @json($prevPeriod);
  const hours = @json($hourLabels);
  const hourData = @json($hourData);
  const outletNames = @json($outletNames);
  const outletTotals = @json($outletTotals);

  if (window.Chart) {
    Chart.defaults.font.family = "'Instrument Sans', system-ui, sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#667085';

    // Ikuti aksen tema/brand aktif (--app-primary), fallback kobalt.
    const css = getComputedStyle(document.documentElement);
    const brand = (css.getPropertyValue('--app-primary') || '').trim() || '#1D4ED8';
    const border = (css.getPropertyValue('--app-border') || '').trim() || '#E4E8F0';
    const surface = (css.getPropertyValue('--app-surface') || '').trim() || '#FFFFFF';
    const r = parseInt(brand.slice(1, 3), 16) || 29;
    const g = parseInt(brand.slice(3, 5), 16) || 78;
    const b = parseInt(brand.slice(5, 7), 16) || 216;
    const brandAlpha = a => `rgba(${r}, ${g}, ${b}, ${a})`;

    const tooltipStyle = {
      backgroundColor: '#0B1220',
      titleColor: '#FFFFFF',
      bodyColor: 'rgba(255,255,255,0.78)',
      borderColor: 'rgba(255,255,255,0.08)',
      borderWidth: 1,
      padding: 10,
      cornerRadius: 10,
      displayColors: true,
      boxPadding: 4,
      usePointStyle: true,
    };

    const c1 = document.getElementById('dashRevenue');
    if (c1) {
      const ctx = c1.getContext('2d');
      const grad = ctx.createLinearGradient(0, 0, 0, 300);
      grad.addColorStop(0, brandAlpha(0.22));
      grad.addColorStop(0.7, brandAlpha(0.04));
      grad.addColorStop(1, brandAlpha(0));
      new Chart(c1, {
        type: 'line',
        data: {
          labels,
          datasets: [
            {
              label: 'Periode ini', data: cur, borderColor: brand, backgroundColor: grad,
              fill: true, tension: 0.4, cubicInterpolationMode: 'monotone', pointRadius: 0,
              pointHoverRadius: 4, pointHoverBackgroundColor: brand, pointHoverBorderColor: '#fff',
              borderWidth: 2.2,
            },
            {
              label: 'Periode lalu', data: prev, borderColor: '#94A3B8', borderDash: [5, 5],
              fill: false, tension: 0.4, cubicInterpolationMode: 'monotone', pointRadius: 0,
              pointHoverRadius: 3, borderWidth: 1.6,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { display: false },
            tooltip: { ...tooltipStyle, callbacks: { label: c => ' ' + c.dataset.label + ': ' + fmtRp(c.parsed.y) } },
          },
          scales: {
            x: { grid: { display: false }, border: { display: false }, ticks: { maxTicksLimit: 8, maxRotation: 0 } },
            y: {
              border: { display: false },
              grid: { color: border, drawTicks: false },
              ticks: { padding: 8, callback: v => (v >= 1e6 ? (v / 1e6) + 'jt' : (v >= 1e3 ? (v / 1e3) + 'rb' : v)) },
            },
          },
        },
      });
    }

    const c2 = document.getElementById('salesByOutlet');
    if (c2) {
      new Chart(c2, {
        type: 'doughnut',
        data: {
          labels: outletNames.length ? outletNames : ['Belum ada data'],
          datasets: [{
            data: outletTotals.length ? outletTotals : [1],
            backgroundColor: [brand, '#D97706', '#059669', '#0369A1', '#94A3B8'],
            borderColor: surface,
            borderWidth: 3,
            hoverOffset: 4,
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '70%',
          plugins: {
            legend: { display: false },
            tooltip: {
              ...tooltipStyle,
              callbacks: {
                label: c => ' ' + c.label + ': ' + (outletTotals.length ? fmtRp(c.parsed) : '-'),
              },
            },
          },
        },
      });
    }

    const c3 = document.getElementById('hourlySales');
    if (c3) {
      new Chart(c3, {
        type: 'bar',
        data: {
          labels: hours,
          datasets: [{
            data: hourData,
            backgroundColor: brandAlpha(0.85),
            hoverBackgroundColor: brand,
            borderRadius: 6,
            borderSkipped: false,
            maxBarThickness: 22,
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: { ...tooltipStyle, callbacks: { label: c => ' ' + fmtRp(c.parsed.y) } },
          },
          scales: {
            x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 8 } },
            y: {
              border: { display: false },
              grid: { color: border, drawTicks: false },
              ticks: { padding: 8, callback: v => (v >= 1e6 ? (v / 1e6) + 'jt' : (v >= 1e3 ? (v / 1e3) + 'rb' : v)) },
            },
          },
        },
      });
    }

    // Sparkline: garis lurus (tension 0) agar bezier tidak pernah melingkar jadi "elips".
    const spark = (id, data, color) => {
      const el = document.getElementById(id);
      if (!el) return;
      new Chart(el, {
        type: 'line',
        data: { labels: data.map((_, i) => i), datasets: [{ data, borderColor: color, fill: false, tension: 0, pointRadius: 0, borderWidth: 2 }] },
        options: {
          responsive: true, maintainAspectRatio: false,
          plugins: { legend: { display: false }, tooltip: { enabled: false } },
          scales: { x: { display: false }, y: { display: false } },
          animation: false,
        },
      });
    };
    spark('sparkRev', @json(array_values($sparkRev ?: [0])), brand);
    spark('sparkCount', cur.slice(-10), brand);
    spark('sparkAvg', cur.slice(-10).map((v, i) => v > 0 ? v / Math.max(1, @json($todayCount)) : 0), '#D97706');
    spark('sparkMargin', @json(array_values($marginSpark ?? [0])), '#059669');
  }

  // theme toggle sederhana
  document.querySelectorAll('[data-theme-toggle]').forEach(b => b.addEventListener('click', () => {
    const r = document.documentElement;
    const next = r.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    r.setAttribute('data-bs-theme', next);
    try { localStorage.setItem('posresto.theme', JSON.stringify({ mode: next })); } catch (e) {}
  }));
})();
</script>
