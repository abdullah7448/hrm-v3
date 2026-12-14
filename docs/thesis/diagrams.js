// Generates all thesis diagrams as SVG -> PNG (via sharp).
const sharp = require('sharp');
const fs = require('fs');
const path = require('path');
const OUT = path.join(__dirname, 'img', 'dia');
fs.mkdirSync(OUT, { recursive: true });

const C = {
  ink: '#1c1b19', muted: '#5f5b55', line: '#6b7a76', grid: '#e7e5e1',
  b50: '#f0f9f6', b100: '#d9f0e8', b200: '#b5e0d2', b500: '#358f79', b600: '#267462', b700: '#215e51', b800: '#1e4c43',
  amber50: '#fdf6e7', amber: '#b7791f', red50: '#fdeeee', red: '#b4443c', gray50: '#f7f6f4', gray200: '#e2dfda',
};
const FONT = "Segoe UI, Arial, Helvetica, sans-serif";
const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

function svgDoc(w, h, body) {
  return `<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}">
<defs>
 <marker id="ar" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="8" markerHeight="8" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="${C.line}"/></marker>
 <marker id="arB" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="8" markerHeight="8" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="${C.b700}"/></marker>
</defs>
<rect width="100%" height="100%" fill="#ffffff"/>
<g font-family="${FONT}">${body}</g></svg>`;
}
function text(x, y, s, o = {}) {
  const size = o.size || 15, anchor = o.anchor || 'middle', weight = o.weight || 400, fill = o.fill || C.ink;
  const lines = Array.isArray(s) ? s : [s];
  const lh = o.lh || size * 1.3;
  const y0 = y - ((lines.length - 1) * lh) / 2;
  return lines.map((l, i) => `<text x="${x}" y="${y0 + i * lh}" font-size="${size}" font-weight="${weight}" fill="${fill}" text-anchor="${anchor}" dominant-baseline="middle"${o.italic ? ' font-style="italic"' : ''}${o.mono ? ` font-family="Consolas, monospace"` : ''}>${esc(l)}</text>`).join('');
}
function box(x, y, w, h, label, o = {}) {
  const fill = o.fill || '#fff', stroke = o.stroke || C.b600, r = o.r ?? 8;
  let s = `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="${r}" fill="${fill}" stroke="${stroke}" stroke-width="${o.sw || 1.6}"${o.dash ? ' stroke-dasharray="6 4"' : ''}/>`;
  if (label !== undefined && label !== null) s += text(x + w / 2, y + h / 2, label, { size: o.size || 15, weight: o.weight || 500, fill: o.color || C.ink });
  return s;
}
function diamond(cx, cy, w, h, label, o = {}) {
  return `<polygon points="${cx},${cy - h / 2} ${cx + w / 2},${cy} ${cx},${cy + h / 2} ${cx - w / 2},${cy}" fill="${o.fill || C.amber50}" stroke="${o.stroke || C.amber}" stroke-width="1.6"/>` + text(cx, cy, label, { size: o.size || 14, weight: 500 });
}
function pill(cx, cy, w, h, label, o = {}) {
  return `<rect x="${cx - w / 2}" y="${cy - h / 2}" width="${w}" height="${h}" rx="${h / 2}" fill="${o.fill || C.b700}" stroke="none"/>` + text(cx, cy, label, { size: 15, weight: 600, fill: '#fff' });
}
function arrow(pts, o = {}) {
  const d = pts.map((p, i) => (i ? 'L' : 'M') + p[0] + ',' + p[1]).join(' ');
  let s = `<path d="${d}" fill="none" stroke="${o.color || C.line}" stroke-width="${o.sw || 1.6}" marker-end="url(#${o.brand ? 'arB' : 'ar'})"${o.dash ? ' stroke-dasharray="6 4"' : ''}${o.both ? ` marker-start="url(#${o.brand ? 'arB' : 'ar'})"` : ''}/>`;
  if (o.label) {
    const [lx, ly] = o.at || [(pts[0][0] + pts[1][0]) / 2, (pts[0][1] + pts[1][1]) / 2];
    const w = o.label.length * 7.2 + 12;
    s += `<rect x="${lx - w / 2}" y="${ly - 11}" width="${w}" height="22" rx="4" fill="#fff"/>` + text(lx, ly, o.label, { size: 13, fill: o.lcolor || C.muted, weight: 500 });
  }
  return s;
}
function line(pts, o = {}) {
  const d = pts.map((p, i) => (i ? 'L' : 'M') + p[0] + ',' + p[1]).join(' ');
  return `<path d="${d}" fill="none" stroke="${o.color || C.line}" stroke-width="${o.sw || 1.5}"${o.dash ? ' stroke-dasharray="6 4"' : ''}/>`;
}
async function save(name, w, h, body) {
  const svg = svgDoc(w, h, body);
  fs.writeFileSync(path.join(OUT, name + '.svg'), svg);
  await sharp(Buffer.from(svg), { density: 144 }).png().toFile(path.join(OUT, name + '.png'));
  console.log('ok', name, w, h);
}

// ---------- ER helpers ----------
const ROW = 24, HEAD = 36;
function entH(e) { return HEAD + e.cols.length * ROW + 10; }
function entity(x, y, w, e) {
  const h = entH(e);
  let s = `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="6" fill="#fff" stroke="${C.b600}" stroke-width="1.6"/>`;
  s += `<path d="M${x},${y + 6} a6,6 0 0 1 6,-6 h${w - 12} a6,6 0 0 1 6,6 v${HEAD - 6} h-${w} z" fill="${C.b700}"/>`;
  s += text(x + w / 2, y + HEAD / 2, e.name, { size: 15, weight: 700, fill: '#fff' });
  e.cols.forEach((c, i) => {
    const cy = y + HEAD + 5 + i * ROW + ROW / 2;
    const [nm, ty, key] = c;
    if (key) {
      const col = key === 'PK' ? C.amber : C.b600;
      s += `<rect x="${x + 8}" y="${cy - 9}" width="26" height="18" rx="3" fill="${key === 'PK' ? C.amber50 : C.b50}" stroke="${col}" stroke-width="1"/>` + text(x + 21, cy, key, { size: 10, weight: 700, fill: col });
    }
    s += text(x + 42, cy, nm, { size: 13.5, anchor: 'start', weight: key === 'PK' ? 600 : 400 });
    s += text(x + w - 10, cy, ty, { size: 12, anchor: 'end', fill: C.muted, mono: true });
  });
  return { svg: s, x, y, w, h };
}
function crowLink(a, b, o = {}) {
  // a: hub side point [x,y] ("one"), b: satellite point [x,y] ("many"); horizontal elbow
  const midx = o.midx ?? (a[0] + b[0]) / 2;
  let s = line([a, [midx, a[1]], [midx, b[1]], b], { color: C.b700, sw: 1.5, dash: o.dash });
  // one marker: two ticks near a
  const da = Math.sign(midx - a[0]);
  s += line([[a[0] + da * 10, a[1] - 8], [a[0] + da * 10, a[1] + 8]], { color: C.b700, sw: 1.5 });
  s += line([[a[0] + da * 16, a[1] - 8], [a[0] + da * 16, a[1] + 8]], { color: C.b700, sw: 1.5 });
  // crow's foot near b
  const db = Math.sign(midx - b[0]);
  const fx = b[0] + db * 16;
  s += line([[fx, b[1]], [b[0], b[1] - 9]], { color: C.b700, sw: 1.5 }) + line([[fx, b[1]], [b[0], b[1] + 9]], { color: C.b700, sw: 1.5 });
  s += line([[b[0] + db * 22, b[1] - 8], [b[0] + db * 22, b[1] + 8]], { color: C.b700, sw: 1.5 });
  return s;
}
function starER(hub, left, right, o = {}) {
  const W = o.W || 1700, ew = o.ew || 330, hw = o.hw || 360, gap = 22, pad = 40;
  const colH = arr => arr.reduce((t, e) => t + entH(e), 0) + gap * (arr.length - 1);
  const H = Math.max(colH(left), colH(right), entH(hub)) + pad * 2 + (o.extraH || 0);
  let s = '';
  const hx = (W - hw) / 2, hy = (H - entH(hub)) / 2;
  const H0 = entity(hx, hy, hw, hub);
  const fr = (i, n) => { const m = (n - 1) / 2; return n < 2 ? 0.5 : 0.18 + 0.64 * (1 - Math.abs(i - m) / m); };
  const place = (arr, x, side) => {
    let y = (H - colH(arr)) / 2;
    const n = arr.length;
    arr.forEach((e, i) => {
      const E = entity(x, y, ew, e);
      s += E.svg;
      const by = y + HEAD / 2 + 4;
      const ay = H0.y + HEAD + 20 + (i + 0.5) * ((H0.h - HEAD - 30) / n);
      if (side === 'L') s += crowLink([hx, ay], [x + ew, by], { midx: hx - (hx - x - ew) * fr(i, n) });
      else s += crowLink([hx + hw, ay], [x, by], { midx: hx + hw + (x - hx - hw) * fr(i, n) });
      y += entH(e) + gap;
    });
  };
  place(left, pad, 'L');
  place(right, W - pad - ew, 'R');
  s += H0.svg;
  return { W, H, s };
}

(async () => {
  // =============== 1. System architecture ===============
  {
    const W = 1600, H = 1040; let s = '';
    const layer = (y, h, title, fill) => `<rect x="30" y="${y}" width="${W - 60}" height="${h}" rx="12" fill="${fill}" stroke="${C.gray200}"/>` + text(54, y + 22, title, { size: 14, weight: 700, anchor: 'start', fill: C.b800 });
    s += layer(20, 170, 'PRESENTATION TIER  (browser)', C.gray50);
    ['Super Admin console', 'Company Admin console', 'Employee self-service', 'Candidate apply funnel'].forEach((t, i) => { s += box(70 + i * 290, 60, 260, 56, t, { fill: '#fff' }); });
    s += box(1250, 60, 290, 56, 'Vue 3 + Inertia.js  ·  Tailwind CSS', { fill: C.b50, size: 14 });
    s += text(W / 2, 150, 'Single-page navigation (Inertia visits) · Ziggy route() helper · SweetAlert2 dialogs · Vite build', { size: 13.5, fill: C.muted });
    s += arrow([[W / 2, 190], [W / 2, 232]], { both: true, label: 'HTTPS  ·  Inertia JSON / HTML  ·  CSRF token', at: [W / 2 + 230, 211] });

    s += layer(236, 520, 'APPLICATION TIER  (Laravel 12 · PHP 8.2+)', C.b50);
    // middleware strip
    const mw = ['SecurityHeaders', 'Session + CSRF', 'auth / verified', 'EnsureAccountIsActive', 'role: (Spatie)', 'throttle'];
    mw.forEach((t, i) => { s += box(70 + i * 245, 272, 225, 46, t, { fill: '#fff', size: 14 }); if (i) s += arrow([[70 + i * 245 - 20, 295], [70 + i * 245, 295]]); });
    s += text(W / 2, 336, 'HTTP middleware pipeline (every web request)', { size: 13, fill: C.muted, italic: true });
    // controllers
    s += box(70, 360, 700, 170, null, { fill: '#fff' });
    s += text(420, 382, 'Controllers (20)', { size: 15, weight: 700 });
    const ctr = ['Company', 'Employee', 'Department', 'Position', 'Shift', 'Attendance', 'Biometric', 'Leave', 'Task', 'Kpi', 'Payroll', 'Candidate', 'CandidateFunnel', 'Document', 'Dashboard', 'Question', 'EmailTemplate', 'SystemSetting'];
    ctr.forEach((t, i) => { const cx = 90 + (i % 6) * 112, cy = 408 + Math.floor(i / 6) * 38; s += box(cx, cy, 104, 30, t, { fill: C.b50, stroke: C.b200, size: 11.5, r: 5, sw: 1 }); });
    s += box(830, 360, 700, 170, null, { fill: '#fff' });
    s += text(1180, 382, 'Domain services', { size: 15, weight: 700 });
    const svc = [['BiometricAttendanceService', 'punch → attendance'], ['TipsoiSyncService', 'cloud log pull'], ['PerformanceScoreService', 'weighted monthly score'], ['KpiService', 'role-based KPI templates'], ['CandidateApprovalService', 'candidate → employee (tx)']];
    svc.forEach(([a, b], i) => { const cx = 850 + (i % 2) * 340, cy = 404 + Math.floor(i / 2) * 42; s += box(cx, cy, 325, 36, null, { fill: C.b50, stroke: C.b200, sw: 1, r: 5 }) + text(cx + 10, cy + 18, a, { size: 13, weight: 600, anchor: 'start' }) + text(cx + 315, cy + 18, b, { size: 11.5, anchor: 'end', fill: C.muted }); });
    s += arrow([[770, 445], [830, 445]]);
    // models
    s += box(70, 560, 1460, 120, null, { fill: '#fff' });
    s += text(W / 2, 582, 'Eloquent models (22) — every tenant-owned query is constrained by company_id', { size: 15, weight: 700 });
    const mdl = ['Company', 'User', 'Department', 'Position', 'Shift', 'Attendance', 'Leave', 'Task', 'WorkUpdate', 'KpiTemplate', 'KpiDailyReport', 'KpiMonthlyReview', 'Payroll', 'Candidate', 'BiometricDevice', 'BiometricLog'];
    mdl.forEach((t, i) => { const cx = 90 + (i % 8) * 178, cy = 604 + Math.floor(i / 8) * 36; s += box(cx, cy, 168, 28, t, { fill: C.b50, stroke: C.b200, size: 12, r: 5, sw: 1 }); });
    s += arrow([[420, 530], [420, 560]]) + arrow([[1180, 530], [1180, 560]]);
    s += text(90, 718, 'Also: private document disk · SMTP mail · queue / cache tables · task scheduler', { size: 13.5, fill: C.muted, anchor: 'start' });

    s += arrow([[600, 756], [600, 800]], { both: true, label: 'PDO / SQL', at: [670, 778] });
    s += layer(800, 220, 'DATA & DEVICE TIER', C.gray50);
    s += `<ellipse cx="420" cy="860" rx="230" ry="22" fill="${C.b100}" stroke="${C.b600}" stroke-width="1.6"/>`;
    s += `<path d="M190,860 v110 a230,22 0 0 0 460,0 v-110" fill="${C.b50}" stroke="${C.b600}" stroke-width="1.6"/>`;
    s += text(420, 920, ['MySQL / MariaDB', '35 tables · InnoDB · FK constraints'], { size: 15, weight: 600 });
    s += box(820, 840, 300, 70, ['ZKTeco-style biometric', 'terminal (fingerprint / card)'], { fill: '#fff', size: 14 });
    s += box(1200, 840, 320, 70, ['WebSocket bridge (Node.js)', 'scripts/biometric-ws-server.mjs'], { fill: '#fff', size: 14 });
    s += box(1200, 935, 320, 66, ['Tipsoi Cloud attendance API', 'pulled by cron / sync button'], { fill: '#fff', size: 13.5, dash: true });
    s += arrow([[1120, 875], [1200, 875]], { label: 'WS frames' });
    s += arrow([[1360, 840], [1360, 760], [1300, 760], [1300, 680]], { brand: true });
    s += text(1215, 790, ['POST /api/biometric/*', '(shared secret)'], { size: 12.5, fill: C.b700, weight: 600 });
    s += arrow([[1520, 968], [1550, 968], [1550, 760], [1480, 760], [1480, 680]], { dash: true });
    await save('architecture', W, H, s);
  }

  // =============== 2. Multi-tenancy ===============
  {
    const W = 1600, H = 760; let s = '';
    s += box(60, 40, 300, 70, ['Super Admin', 'role: Super Admin · company_id = NULL'], { fill: C.amber50, stroke: C.amber, size: 14 });
    s += box(60, 160, 300, 70, ['Company Admin', 'role: Company Admin · company_id = 1'], { fill: C.b50, size: 14 });
    s += box(60, 280, 300, 70, ['Employee', 'role: Employee · company_id = 1'], { fill: '#fff', size: 14 });
    s += box(60, 400, 300, 70, ['Candidate (no login)', "session('company_id') from /apply/{slug}"], { fill: '#fff', size: 14, dash: true });
    // resolver
    s += box(470, 150, 380, 220, null, { fill: '#fff' });
    s += text(660, 178, 'Tenant resolution (Controller)', { size: 16, weight: 700 });
    s += text(490, 222, 'companyId =', { size: 14, anchor: 'start', mono: true });
    s += text(510, 250, "user.isSuperAdmin()", { size: 13.5, anchor: 'start', mono: true, fill: C.b700 });
    s += text(530, 276, "? session('active_company_id')", { size: 13.5, anchor: 'start', mono: true });
    s += text(530, 302, ': user.company_id', { size: 13.5, anchor: 'start', mono: true });
    s += text(660, 344, 'abort(403) if no company context', { size: 13, fill: C.red, italic: true });
    s += arrow([[360, 75], [420, 75], [420, 200], [470, 200]], { label: '“Manage” company', at: [420, 120] });
    s += arrow([[360, 195], [470, 230]]);
    s += arrow([[360, 315], [420, 315], [420, 280], [470, 280]]);
    s += arrow([[360, 435], [660, 435], [660, 370]], { dash: true, label: 'funnel only', at: [520, 435] });
    // query
    s += box(920, 200, 260, 120, ['Scoped query', "Model::where('company_id',", 'companyId)'], { fill: C.b50, size: 14 });
    s += arrow([[850, 260], [920, 260]], { brand: true });
    // DB partitions
    s += `<rect x="1240" y="40" width="320" height="680" rx="12" fill="${C.gray50}" stroke="${C.gray200}"/>`;
    s += text(1400, 66, 'Shared database (row-level tenancy)', { size: 14, weight: 700, fill: C.b800 });
    const ten = [['Company 1 · Grow Wave', true], ['Company 2 · Lenslumino', false], ['Company 3 · BuzzBlu', false]];
    ten.forEach(([t, act], i) => {
      const y = 92 + i * 205;
      s += box(1265, y, 270, 185, null, { fill: act ? C.b50 : '#fff', stroke: act ? C.b600 : C.gray200, sw: act ? 2 : 1.4 });
      s += text(1400, y + 24, t, { size: 14, weight: 700, fill: act ? C.b800 : C.muted });
      ['users · departments · shifts', 'attendances · leaves · payrolls', 'tasks · KPI reports · reviews', 'candidates · biometric devices'].forEach((r, j) => { s += text(1400, y + 60 + j * 30, r, { size: 12.5, fill: act ? C.ink : '#9a958e' }); });
    });
    s += arrow([[1180, 260], [1265, 200]], { brand: true });
    s += line([[1180, 280], [1225, 330], [1265, 380]], { color: C.red, dash: true });
    s += text(1215, 430, ['403 / 404', 'other tenants'], { size: 12.5, fill: C.red, weight: 600 });
    // guarantees
    s += box(60, 530, 1120, 190, null, { fill: '#fff', stroke: C.gray200 });
    s += text(80, 556, 'Isolation guarantees enforced in code and verified by feature tests', { size: 15, weight: 700, anchor: 'start' });
    ['Route-model lookups use where(company_id) → findOrFail(), so a foreign id returns 404 rather than another tenant’s record.',
      'Validation rules use Rule::exists(...)->where(company_id) for departments, shifts, KPI templates and department parents.',
      'Candidate documents live on the private disk and are streamed only after a company-scoped ownership check.',
      'Frozen companies or deactivated users are logged out by EnsureAccountIsActive on the next request.',
      'Unassigned biometric logs (no company yet) are visible to the Super Admin only.']
      .forEach((t, i) => { s += `<circle cx="92" cy="${592 + i * 26}" r="4" fill="${C.b600}"/>` + text(106, 592 + i * 26, t, { size: 13.5, anchor: 'start' }); });
    await save('multitenancy', W, H, s);
  }

  // =============== 3. ER diagrams ===============
  const PK = 'PK', FK = 'FK';
  const E = {
    companies: { name: 'companies', cols: [['id', 'bigint', PK], ['name', 'varchar'], ['email', 'varchar'], ['phone', 'varchar'], ['domain', 'varchar'], ['status', 'enum']] },
    users: { name: 'users', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['shift_id', 'bigint', FK], ['kpi_template_id', 'bigint', FK], ['emp_id', 'varchar'], ['name / email', 'varchar'], ['password', 'bcrypt'], ['designation', 'varchar'], ['department', 'varchar'], ['basic_salary', 'decimal'], ['tipsoi_identifier', 'varchar'], ['employment_status', 'varchar'], ['is_active', 'bool']] },
    departments: { name: 'departments', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['parent_id', 'bigint', FK], ['name', 'varchar']] },
    positions: { name: 'positions', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['title', 'varchar'], ['questions', 'json'], ['is_active', 'bool']] },
    questions: { name: 'questions', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['question_text', 'text'], ['type / category', 'varchar'], ['options', 'json']] },
    shifts: { name: 'shifts', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['name', 'varchar'], ['in_time / out_time', 'time'], ['grace_minutes', 'smallint'], ['is_active', 'bool']] },
    biometric_devices: { name: 'biometric_devices', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['name', 'varchar'], ['cloud_id', 'varchar'], ['serial_number', 'varchar'], ['is_online', 'bool'], ['last_seen_at', 'timestamp']] },
    kpi_templates: { name: 'kpi_templates', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['key / name', 'varchar'], ['input_mode', 'varchar'], ['fields', 'json'], ['metrics', 'json']] },
    kpi_settings: { name: 'kpi_settings', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['rules', 'json']] },
    email_templates: { name: 'email_templates', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['key', 'varchar'], ['subject', 'varchar'], ['body', 'text']] },
    attendances: { name: 'attendances', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['user_id', 'bigint', FK], ['date', 'date'], ['check_in / check_out', 'time'], ['status', 'varchar'], ['working_minutes', 'int'], ['late_reason', 'text'], ['is_late_approved', 'bool'], ['device_identifier', 'varchar']] },
    leaves: { name: 'leaves', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['user_id', 'bigint', FK], ['leave_type', 'varchar'], ['start_date / end_date', 'date'], ['reason', 'text'], ['status', 'enum']] },
    payrolls: { name: 'payrolls', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['user_id', 'bigint', FK], ['month_year', 'varchar'], ['active / late / absent_days', 'int'], ['basic_salary', 'decimal'], ['attendance_bonus', 'decimal'], ['fines / advance', 'decimal'], ['net_salary', 'decimal']] },
    biometric_logs: { name: 'biometric_logs', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['biometric_device_id', 'bigint', FK], ['user_id', 'bigint', FK], ['enroll_id', 'varchar'], ['punch_time', 'timestamp'], ['status', 'varchar'], ['raw_payload', 'json']] },
    tasks: { name: 'tasks', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['assigned_to', 'bigint', FK], ['created_by', 'bigint', FK], ['reviewed_by', 'bigint', FK], ['title', 'varchar'], ['priority / source', 'varchar'], ['due_date', 'date'], ['status / progress', 'varchar'], ['submitted_at', 'timestamp'], ['rating', 'tinyint']] },
    work_updates: { name: 'work_updates', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['user_id', 'bigint', FK], ['task_id', 'bigint', FK], ['date', 'date'], ['content', 'text'], ['progress', 'tinyint']] },
    kpi_daily_reports: { name: 'kpi_daily_reports', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['user_id', 'bigint', FK], ['kpi_template_id', 'bigint', FK], ['date', 'date'], ['data', 'json']] },
    kpi_monthly_reviews: { name: 'kpi_monthly_reviews', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['user_id', 'bigint', FK], ['reviewed_by', 'bigint', FK], ['month', 'char(7)'], ['ratings', 'json'], ['on_leave', 'bool']] },
    candidates: { name: 'candidates', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['referral_link_id', 'bigint', FK], ['name / email / phone', 'varchar'], ['position', 'varchar'], ['iq_score', 'int'], ['department_score', 'int'], ['resume / nid / certificate', 'path'], ['status', 'varchar']] },
    candidate_assessments: { name: 'candidate_assessments', cols: [['id', 'bigint', PK], ['candidate_id', 'bigint', FK], ['answers', 'json'], ['score', 'int']] },
    referral: { name: 'application_referral_links', cols: [['id', 'bigint', PK], ['company_id', 'bigint', FK], ['user_id', 'bigint', FK], ['person_name', 'varchar'], ['role_label', 'varchar'], ['slug', 'varchar'], ['is_active', 'bool']] },
    roles: { name: 'roles  (Spatie)', cols: [['id', 'bigint', PK], ['name', 'varchar'], ['guard_name', 'varchar']] },
  };
  {
    const r = starER(E.companies, [E.users, E.departments, E.positions, E.questions], [E.shifts, E.biometric_devices, E.kpi_templates, E.kpi_settings, E.email_templates], { W: 1500 });
    await save('er-tenant', r.W, r.H, r.s);
  }
  {
    const hubU = { name: 'users', cols: E.users.cols.slice(0, 8) };
    const r = starER(hubU, [E.attendances, E.leaves, E.payrolls, E.biometric_logs], [E.tasks, E.work_updates, E.kpi_daily_reports, E.kpi_monthly_reviews], { W: 1500 });
    await save('er-operations', r.W, r.H, r.s);
  }
  {
    const W = 1500; let s = '';
    const crowV = (a, b) => {
      let o = line([a, b], { color: C.b700, sw: 1.5 });
      o += line([[a[0] - 8, a[1] + 10], [a[0] + 8, a[1] + 10]], { color: C.b700 }) + line([[a[0] - 8, a[1] + 16], [a[0] + 8, a[1] + 16]], { color: C.b700 });
      o += line([[b[0], b[1] - 16], [b[0] - 9, b[1]]], { color: C.b700 }) + line([[b[0], b[1] - 16], [b[0] + 9, b[1]]], { color: C.b700 }) + line([[b[0] - 8, b[1] - 22], [b[0] + 8, b[1] - 22]], { color: C.b700 });
      return o;
    };
    s += entity(585, 300, 330, E.candidates).svg;
    s += entity(60, 40, 300, E.companies).svg;
    s += entity(60, 330, 330, E.referral).svg;
    s += entity(1110, 40, 330, E.positions).svg;
    s += entity(1110, 330, 330, E.candidate_assessments).svg;
    s += entity(585, 40, 330, { name: 'users', cols: E.users.cols.slice(0, 2).concat([['emp_id', 'varchar'], ['email', 'varchar'], ['employment_status', 'varchar']]) }).svg;
    s += crowV([210, 230], [210, 330]);
    s += crowLink([360, 120], [585, 340], { midx: 480 });
    s += crowLink([390, 450], [585, 450], { midx: 490 });
    s += crowLink([915, 360], [1110, 360], { midx: 1010 });
    s += arrow([[1275, 206], [1275, 262], [880, 262], [880, 300]], { dash: true, label: 'position (matched by title)', at: [1090, 262] });
    s += arrow([[750, 300], [750, 208]], { dash: true, brand: true, label: 'approve → creates account', at: [750, 252] });
    s += text(1110, 520, ['Every candidate belongs to exactly one company;', 'referral_link_id is optional (direct applicants).', 'application_referral_links.user_id → users.id', 'identifies the recruiter who owns the link.'], { size: 13, fill: C.muted, anchor: 'start' });
    await save('er-recruitment', W, 620, s);
  }

  // =============== 4. Use-case diagram ===============
  {
    const W = 1600, H = 1090; let s = '';
    const actor = (x, y, name) => `<circle cx="${x}" cy="${y - 38}" r="14" fill="none" stroke="${C.ink}" stroke-width="2"/>` + line([[x, y - 24], [x, y + 12]], { color: C.ink, sw: 2 }) + line([[x - 20, y - 10], [x + 20, y - 10]], { color: C.ink, sw: 2 }) + line([[x, y + 12], [x - 16, y + 40]], { color: C.ink, sw: 2 }) + line([[x, y + 12], [x + 16, y + 40]], { color: C.ink, sw: 2 }) + text(x, y + 62, name, { size: 15, weight: 700 });
    const uc = (cx, cy, t) => `<ellipse cx="${cx}" cy="${cy}" rx="165" ry="24" fill="${C.b50}" stroke="${C.b600}" stroke-width="1.4"/>` + text(cx, cy, t, { size: 13.5 });
    s += `<rect x="330" y="20" width="940" height="1050" rx="14" fill="#fff" stroke="${C.gray200}" stroke-width="2"/>` + text(800, 46, 'BluHRM — multi-tenant HRM (system boundary)', { size: 16, weight: 700, fill: C.b800 });
    const L = 580, R = 1030, st = 56;
    const sa = ['Create / edit / suspend companies', 'Enter a company workspace', 'Branding & system settings', 'Review unassigned biometric logs'];
    const ca = ['Manage employees & documents', 'Departments, positions, shifts', 'Monitor daily attendance', 'Approve leave & late reasons', 'Assign and review tasks', 'KPI targets & monthly review', 'Generate payslips', 'Screen & approve candidates', 'Register biometric devices'];
    const em = ['Check in / check out', 'View attendance history', 'Apply for leave', 'Update tasks & daily work', 'Submit KPI daily report', 'View performance score', 'Edit profile & password'];
    const cd = ['Register via company link', 'Take IQ & department test', 'Upload CV / NID / certificate', 'Accept office rules & NDA'];
    const ys = (n, y0) => Array.from({ length: n }, (_, i) => y0 + i * st);
    const saY = ys(4, 95), caY = ys(9, 355), cdY = ys(4, 870), emY = ys(7, 240);
    const grp = (y, t) => text(L - 165, y, t, { size: 12, weight: 700, anchor: 'start', fill: C.muted });
    s += grp(58, 'PLATFORM') + grp(318, 'COMPANY WORKSPACE') + grp(833, 'RECRUITMENT FUNNEL') + text(R - 165, 203, 'SELF-SERVICE', { size: 12, weight: 700, anchor: 'start', fill: C.muted });
    const ln = (p, q) => line([p, q], { color: '#9aa7a3', sw: 1.2 });
    sa.forEach((t, i) => s += ln([140, 220], [L - 165, saY[i]]) + uc(L, saY[i], t));
    ca.forEach((t, i) => s += ln([140, 580], [L - 165, caY[i]]) + uc(L, caY[i], t));
    cd.forEach((t, i) => s += ln([140, 955], [L - 165, cdY[i]]) + uc(L, cdY[i], t));
    em.forEach((t, i) => s += ln([1460, 400], [R + 165, emY[i]]) + uc(R, emY[i], t));
    s += ln([1460, 820], [R + 165, 820]) + uc(R, 820, 'Push punch records (API)');
    s += actor(110, 220, 'Super Admin') + actor(110, 580, 'Company Admin') + actor(110, 955, 'Candidate') + actor(1490, 400, 'Employee') + actor(1490, 820, 'Biometric device');
    s += arrow([[110, 300], [110, 515]], { dash: true, label: 'inherits all (in workspace)', at: [110, 410] });
    await save('usecase', W, H, s);
  }

  // =============== 5. Request pipeline ===============
  {
    const W = 1600, H = 330; let s = '';
    const steps = [['Browser', 'Inertia visit'], ['SecurityHeaders', 'nosniff · SAMEORIGIN'], ['Session + CSRF', 'token check'], ['auth · verified', 'logged in'], ['EnsureAccount', 'IsActive'], ['role:…', 'Spatie gate'], ['Controller', 'validate + scope'], ['Inertia::render', 'props → Vue page']];
    const w = 170, gap = 23;
    steps.forEach(([a, b], i) => {
      const x = 30 + i * (w + gap);
      s += box(x, 80, w, 80, null, { fill: i === 0 || i === 7 ? C.b700 : (i === 6 ? C.b50 : '#fff'), stroke: C.b600 });
      s += text(x + w / 2, 108, a, { size: 14.5, weight: 700, fill: i === 0 || i === 7 ? '#fff' : C.ink });
      s += text(x + w / 2, 134, b, { size: 12.5, fill: i === 0 || i === 7 ? C.b100 : C.muted });
      if (i) s += arrow([[x - gap, 120], [x, 120]]);
    });
    const rej = [[2, '419 Page expired'], [3, 'redirect /login'], [4, 'logout (frozen)'], [5, '403 Forbidden'], [6, '422 / 404']];
    rej.forEach(([i, t]) => { const x = 30 + i * (w + gap) + w / 2; s += arrow([[x, 160], [x, 215]], { color: C.red }); s += box(x - 78, 215, 156, 36, t, { fill: C.red50, stroke: C.red, size: 12.5, color: C.red }); });
    s += text(W / 2, 40, 'Every authenticated page request passes the same ordered guards before any data is read', { size: 15, weight: 600, fill: C.b800 });
    s += text(W / 2, 295, 'Public funnel POSTs add throttle:funnel (30/min/IP) and throttle:funnel-register (5/min, 50/day per IP).', { size: 13, fill: C.muted, italic: true });
    await save('pipeline', W, H, s);
  }

  // =============== 6. Biometric flowchart ===============
  {
    const W = 1400, H = 1640; let s = '';
    const X = 520, BW = 400;
    const nodes = [];
    s += pill(X, 50, 320, 52, 'Employee places finger / card');
    s += arrow([[X, 76], [X, 120]]);
    s += box(X - BW / 2, 120, BW, 60, ['Terminal sends “sendlog” frame', 'to WebSocket bridge'], { size: 14 });
    s += arrow([[X, 180], [X, 220]]);
    s += box(X - BW / 2, 220, BW, 60, ['Bridge POSTs records to', '/api/biometric/punch'], { size: 14 });
    s += arrow([[X, 280], [X, 320]]);
    s += diamond(X, 375, 300, 110, ['Shared secret', 'valid?']);
    s += arrow([[X + 150, 375], [1000, 375]], { label: 'No' }); s += box(1000, 345, 300, 60, '401 — request rejected', { fill: C.red50, stroke: C.red, color: C.red, size: 14 });
    s += arrow([[X, 430], [X, 470]], { label: 'Yes', at: [X + 28, 450] });
    s += box(X - BW / 2, 470, BW, 60, ['Find device by cloud_id / serial', 'mark online, update last_seen_at'], { size: 14 });
    s += arrow([[X, 530], [X, 570]]);
    s += diamond(X, 625, 300, 110, ['Device registered', 'to a company?']);
    s += arrow([[X + 150, 625], [1000, 625]], { label: 'No' }); s += box(1000, 595, 300, 60, ['Log: unregistered_device', '(Super Admin queue)'], { fill: C.amber50, stroke: C.amber, size: 13.5 });
    s += arrow([[X, 680], [X, 720]], { label: 'Yes', at: [X + 28, 700] });
    s += box(X - BW / 2, 720, BW, 60, ['Match enroll id → employee', '(tipsoi_identifier / emp_id, same company)'], { size: 13.5 });
    s += arrow([[X, 780], [X, 820]]);
    s += diamond(X, 875, 300, 110, ['Employee', 'found?']);
    s += arrow([[X + 150, 875], [1000, 875]], { label: 'No' }); s += box(1000, 845, 300, 60, ['Log: unmatched_user', '(can be re-processed later)'], { fill: C.amber50, stroke: C.amber, size: 13.5 });
    s += arrow([[X, 930], [X, 970]], { label: 'Yes', at: [X + 28, 950] });
    s += diamond(X, 1025, 320, 110, ['Attendance row for', 'this date exists?']);
    // No branch -> create check-in (left)
    s += arrow([[X - 160, 1025], [190, 1025], [190, 1110]], { label: 'No', at: [260, 1025] });
    s += box(40, 1110, 300, 110, ['Create check-in', 'status = punch > shift.in + grace', '? late : present'], { fill: C.b50, size: 13.5 });
    s += arrow([[X, 1080], [X, 1120]], { label: 'Yes', at: [X + 28, 1100] });
    s += diamond(X, 1175, 320, 110, ['Punch earlier than', 'existing check-in?']);
    s += arrow([[X + 160, 1175], [1000, 1175]], { label: 'Yes' }); s += box(1000, 1135, 300, 80, ['Move check-in earlier,', 're-evaluate late status'], { fill: C.b50, size: 13.5 });
    s += arrow([[X, 1230], [X, 1270]], { label: 'No', at: [X + 24, 1250] });
    s += diamond(X, 1325, 320, 110, ['Within 2 minutes', 'of check-in?']);
    s += arrow([[X + 160, 1325], [1000, 1325]], { label: 'Yes' }); s += box(1000, 1295, 300, 60, 'Ignore duplicate punch', { fill: C.gray50, stroke: C.line, size: 14 });
    s += arrow([[X, 1380], [X, 1420]], { label: 'No', at: [X + 24, 1400] });
    s += box(X - BW / 2, 1420, BW, 70, ['Set check-out = latest punch', 'working_minutes = out − in'], { fill: C.b50, size: 14 });
    s += arrow([[X, 1490], [X, 1540]]);
    s += pill(X, 1570, 380, 52, 'Write biometric_log (processed) · end');
    s += arrow([[190, 1220], [190, 1570], [X - 190, 1570]]);
    s += arrow([[1150, 1215], [1150, 1260], [1340, 1260], [1340, 1570], [X + 190, 1570]]);
    await save('flow-biometric', W, H, s);
  }

  // =============== 7. Recruitment funnel ===============
  {
    const W = 1600, H = 640; let s = '';
    const st = [['1', 'Company link', '/apply/{company}/{ref?}'], ['2', 'Registration', 'name · email · phone · role'], ['3', 'IQ test', 'answers saved'], ['4', 'Department test', 'role-specific questions'], ['5', 'Documents', 'CV · NID · certificate'], ['6', 'Rules & NDA', 'accept code of conduct'], ['7', 'Submitted', 'status = Pending']];
    const w = 205, gap = 12;
    st.forEach(([n, a, b], i) => {
      const x = 30 + i * (w + gap), y = 60;
      const pts = i === 0 ? `${x},${y} ${x + w - 22},${y} ${x + w},${y + 50} ${x + w - 22},${y + 100} ${x},${y + 100}` : `${x},${y} ${x + w - 22},${y} ${x + w},${y + 50} ${x + w - 22},${y + 100} ${x},${y + 100} ${x + 22},${y + 50}`;
      const f = i === 6 ? C.b700 : (i % 2 ? C.b100 : C.b50);
      s += `<polygon points="${pts}" fill="${f}" stroke="${C.b600}" stroke-width="1.4"/>`;
      s += text(x + w / 2 + 4, y + 28, `${n}. ${a}`, { size: 15, weight: 700, fill: i === 6 ? '#fff' : C.ink });
      s += text(x + w / 2 + 4, y + 58, b, { size: 12, fill: i === 6 ? C.b100 : C.muted });
    });
    s += text(W / 2, 30, 'Public candidate funnel — each step requires the session created at step 2; POSTs are rate-limited per IP', { size: 14.5, weight: 600, fill: C.b800 });
    s += box(1250, 230, 300, 70, ['Company Admin opens', 'Job applications'], { fill: '#fff' });
    s += arrow([[1400, 160], [1400, 230]]);
    s += diamond(1400, 380, 280, 110, ['Review answers', '& documents']);
    s += arrow([[1400, 300], [1400, 325]]);
    s += arrow([[1260, 380], [1000, 380]], { label: 'Approve' });
    s += box(560, 330, 440, 100, null, { fill: C.b50 });
    s += text(780, 352, 'CandidateApprovalService (DB transaction)', { size: 14, weight: 700 });
    s += text(780, 380, 'refuse if email already has an account', { size: 12.5, fill: C.red });
    s += text(780, 404, 'create User · emp_id · temp password · role Employee', { size: 12.5 });
    s += arrow([[560, 380], [380, 380]]);
    s += box(60, 340, 320, 80, ['Employee account active', 'candidate.status = Approved'], { fill: C.b700, stroke: C.b700, color: '#fff', size: 14 });
    s += arrow([[1400, 435], [1400, 500]], { label: 'Reject', at: [1440, 468] });
    s += box(1250, 500, 300, 60, 'candidate.status = Rejected', { fill: C.red50, stroke: C.red, color: C.red, size: 14 });
    s += box(60, 470, 900, 130, null, { fill: '#fff', stroke: C.gray200 });
    s += text(80, 494, 'Data captured', { size: 14, weight: 700, anchor: 'start' });
    ['candidates: identity, position, referral link, status and document paths (private disk)', 'candidate_assessments: JSON answer sheet for every step, including the signed rules / NDA', 'application_referral_links: per-person slug so HR can track which recruiter brought each lead'].forEach((t, i) => { s += `<circle cx="92" cy="${524 + i * 26}" r="4" fill="${C.b600}"/>` + text(106, 524 + i * 26, t, { size: 13, anchor: 'start' }); });
    await save('flow-recruitment', W, H, s);
  }

  // =============== 8. Task & leave state machines ===============
  {
    const W = 1600, H = 560; let s = '';
    const node = (cx, cy, t, sub, f) => box(cx - 110, cy - 38, 220, 76, null, { fill: f || '#fff', r: 38 }) + text(cx, cy - 10, t, { size: 15, weight: 700 }) + text(cx, cy + 14, sub, { size: 12, fill: C.muted });
    s += text(40, 34, 'a) Task lifecycle', { size: 16, weight: 700, anchor: 'start', fill: C.b800 });
    s += `<circle cx="70" cy="140" r="12" fill="${C.ink}"/>`;
    s += node(300, 140, 'pending', 'assigned or self-added');
    s += node(640, 140, 'in_progress', 'progress 1–99 %');
    s += node(980, 140, 'submitted', 'note · link · submitted_at', C.amber50);
    s += node(1320, 140, 'reviewed', 'rating 1–5 · review note', C.b50);
    s += arrow([[82, 140], [190, 140]], { label: 'create' , at: [136, 118]});
    s += arrow([[410, 140], [530, 140]], { label: 'update %' , at: [470,118]});
    s += arrow([[750, 140], [870, 140]], { label: 'submit', at: [810, 118] });
    s += arrow([[1090, 140], [1210, 140]], { label: 'admin review', at: [1150, 118] });
    s += arrow([[300, 178], [300, 230], [980, 230], [980, 178]], { label: 'submit directly', at: [640, 230] });
    s += `<circle cx="1500" cy="140" r="12" fill="${C.ink}"/><circle cx="1500" cy="140" r="17" fill="none" stroke="${C.ink}" stroke-width="2"/>`;
    s += arrow([[1430, 140], [1483, 140]]);
    s += text(800, 272, 'Only source = assigned tasks feed the performance score; self-added to-dos never change it.', { size: 13, fill: C.muted, italic: true });
    s += line([[40, 305], [W - 40, 305]], { color: C.gray200 });
    s += text(40, 336, 'b) Leave request lifecycle', { size: 16, weight: 700, anchor: 'start', fill: C.b800 });
    s += `<circle cx="70" cy="450" r="12" fill="${C.ink}"/>`;
    s += node(330, 450, 'pending', 'type · dates · reason', C.amber50);
    s += node(780, 390, 'approved', 'excluded from absence', C.b50);
    s += node(780, 510, 'rejected', 'counts as normal day', C.red50);
    s += arrow([[82, 450], [220, 450]], { label: 'employee applies', at: [150, 428] });
    s += arrow([[440, 440], [670, 395]], { label: 'admin approves', at: [555, 400] });
    s += arrow([[440, 462], [670, 505]], { label: 'admin rejects', at: [555, 505] });
    s += box(1000, 360, 560, 170, null, { fill: '#fff', stroke: C.gray200 });
    s += text(1020, 384, 'Effects of an approved leave', { size: 14, weight: 700, anchor: 'start' });
    ['Not counted as “Absent” on the daily dashboard', 'Removed from working days in the performance score', 'Shown as “On leave” in KPI ranking (placed last)', 'Visible in the employee’s leave history'].forEach((t, i) => { s += `<circle cx="1030" cy="${416 + i * 28}" r="4" fill="${C.b600}"/>` + text(1044, 416 + i * 28, t, { size: 13, anchor: 'start' }); });
    await save('states', W, H, s);
  }

  // =============== 9. Performance score model ===============
  {
    const W = 1600, H = 620; let s = '';
    const f = [['Tasks', '40', 'T = 0.6·(done / due) + 0.4·(on-time / done)'], ['Attendance', '25', 'A = (present + 0.5·half_day − 0.5·late) / working_days'], ['Daily updates', '15', 'U = days_with_update / working_days'], ['Review rating', '20', 'R = average task rating / 5']];
    f.forEach(([a, w, form], i) => {
      const y = 40 + i * 120;
      s += box(40, y, 620, 96, null, { fill: '#fff' });
      s += `<rect x="40" y="${y}" width="96" height="96" rx="8" fill="${C.b700}"/>` + text(88, y + 38, w, { size: 30, weight: 700, fill: '#fff' }) + text(88, y + 70, 'weight', { size: 12, fill: C.b100 });
      s += text(156, y + 30, a, { size: 17, weight: 700, anchor: 'start' });
      s += text(156, y + 64, form, { size: 13.5, anchor: 'start', mono: true, fill: C.b800 });
      s += arrow([[660, y + 48], [760, 280]], { color: '#9aa7a3' });
    });
    s += box(760, 190, 420, 180, null, { fill: C.b50 });
    s += text(970, 220, 'Monthly score (0–100)', { size: 17, weight: 700 });
    s += text(970, 270, 'S = 100 · Σ(w·f) / Σ w', { size: 20, mono: true, fill: C.b800, weight: 700 });
    s += text(970, 314, ['sum only over factors that have data,', 'so missing inputs are re-normalised'], { size: 13, fill: C.muted });
    s += arrow([[1180, 280], [1240, 280]], { brand: true });
    const g = [['≥ 90', 'Excellent', C.b700, '#fff'], ['75 – 89', 'Good', C.b200, C.ink], ['60 – 74', 'Average', C.amber50, C.ink], ['< 60', 'Needs improvement', C.red50, C.red]];
    g.forEach(([r, l, bg, fg], i) => { const y = 160 + i * 64; s += `<rect x="1240" y="${y}" width="320" height="54" rx="8" fill="${bg}" stroke="${C.gray200}"/>` + text(1300, y + 27, r, { size: 15, weight: 700, fill: fg }) + text(1440, y + 27, l, { size: 15, weight: 600, fill: fg }); });
    s += text(W / 2 + 200, 560, 'Working days exclude the weekly off-day (Friday) and approved leave. Example (Farhana Islam, Nov 2026): T=1.00, A=0.87, U=0.08, R=1.00 → S ≈ 82.8 (Good).', { size: 13.5, fill: C.muted, italic: true });
    await save('score-model', W, H, s);
  }

  // =============== 10. Development methodology ===============
  {
    const W = 1600, H = 360; let s = '';
    const ph = [['Requirement analysis', 'stakeholder needs, role matrix'], ['Design', 'ERD, wireframes, design system'], ['Implementation', 'Laravel + Vue, module by module'], ['Testing', 'PHPUnit feature tests, manual QA'], ['Hardening', 'tenant scoping, headers, limits'], ['Deployment', 'build, migrate, seed']];
    const w = 230, gap = 28;
    ph.forEach(([a, b], i) => {
      const x = 40 + i * (w + gap);
      s += box(x, 110, w, 110, null, { fill: i % 2 ? C.b50 : '#fff' });
      s += `<circle cx="${x + w / 2}" cy="110" r="20" fill="${C.b700}"/>` + text(x + w / 2, 110, String(i + 1), { size: 16, weight: 700, fill: '#fff' });
      s += text(x + w / 2, 160, a, { size: 16, weight: 700 });
      s += text(x + w / 2, 190, b, { size: 12.5, fill: C.muted });
      if (i) s += arrow([[x - gap, 165], [x, 165]]);
    });
    s += arrow([[40 + 5 * (w + gap) + w / 2, 220], [40 + 5 * (w + gap) + w / 2, 290], [40 + 2 * (w + gap) + w / 2, 290], [40 + 2 * (w + gap) + w / 2, 220]], { dash: true, label: 'iterate per module (attendance → leave → tasks → KPI → recruitment)', at: [40 + 3.5 * (w + gap) + w / 2 - 128, 290] });
    s += text(W / 2, 40, 'Iterative-incremental development process followed for BluHRM', { size: 16, weight: 700, fill: C.b800 });
    await save('methodology', W, H, s);
  }
})().catch(e => { console.error(e); process.exit(1); });
