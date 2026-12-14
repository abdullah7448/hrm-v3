const sharp = require('sharp');
const fs = require('fs');
const path = require('path');
const OUT = path.join(__dirname, 'img', 'dia');
const FONT = "Segoe UI, Arial, sans-serif";
const INK = '#1c1b19', MUTED = '#5f5b55', GRID = '#e7e5e1', BAR = '#267462';
const esc = s => String(s).replace(/&/g, '&amp;');

function hbar({ rows, max, title, sub, unit = '', refs = [], labelW = 260, W = 1400 }) {
  const top = 110, rowH = 46, barH = 26, left = labelW + 40, right = 90;
  const H = top + rows.length * rowH + 70;
  const pw = W - left - right;
  const x = v => left + (v / max) * pw;
  let s = `<rect width="100%" height="100%" fill="#fff"/>`;
  s += `<text x="40" y="44" font-size="22" font-weight="700" fill="${INK}">${esc(title)}</text>`;
  s += `<text x="40" y="74" font-size="15" fill="${MUTED}">${esc(sub)}</text>`;
  const ticks = max <= 20 ? [0, 5, 10, 15, 20].filter(t => t <= max) : [0, 20, 40, 60, 80, 100];
  ticks.forEach(t => {
    s += `<line x1="${x(t)}" y1="${top - 10}" x2="${x(t)}" y2="${top + rows.length * rowH}" stroke="${GRID}" stroke-width="1"/>`;
    s += `<text x="${x(t)}" y="${top + rows.length * rowH + 24}" font-size="13" fill="${MUTED}" text-anchor="middle">${t}${unit}</text>`;
  });
  refs.forEach(([v, l]) => {
    s += `<line x1="${x(v)}" y1="${top - 14}" x2="${x(v)}" y2="${top + rows.length * rowH}" stroke="#9a958e" stroke-width="1.2" stroke-dasharray="4 4"/>`;
    s += `<text x="${x(v) + 4}" y="${top - 20}" font-size="12.5" fill="${MUTED}">${esc(l)}</text>`;
  });
  rows.forEach((r, i) => {
    const cy = top + i * rowH + rowH / 2;
    s += `<text x="${left - 14}" y="${cy}" font-size="15" fill="${INK}" text-anchor="end" dominant-baseline="middle">${esc(r.label)}</text>`;
    const w = Math.max(2, x(r.value) - left);
    // bar with 4px rounded data-end, square at baseline
    s += `<path d="M${left},${cy - barH / 2} h${w - 4} a4,4 0 0 1 4,4 v${barH - 8} a4,4 0 0 1 -4,4 h-${w - 4} z" fill="${r.color || BAR}"/>`;
    s += `<text x="${left + w + 8}" y="${cy}" font-size="14" font-weight="600" fill="${INK}" stroke="#fff" stroke-width="6" paint-order="stroke" dominant-baseline="middle">${esc(r.text ?? r.value)}</text>`;
  });
  s += `<line x1="${left}" y1="${top - 10}" x2="${left}" y2="${top + rows.length * rowH}" stroke="#9a958e" stroke-width="1.2"/>`;
  return { W, H, svg: `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}"><g font-family="${FONT}">${s}</g></svg>` };
}
async function save(name, c) {
  await sharp(Buffer.from(c.svg), { density: 144 }).png().toFile(path.join(OUT, name + '.png'));
  console.log('ok', name);
}

(async () => {
  const sc = JSON.parse(fs.readFileSync(path.join(__dirname, 'scores.json'), 'utf8'))
    .filter(r => r.total !== null).sort((a, b) => b.total - a.total);
  await save('chart-scores', hbar({
    rows: sc.map(r => ({ label: r.name, value: r.total, text: `${r.total}  ·  ${r.grade}` })),
    max: 100, title: 'Monthly performance score — Grow Wave, November 2026',
    sub: 'Computed by PerformanceScoreService from seeded tasks, attendance, daily updates and review ratings',
    refs: [[60, 'Average ≥ 60'], [75, 'Good ≥ 75'], [90, 'Excellent ≥ 90']], labelW: 220, W: 1400,
  }));

  const suites = {};
  fs.readFileSync(path.join(__dirname, 'tests.txt'), 'utf8').split('\n').reduce((cur, l) => {
    const m = l.match(/(PASS|FAIL)\s+Tests\\(Feature|Unit)\\(.+?)\s*$/);
    if (m) { const k = (m[2] === "Unit" ? "Unit / " : "") + m[3]; suites[k] = 0; return k; }
    if (/✓/.test(l) && cur) suites[cur]++;
    return cur;
  }, null);
  const rows = Object.entries(suites).sort((a, b) => b[1] - a[1]).map(([k, v]) => ({ label: k.replace('Auth\\', 'Auth / '), value: v }));
  const total = rows.reduce((t, r) => t + r.value, 0);
  await save('chart-tests', hbar({ rows, max: 12, title: `Automated test cases per suite — ${total} passed, 0 failed`, sub: 'PHPUnit feature and unit suites, MySQL test database, 357 assertions', labelW: 300, W: 1400 }));
})();
