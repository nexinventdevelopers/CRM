/**
 * Dashboard charts (Chart.js, self-hosted). Colours come from the CSS tokens,
 * so charts follow the light/dark theme.
 */
const data = JSON.parse(document.getElementById('dashboard-data').textContent);
const css = (v) => getComputedStyle(document.documentElement).getPropertyValue(v).trim();
const short = (n) => (n >= 1e6 ? `${(n / 1e6).toFixed(1).replace(/\.0$/, '')}M` : n >= 1e3 ? `${Math.round(n / 1e3)}K` : n);
let charts = [];

function draw() {
  charts.forEach((c) => c.destroy());
  const text = css('--text-subtle');
  const grid = css('--border');
  Chart.defaults.font.family = css('--font-sans');
  Chart.defaults.font.size = 12;
  Chart.defaults.color = text;

  const tooltip = {
    backgroundColor: css('--gray-900'), padding: 10, cornerRadius: 8, displayColors: true, boxPadding: 4,
    titleFont: { weight: '600' },
  };

  charts.push(new Chart(document.getElementById('chart-stages'), {
    type: 'bar',
    data: {
      labels: data.stages.map((s) => s.name),
      datasets: [{
        label: 'Value',
        data: data.stages.map((s) => Number(s.value)),
        backgroundColor: data.stages.map((s) => `${s.color}d9`),
        hoverBackgroundColor: data.stages.map((s) => s.color),
        borderRadius: 8, borderSkipped: false, maxBarThickness: 56,
      }],
    },
    options: {
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { ...tooltip, callbacks: { label: (c) => ` ${data.currency} ${Number(c.raw).toLocaleString()} · ${data.stages[c.dataIndex].deals} deals` } },
      },
      scales: {
        x: { grid: { display: false }, border: { display: false } },
        y: { grid: { color: grid }, border: { display: false }, ticks: { callback: (v) => short(v) } },
      },
    },
  }));

  charts.push(new Chart(document.getElementById('chart-flow'), {
    type: 'line',
    data: {
      labels: data.months.map((m) => m.label),
      datasets: [
        { label: 'New leads', data: data.months.map((m) => m.created), borderColor: css('--accent'), backgroundColor: `${css('--accent')}22`, fill: true, tension: .35, pointRadius: 3, pointHoverRadius: 5, borderWidth: 2 },
        { label: 'Won', data: data.months.map((m) => m.won), borderColor: css('--success'), backgroundColor: 'transparent', tension: .35, pointRadius: 3, pointHoverRadius: 5, borderWidth: 2, borderDash: [5, 4] },
      ],
    },
    options: {
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 6, padding: 16 } },
        tooltip,
      },
      scales: {
        x: { grid: { display: false }, border: { display: false } },
        y: { beginAtZero: true, grid: { color: grid }, border: { display: false }, ticks: { precision: 0 } },
      },
    },
  }));
}

draw();
window.addEventListener('themechange', () => requestAnimationFrame(draw));
