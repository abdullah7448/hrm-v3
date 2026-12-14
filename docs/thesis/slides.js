// Builds the defence presentation BluHRM_Presentation.pptx from the thesis content.
// One slide spec feeds two back ends: pptxgenjs (the deck) and an HTML preview
// (build/slides/preview.html, screenshotted with --preview) used to check the layout.
//
//   node slides.js            -> BluHRM_Presentation.pptx
//   node slides.js --preview  -> also build/slides/sNN.png for every slide
//
// Everything is drawn as native shapes and text (sharp on any projector); the only
// pictures are the application screenshots and the line icons (rendered at 512 px).
const fs = require('fs');
const path = require('path');
const sharp = require('sharp');
const pptxgen = require('pptxgenjs');
const React = require('react');
const { renderToStaticMarkup } = require('react-dom/server');
const TB = require('react-icons/tb');

const ROOT = __dirname;
const OUT = path.join(ROOT, 'BluHRM_Presentation.pptx');
const BUILD = path.join(ROOT, 'build', 'slides');

// Black-and-white palette. Every colour used below comes from here.
const K = '000000', D1 = '262626', D2 = '404040', G1 = '595959', G2 = '7F7F7F', G3 = 'A6A6A6',
  G4 = 'BFBFBF', G5 = 'D9D9D9', L = 'F2F2F2', WH = 'FFFFFF';
const THEME = {
  name: 'BluHRM Mono', headFontFace: 'Cambria', bodyFontFace: 'Calibri',
  colors: { dk1: K, lt1: WH, dk2: D2, lt2: L, accent1: D1, accent2: G1, accent3: G2, accent4: G3,
    accent5: G4, accent6: G5, hlink: K, folHlink: G1 },
};
const FONT = { head: 'Cambria', body: 'Calibri' };
const FOOTER = 'BluHRM  |  Final Year Project  |  Dhaka City College';
// Header geometry shared by the slide layout and the preview.
const HDR = { label: [0.5, 0.3, 9, 0.24], title: [0.5, 0.5, 9, 0.56], sub: [0.5, 1.05, 9, 0.32] };
const CT = 1.5; // top of the content area

// ---------------------------------------------------------------- slide spec
const S = [];
let section = '';
function slide(o) { const s = { els: [], section, ...o }; S.push(s); return s; }
const add = (s, e) => { s.els.push(e); return e; };
const T = (s, x, y, w, h, text, o = {}) => add(s, { t: 'text', x, y, w, h, text, ...o });
const R = (s, x, y, w, h, o = {}) => add(s, { t: 'shape', shape: 'rect', x, y, w, h, ...o });
const O = (s, x, y, w, h, o = {}) => add(s, { t: 'shape', shape: 'ellipse', x, y, w, h, ...o });
const LN = (s, x1, y1, x2, y2, o = {}) => add(s, { t: 'line', x1, y1, x2, y2, color: K, width: 1.25, ...o });
const ARR = (s, x1, y1, x2, y2, o = {}) => LN(s, x1, y1, x2, y2, { arrow: true, ...o });
const IMG = (s, file, x, y, w, h, o = {}) => add(s, { t: 'img', file, x, y, w, h, ...o });
const TAB = (s, x, y, w, colW, rows, o = {}) => add(s, { t: 'table', x, y, w, colW, rows, ...o });
const ICON = (s, name, x, y, d, color = K) => {
  if (!TB[name]) throw new Error('unknown icon ' + name);
  add(s, { t: 'img', icon: name, color, x, y, w: d, h: d });
};

// Building blocks.
function num(s, x, y, d, n, o = {}) {
  O(s, x, y, d, d, { fill: o.fill || K });
  T(s, x, y, d, d, String(n), { size: o.size || 14, bold: true, color: o.color || WH, align: 'center', valign: 'middle', margin: 0 });
}
// Black square with a white line icon.
function tile(s, name, x, y, d = 0.5, o = {}) {
  R(s, x, y, d, d, { fill: o.fill || K, line: o.line });
  ICON(s, name, x + d * 0.18, y + d * 0.18, d * 0.64, o.color || WH);
}
// Grey card: icon tile, bold title, short body.
function card(s, x, y, w, h, ic, title, body, o = {}) {
  R(s, x, y, w, h, { fill: L, line: G5, lineW: 0.75 });
  tile(s, ic, x + 0.2, y + 0.2, 0.5);
  T(s, x + 0.2, y + 0.77, w - 0.4, 0.34, title, { size: o.titleSize || 15, bold: true, valign: 'middle', margin: 0 });
  T(s, x + 0.2, y + 1.11, w - 0.35, h - 1.14, body, { size: o.bodySize || 13, color: D2, margin: 0 });
}
function box(s, x, y, w, h, text, o = {}) {
  const shape = o.shape || 'rect';
  add(s, { t: 'shape', shape, x, y, w, h, fill: o.fill || WH, line: o.line === undefined ? K : o.line, lineW: o.lineW || 1 });
  const inset = shape === 'diamond' ? w * 0.17 : 0.08;
  T(s, x + inset, y, w - 2 * inset, h, text, { size: o.size || 13, align: 'center', valign: 'middle', margin: 0, color: o.color || K, bold: o.bold });
}
function shot(s, x, y, w, h, file, ic, title, desc) {
  IMG(s, file, x, y, w, h, { border: G3 });
  ICON(s, ic, x, y + h + 0.16, 0.3);
  T(s, x + 0.4, y + h + 0.12, w - 0.4, 0.38, title, { size: 15, bold: true, valign: 'middle', margin: 0 });
  T(s, x, y + h + 0.5, w, 0.45, desc, { size: 13, color: D2, margin: 0 });
}
function frame(s) {
  R(s, 0.2, 0.2, 9.6, 5.225, { line: K, lineW: 2 });
  R(s, 0.27, 0.27, 9.46, 5.085, { line: K, lineW: 0.5 });
}

// ---------------------------------------------------------------- content
section = 'Opening';
{
  const s = slide({ kind: 'TITLE', notes: 'Introduce yourself and the supervisor. One sentence on what BluHRM is: an HR system that many companies share, each seeing only its own data.' });
  frame(s);
  T(s, 0.5, 0.5, 9, 0.28, 'NATIONAL UNIVERSITY, BANGLADESH', { size: 13, bold: true, align: 'center', color: D2, charSpacing: 2, margin: 0 });
  T(s, 0.5, 0.8, 9, 0.52, 'DHAKA CITY COLLEGE', { font: 'head', size: 28, bold: true, align: 'center', charSpacing: 1.5, margin: 0 });
  T(s, 0.5, 1.32, 9, 0.3, 'Department of Computer Science and Engineering', { size: 14, align: 'center', color: D2, margin: 0 });
  T(s, 0.5, 1.95, 9, 0.28, 'B.SC. (HONS.) IN CSE  ·  FINAL YEAR PROJECT PRESENTATION', { size: 11.5, bold: true, align: 'center', color: G1, charSpacing: 1.5, margin: 0 });
  T(s, 0.5, 2.25, 9, 0.6, 'SaaS-Based Human Resource Management System', { font: 'head', size: 28, bold: true, align: 'center', valign: 'middle', margin: 0 });
  T(s, 0.9, 2.86, 8.2, 0.5, 'BluHRM: A Multi-Tenant Platform for Attendance, Performance Management and Online Recruitment', { size: 14, italic: true, align: 'center', color: D2, margin: 0 });
  for (const [x, label, name, info] of [
    [1.1, 'PRESENTED BY', 'Md Abdullah', 'Registration No.: 20502002717\nSession: 2021–2022'],
    [5.1, 'SUPERVISED BY', 'Md Shahiduzzaman', 'Assistant Professor, Dept. of CSE\nDhaka City College'],
  ]) {
    R(s, x, 3.55, 3.8, 1.3, { fill: L, line: G4, lineW: 0.75 });
    T(s, x + 0.25, 3.66, 3.3, 0.25, label, { size: 10.5, bold: true, color: G1, charSpacing: 1.5, margin: 0 });
    T(s, x + 0.25, 3.92, 3.3, 0.36, name, { font: 'head', size: 18, bold: true, margin: 0 });
    T(s, x + 0.25, 4.3, 3.3, 0.5, info, { size: 13, color: D2, margin: 0 });
  }
  T(s, 0.5, 4.98, 9, 0.26, 'December 2026', { size: 12, align: 'center', color: D2, margin: 0 });
}
{
  const s = slide({ title: 'Outline', notes: 'The talk follows the thesis: problem, proposed system, design, implementation, testing and conclusion.' });
  const items = ['Introduction', 'Existing System', 'Drawbacks', 'Objectives', 'Proposed System', 'Why Preferable', 'Key Features', 'Requirements',
    'Methodology', 'System Architecture', 'Multi-Tenancy and Database', 'Attendance and Performance Logic', 'Implementation', 'Security and Testing', 'Limitations and Conclusion'];
  R(s, 4.95, CT - 0.05, 0.012, 3.45, { fill: G4 });
  items.forEach((it, i) => {
    const col = i < 8 ? 0 : 1, row = i < 8 ? i : i - 8;
    const x = col ? 5.4 : 0.7, y = CT - 0.05 + row * 0.44;
    T(s, x, y, 0.5, 0.36, String(i + 1).padStart(2, '0'), { font: 'head', size: 15, bold: true, color: G1, valign: 'middle', margin: 0 });
    T(s, x + 0.55, y, 3.6, 0.36, it, { size: 16, valign: 'middle', margin: 0 });
  });
}

section = 'Problem';
{
  const s = slide({ title: 'Introduction', notes: 'Small companies in Bangladesh still run HR on paper, spreadsheets and chat. BluHRM puts it in one system that many companies can share at low cost.' });
  [['TbFiles', 'HR work is scattered', 'Attendance, leave, tasks and salary live in registers, spreadsheets and chat groups.'],
   ['TbBuildingStore', 'SMEs need affordable software', 'Foreign platforms charge per employee and ignore local practice such as the Friday holiday.'],
   ['TbCloud', 'One platform, many companies', 'BluHRM is a multi-tenant SaaS HRM built with Laravel 12, Vue 3 and MySQL.']].forEach(([ic, t, b], i) => {
    const y = CT + i * 1.17;
    tile(s, ic, 0.5, y, 0.55);
    T(s, 1.25, y - 0.03, 4.75, 0.38, t, { size: 17, bold: true, valign: 'middle', margin: 0 });
    T(s, 1.25, y + 0.36, 4.75, 0.66, b, { size: 14, color: D2, margin: 0 });
  });
  [['4', 'user roles, each with its own workspace'], ['35', 'database tables, 22 of them for HR data'], ['58', 'automated tests, all passing']].forEach(([n, l], i) => {
    const y = CT + i * 1.17;
    R(s, 6.35, y, 3.15, 1.0, { fill: i === 0 ? K : L, line: i === 0 ? K : G5, lineW: 0.75 });
    T(s, 6.45, y, 1.15, 1.0, n, { font: 'head', size: 36, bold: true, color: i === 0 ? WH : K, valign: 'middle', align: 'center', margin: 0 });
    T(s, 7.65, y, 1.75, 1.0, l, { size: 14, color: i === 0 ? WH : D2, valign: 'middle', margin: 0 });
  });
}
{
  const s = slide({ title: 'Existing System', sub: 'HR data is spread over devices, files and chat groups', notes: 'Describe how a typical small company works today. Each step is manual, so errors and delays add up.' });
  [['TbFingerprint', 'Fingerprint terminal', 'Punches stay inside the device'], ['TbFileSpreadsheet', 'Excel register', 'HR copies attendance by hand'],
   ['TbMessages', 'Chat and e-mail', 'Leave, tasks and CVs arrive as messages'], ['TbCash', 'Manual salary', 'Calculated at month end in a sheet']].forEach(([ic, t, b], i) => {
    const x = 0.5 + i * 2.35;
    R(s, x, CT + 0.05, 1.9, 1.6, { fill: WH, line: K, lineW: 1 });
    ICON(s, ic, x + 0.65, CT + 0.2, 0.6);
    T(s, x + 0.08, CT + 0.88, 1.74, 0.32, t, { size: 14.5, bold: true, align: 'center', margin: 0 });
    T(s, x + 0.1, CT + 1.19, 1.7, 0.44, b, { size: 12.5, color: D2, align: 'center', margin: 0 });
    if (i < 3) ARR(s, x + 1.92, CT + 0.85, x + 2.33, CT + 0.85);
  });
  R(s, 0.5, 3.5, 9, 0.8, { fill: K });
  ICON(s, 'TbAlertTriangle', 0.8, 3.68, 0.44, WH);
  T(s, 1.45, 3.5, 7.8, 0.8, 'Result: data arrives late, disputes are common and no one has a complete record of an employee.', { size: 16, color: WH, valign: 'middle', margin: 0 });
  T(s, 0.5, 4.5, 9, 0.45, 'Based on discussions with the operations staff of small companies and a review of their spreadsheets (Thesis, Section 1.2).', { size: 12.5, italic: true, color: D2, align: 'center', margin: 0 });
}
{
  const s = slide({ title: 'Drawbacks', sub: 'Six problems found in the existing practice', notes: 'Six problems found in the existing practice. Each one maps to a module of BluHRM.' });
  [['TbFingerprint', 'Fragmented attendance', 'Punches stay on the terminal; lates are found days later.'],
   ['TbFolders', 'No single employee record', 'Documents, salary and shift are spread over many files.'],
   ['TbChartLine', 'Unmeasured performance', 'Work is assigned in chat and rated from memory.'],
   ['TbFileCv', 'Manual recruitment', 'CVs by e-mail, tests on paper, no record of the source.'],
   ['TbCurrencyDollar', 'Unsuitable foreign tools', 'Priced per employee; not linked to local devices.'],
   ['TbLockOpen', 'Weak data protection', 'Salary sheets and ID documents shared in chat apps.']].forEach(([ic, t, b], i) => {
    const x = 0.5 + (i % 3) * 3.067, y = CT + Math.floor(i / 3) * 1.8;
    card(s, x, y, 2.867, 1.6, ic, t, b);
  });
}
{
  const s = slide({ title: 'Objectives', notes: 'These objectives are taken from Section 1.4 of the thesis. Each is checked again in the results.' });
  ['Design a relational database in which every company’s data is isolated by a tenant key.',
   'Provide role-based workspaces for the Super Admin, Company Admin, Employee and Candidate.',
   'Integrate biometric terminals so that punches become attendance records automatically.',
   'Automate leave, task assignment, daily work updates and role-specific KPI reports.',
   'Define a transparent monthly performance score from tasks, attendance, updates and ratings.'].forEach((t, i) => {
    const y = CT - 0.05 + i * 0.7;
    R(s, 0.5, y, 9, 0.6, { fill: i % 2 ? WH : L, line: G5, lineW: 0.75 });
    num(s, 0.65, y + 0.1, 0.4, i + 1, { size: 13 });
    T(s, 1.25, y, 8.1, 0.6, t, { size: 15.5, valign: 'middle', margin: 0 });
  });
}

section = 'Proposed Solution';
{
  const s = slide({ title: 'Proposed System', sub: 'One deployment serves many companies, each isolated by company_id', notes: 'Data flows from terminals and forms into Laravel services, is stored once per company, and comes out as reports and payslips.' });
  [['TbFingerprint', 'INPUT', 'Punches, HR data', 'terminals, forms, applications'], ['TbCpu', 'PROCESS', 'Laravel services', 'attendance, scoring, payroll'],
   ['TbDatabase', 'DATA', 'MySQL database', 'company_id on every row'], ['TbReportAnalytics', 'OUTPUT', 'Reports, payslips', 'dashboards, KPI, ranking']].forEach(([ic, lab, t, b], i) => {
    const x = 0.5 + i * 2.35, dark = i === 3, c = dark ? WH : K;
    R(s, x, CT, 1.9, 1.25, { fill: dark ? K : L, line: dark ? K : G4, lineW: 0.75 });
    T(s, x + 0.14, CT + 0.1, 1.2, 0.26, lab, { size: 11, bold: true, charSpacing: 1.5, color: dark ? G5 : G1, margin: 0 });
    ICON(s, ic, x + 1.44, CT + 0.1, 0.32, c);
    T(s, x + 0.14, CT + 0.42, 1.66, 0.34, t, { size: 15, bold: true, color: c, margin: 0 });
    T(s, x + 0.14, CT + 0.78, 1.66, 0.42, b, { size: 12.5, color: dark ? G5 : D2, margin: 0 });
    if (i < 3) ARR(s, x + 1.92, CT + 0.62, x + 2.33, CT + 0.62);
  });
  T(s, 0.5, 2.95, 9, 0.32, 'Four role-based workspaces', { size: 15, bold: true, margin: 0 });
  [['TbUserShield', 'Super Admin', 'Creates and manages client companies.'], ['TbBriefcase', 'Company Admin', 'Runs HR for one company.'],
   ['TbUser', 'Employee', 'Attendance, leave, tasks and KPI.'], ['TbUserPlus', 'Candidate', 'Applies through a public link.']].forEach(([ic, t, b], i) => {
    const x = 0.5 + i * 2.3;
    R(s, x, 3.35, 2.1, 1.6, { fill: WH, line: G4, lineW: 0.75 });
    tile(s, ic, x + 0.18, 3.52, 0.46);
    T(s, x + 0.18, 4.05, 1.8, 0.32, t, { size: 14.5, bold: true, margin: 0 });
    T(s, x + 0.18, 4.38, 1.8, 0.55, b, { size: 13, color: D2, margin: 0 });
  });
}
{
  const s = slide({ title: 'Why Preferable', sub: 'Existing practice compared with BluHRM', notes: 'The main gain is that everything is connected: attendance feeds the score and the payslip automatically.' });
  TAB(s, 0.5, CT, 9, [1.8, 3.3, 3.9], [
    ['Aspect', 'Existing practice', 'BluHRM'],
    ['Attendance', 'Copied from the terminal by hand', 'Live punches from biometric terminals'],
    ['Companies', 'One installation per organisation', 'Many companies on one deployment'],
    ['Performance', 'Judged from memory', 'Automatic monthly score from 0 to 100'],
    ['Recruitment', 'CVs by e-mail, tests on paper', 'Public funnel with tests and documents'],
    ['Payroll', 'Spreadsheet formulas', 'Payslip from attendance and leave'],
    ['Cost', 'Per-employee fee in foreign currency', 'Open-source stack, own hosting only'],
  ], { size: 14.5, rowH: 0.48, boldFirst: true, boldLast: true });
}
{
  const s = slide({ title: 'Key Features', notes: 'Eight modules. All of them work inside the company the user belongs to.' });
  [['TbBuildings', 'Multi-tenancy', 'Each company sees only its own data.'], ['TbFingerprint', 'Attendance', 'Biometric punches, shift and grace rules.'],
   ['TbCalendarEvent', 'Leave management', 'Apply, approve and track requests.'], ['TbChecklist', 'Tasks and updates', 'Assign, submit, review and rate.'],
   ['TbChartBar', 'KPI and score', 'Role-based KPI, monthly score.'], ['TbReceipt2', 'Payroll', 'Payslip from the days worked.'],
   ['TbUserSearch', 'Recruitment', 'Online tests, documents, NDA.'], ['TbShieldLock', 'Security', 'Roles, private files, rate limits.']].forEach(([ic, t, b], i) => {
    const x = 0.5 + (i % 4) * 2.3, y = CT + Math.floor(i / 4) * 1.8;
    card(s, x, y, 2.1, 1.6, ic, t, b, { titleSize: 14.5 });
  });
}
{
  const s = slide({ title: 'Requirements', notes: 'The client needs only a browser. The server can be a small cloud machine.' });
  [[0.5, 'TbDeviceLaptop', 'User end', ['PC, laptop or smartphone', 'Chrome, Edge, Firefox or Safari', 'Internet (broadband or 4G)', 'Optional fingerprint terminal']],
   [5.1, 'TbServer', 'Server and developer end', ['2 vCPU, 2–4 GB RAM, 20 GB SSD', 'PHP 8.2+, Composer 2, Nginx/Apache', 'MySQL 8.0 or MariaDB 10.4+', 'Node.js 18+ (build, device bridge)']]].forEach(([x, ic, t, items]) => {
    R(s, x, CT, 4.4, 2.4, { fill: L, line: G5, lineW: 0.75 });
    tile(s, ic, x + 0.22, CT + 0.17, 0.46);
    T(s, x + 0.82, CT + 0.17, 3.4, 0.46, t, { font: 'head', size: 18, bold: true, valign: 'middle', margin: 0 });
    T(s, x + 0.25, CT + 0.8, 3.95, 1.55, items.join('\n'), { size: 15, bullets: true, paraAfter: 5, margin: 0 });
  });
  T(s, 0.5, 4.08, 9, 0.3, 'Technology stack', { size: 14, bold: true, margin: 0 });
  const chips = ['Laravel 12', 'Vue 3', 'Inertia.js', 'Tailwind CSS', 'MySQL', 'Spatie roles', 'PHPUnit'];
  const cw = (9 - 6 * 0.12) / chips.length;
  chips.forEach((c, i) => box(s, 0.5 + i * (cw + 0.12), 4.45, cw, 0.48, c, { size: 13, bold: true, fill: i === 0 ? K : WH, color: i === 0 ? WH : K, line: K, lineW: 0.75 }));
}

section = 'Design';
{
  const s = slide({ title: 'Methodology', sub: 'Iterative-incremental development, one module at a time', notes: 'Each module went through all six stages before the next one started.' });
  const st = [['Requirement analysis', 'needs, role matrix'], ['Design', 'ERD, wireframes'], ['Implementation', 'Laravel and Vue'],
    ['Testing', 'PHPUnit, manual QA'], ['Hardening', 'scoping, headers, limits'], ['Deployment', 'build, migrate, seed']];
  const cx = i => 1.2 + i * 1.52;
  LN(s, cx(0), CT + 0.4, cx(5), CT + 0.4, { color: G3, width: 2 });
  st.forEach(([t, b], i) => {
    num(s, cx(i) - 0.38, CT + 0.02, 0.76, i + 1, { size: 20 });
    T(s, cx(i) - 0.74, CT + 0.92, 1.48, 0.56, t, { size: 14.5, bold: true, align: 'center', margin: 0 });
    T(s, cx(i) - 0.74, CT + 1.48, 1.48, 0.55, b, { size: 13, color: D2, align: 'center', margin: 0 });
  });
  R(s, 0.5, 3.95, 9, 1.0, { fill: L, line: G5, lineW: 0.75 });
  ICON(s, 'TbRepeat', 0.75, 4.22, 0.46);
  T(s, 1.4, 3.95, 7.9, 1.0, '**Module order:** attendance → leave → tasks → KPI → payroll → recruitment. Each module repeated the cycle with design changes, new tests and a security review.', { size: 14.5, valign: 'middle', margin: 0 });
}
{
  const s = slide({ title: 'System Architecture', sub: 'Three tiers inside one Laravel application', notes: 'Explain the tiers from top to bottom: Vue pages talk to Laravel through Inertia; every request passes the middleware chain; data lives in MySQL; terminals reach the system through the WebSocket bridge or the Tipsoi cloud.' });
  const band = (y, h, ic, label) => {
    R(s, 0.5, y, 9, h, { fill: L, line: G4, lineW: 0.75 });
    ICON(s, ic, 0.62, y + 0.07, 0.24);
    T(s, 0.92, y + 0.05, 4, 0.28, label, { size: 11, bold: true, charSpacing: 1.5, color: D2, valign: 'middle', margin: 0 });
  };
  const row = (y, h, items, o = {}) => {
    const gap = o.gap || 0.12, w = (8.7 - gap * (items.length - 1)) / items.length;
    items.forEach((t, i) => {
      const dark = o.dark && o.dark.includes(i);
      box(s, 0.65 + i * (w + gap), y, w, h, t, { size: o.size || 12.5, fill: dark ? K : WH, color: dark ? WH : K, line: dark ? K : G1, lineW: 0.75 });
      if (o.arrows && i < items.length - 1) ARR(s, 0.65 + i * (w + gap) + w + 0.02, y + h / 2, 0.65 + (i + 1) * (w + gap) - 0.02, y + h / 2, { width: 1 });
    });
  };
  band(1.45, 0.93, 'TbDeviceLaptop', 'PRESENTATION TIER');
  row(1.8, 0.48, ['Super Admin console', 'Company Admin console', 'Employee self-service', 'Candidate funnel', 'Vue 3 · Inertia · Tailwind'], { dark: [4] });
  ARR(s, 5.0, 2.39, 5.0, 2.53, { width: 1.5 });
  T(s, 5.15, 2.37, 3, 0.18, 'HTTPS · CSRF token', { size: 10.5, color: D2, valign: 'middle', margin: 0 });
  band(2.55, 1.33, 'TbCpu', 'APPLICATION TIER  ·  LARAVEL 12');
  row(2.9, 0.42, ['Security headers', 'Session + CSRF', 'Authentication', 'Role check', 'Rate limit'], { gap: 0.26, arrows: true, size: 12 });
  row(3.4, 0.42, ['Controllers (20)', 'Domain services: attendance, score, KPI', 'Eloquent models (22)'], { dark: [1], size: 12 });
  ARR(s, 5.0, 3.89, 5.0, 4.03, { width: 1.5 });
  T(s, 5.15, 3.87, 3, 0.18, 'SQL with bound parameters', { size: 10.5, color: D2, valign: 'middle', margin: 0 });
  band(4.05, 0.92, 'TbDatabase', 'DATA AND DEVICE TIER');
  row(4.4, 0.46, ['MySQL / MariaDB (35 tables)', 'Private file disk', 'WebSocket bridge', 'Biometric terminals', 'Tipsoi cloud API'], { size: 12 });
}
{
  const s = slide({ title: 'Multi-Tenancy Design', sub: 'Shared database with row-level isolation by company_id', notes: 'The key idea: every query goes through one tenant-resolution rule, so a user can never reach another company’s rows.' });
  [['TbUserShield', 'Super Admin', 'picks a company'], ['TbBriefcase', 'Company Admin', 'company_id = 1'], ['TbUser', 'Employee', 'company_id = 1']].forEach(([ic, t, b], i) => {
    const y = CT + i * 0.8;
    R(s, 0.5, y, 2.15, 0.66, { fill: WH, line: K, lineW: 1 });
    ICON(s, ic, 0.62, y + 0.16, 0.34);
    T(s, 1.05, y + 0.05, 1.55, 0.3, t, { size: 14, bold: true, margin: 0 });
    T(s, 1.05, y + 0.34, 1.55, 0.28, b, { size: 12.5, color: D2, margin: 0 });
    ARR(s, 2.67, y + 0.33, 3.03, y + 0.33);
  });
  R(s, 3.05, CT, 2.3, 2.26, { fill: K });
  T(s, 3.15, CT + 0.12, 2.1, 0.35, 'Tenant resolution', { size: 16, bold: true, color: WH, align: 'center', margin: 0 });
  T(s, 3.15, CT + 0.55, 2.1, 1.6, 'One rule in every controller:\n\nSuper Admin → chosen company\nOthers → own company_id', { size: 13, color: G5, align: 'center', margin: 0 });
  ARR(s, 5.37, CT + 1.13, 5.73, CT + 1.13);
  R(s, 5.75, CT + 0.7, 1.65, 0.86, { fill: L, line: G1, lineW: 0.75 });
  T(s, 5.8, CT + 0.7, 1.55, 0.86, '**Scoped query**\ncompany_id = ?', { size: 12.5, align: 'center', valign: 'middle', margin: 0 });
  [['Company 1: Grow Wave', true], ['Company 2', false], ['Company 3', false]].forEach(([t, on], i) => {
    const y = CT + i * 0.8;
    R(s, 7.75, y, 1.75, 0.66, { fill: on ? WH : L, line: on ? K : G4, lineW: on ? 1.75 : 0.75 });
    ICON(s, on ? 'TbLockOpen' : 'TbLock', 7.85, y + 0.19, 0.28, on ? K : G2);
    T(s, 8.18, y, 1.28, 0.66, t, { size: 12.5, bold: on, color: on ? K : G1, valign: 'middle', margin: 0 });
  });
  ARR(s, 7.42, CT + 1.0, 7.73, CT + 0.4);
  R(s, 0.5, 4.0, 9, 0.95, { fill: L, line: G5, lineW: 0.75 });
  ICON(s, 'TbShieldLock', 0.75, 4.23, 0.48);
  T(s, 1.45, 4.0, 7.85, 0.95, '**Guarantees:** another company’s record returns 404; IDs in forms are checked against the same company; documents stream only after an ownership check.', { size: 14, valign: 'middle', margin: 0 });
}
{
  const s = slide({ title: 'Database Design (ER Diagram)', sub: 'Main entities around the tenant table', notes: 'companies is the tenant table. Every other table carries company_id, so deleting a company removes its data through cascading keys.' });
  const left = [['users', 'company_id, shift_id (FK)\nemp_id, name, email, salary'], ['departments', 'company_id (FK), parent_id\nname'],
    ['positions', 'company_id (FK)\ntitle, questions (JSON)'], ['shifts', 'company_id (FK)\nin_time, out_time, grace']];
  const right = [['attendances', 'company_id, user_id (FK)\ndate, check_in, check_out'], ['leaves', 'company_id, user_id (FK)\ntype, start_date, end_date'],
    ['tasks', 'company_id, assigned_to (FK)\ndue_date, status, rating'], ['candidates', 'company_id (FK)\nposition, status, documents']];
  const ent = (x, y, w, name, body, h = 0.8, dark = false) => {
    R(s, x, y, w, h, { fill: WH, line: K, lineW: 1 });
    R(s, x, y, w, 0.3, { fill: K });
    T(s, x + 0.08, y, w - 0.16, 0.3, name, { size: 12.5, bold: true, color: WH, valign: 'middle', margin: 0 });
    T(s, x + 0.08, y + 0.33, w - 0.16, h - 0.36, body, { size: 11.5, color: D1, margin: 0 });
  };
  const cX = 3.9, cW = 2.2, cY = 2.25, cH = 1.25;
  [left, right].forEach((col, side) => col.forEach(([n, b], i) => {
    const x = side ? 7.05 : 0.5, y = CT - 0.05 + i * 0.88;
    ent(x, y, 2.45, n, b);
    const ex = side ? x : x + 2.45, cx = side ? cX + cW : cX, cy = cY + 0.2 + i * 0.28;
    LN(s, ex, y + 0.4, cx, cy, { color: G1, width: 1 });
  }));
  ent(cX, cY, cW, 'companies', 'id (PK)\nname, email, phone\ndomain, status', cH);
  T(s, 3.5, 3.75, 3.0, 1.15, '35 tables, 22 for HR data\n39 foreign keys\nEvery line is N : 1 through company_id', { size: 12.5, color: D2, align: 'center', margin: 0 });
  T(s, 3.5, CT - 0.02, 3.0, 0.5, 'PK primary key  ·  FK foreign key', { size: 12, color: D2, align: 'center', margin: 0 });
}
{
  const s = slide({ title: 'Biometric Attendance Flow', sub: 'From a finger on the terminal to an attendance record', notes: 'Walk through the flowchart. The same rules apply whether the punch comes from the WebSocket bridge or the Tipsoi cloud.' });
  const y1 = 1.5, y2 = 2.75, y3 = 4.0;
  box(s, 0.5, y1 + 0.08, 1.75, 0.8, 'Finger or card on the terminal', { fill: K, color: WH, line: K, bold: true });
  box(s, 2.6, y1 + 0.08, 1.95, 0.8, 'Bridge sends the punch with a shared secret');
  box(s, 4.9, y1 - 0.02, 2.0, 1.0, 'Device and employee known?', { shape: 'diamond', fill: L, size: 12 });
  box(s, 7.3, y1 + 0.08, 2.2, 0.8, 'Store as unmatched for admin review', { fill: L, line: G1 });
  box(s, 4.9, y2 - 0.02, 2.0, 1.0, 'Check-in exists today?', { shape: 'diamond', fill: L, size: 12 });
  box(s, 2.6, y2 + 0.08, 1.95, 0.8, 'Create check-in; late if after shift + grace');
  box(s, 4.9, y3 - 0.02, 2.0, 1.0, 'Within 2 min of check-in?', { shape: 'diamond', fill: L, size: 12 });
  box(s, 7.3, y3 + 0.08, 2.2, 0.8, 'Ignore as duplicate', { fill: L, line: G1 });
  box(s, 2.6, y3 + 0.08, 1.95, 0.8, 'Set check-out and worked minutes');
  const lab = (x, y, t) => T(s, x, y, 0.42, 0.24, t, { size: 11.5, bold: true, color: K, margin: 0 });
  const m = 0.48;
  ARR(s, 2.25, y1 + m, 2.58, y1 + m); ARR(s, 4.55, y1 + m, 4.88, y1 + m);
  ARR(s, 6.9, y1 + m, 7.28, y1 + m); lab(6.98, y1 + 0.18, 'No');
  ARR(s, 5.9, y1 + 0.98, 5.9, y2 - 0.04); lab(5.98, y1 + 0.98, 'Yes');
  ARR(s, 4.9, y2 + m, 4.57, y2 + m); lab(4.6, y2 + 0.18, 'No');
  ARR(s, 5.9, y2 + 0.98, 5.9, y3 - 0.04); lab(5.98, y2 + 0.98, 'Yes');
  ARR(s, 6.9, y3 + m, 7.28, y3 + m); lab(6.98, y3 + 0.18, 'Yes');
  ARR(s, 4.9, y3 + m, 4.57, y3 + m); lab(4.6, y3 + 0.18, 'No');
  ICON(s, 'TbCloud', 0.5, y2 + 0.05, 0.34);
  T(s, 0.5, y2 + 0.45, 1.85, 1.0, 'Punches also arrive every minute from the Tipsoi cloud.', { size: 12.5, color: D2, margin: 0 });
  T(s, 0.5, y3 + 0.25, 1.85, 0.75, 'An earlier punch replaces the check-in.', { size: 12.5, color: D2, margin: 0 });
}
{
  const s = slide({ title: 'Monthly Performance Score', sub: 'Four weighted factors, re-normalised over the factors that have data', notes: 'Weights are 40, 25, 15 and 20. If an employee has no reviewed task this month, the task factor is skipped instead of counted as zero. Example: Farhana Islam, November 2026, T = 1.00, A = 0.87, U = 0.08, R = 1.00, S ≈ 82.8.' });
  [['40', 'Tasks', 'T = 0.6 · done/due + 0.4 · on-time/done'], ['25', 'Attendance', 'A = (P + L + 0.5H − 0.5L) / W'],
   ['15', 'Daily updates', 'U = min(1, update days / W)'], ['20', 'Review rating', 'R = average rating / 5']].forEach(([w, t, f], i) => {
    const y = CT + i * 0.83;
    R(s, 0.5, y, 0.75, 0.72, { fill: K });
    T(s, 0.5, y, 0.75, 0.72, w, { font: 'head', size: 22, bold: true, color: WH, align: 'center', valign: 'middle', margin: 0 });
    R(s, 1.25, y, 4.3, 0.72, { fill: L, line: G5, lineW: 0.75 });
    T(s, 1.42, y + 0.04, 4.0, 0.32, t, { size: 15, bold: true, margin: 0 });
    T(s, 1.42, y + 0.36, 4.0, 0.32, f, { font: 'head', size: 13, italic: true, color: D1, margin: 0 });
  });
  T(s, 0.5, 4.86, 5.05, 0.26, 'Weight (%) on the left; W = working days of the month.', { size: 11.5, color: D2, margin: 0 });
  R(s, 5.9, CT, 3.6, 1.25, { fill: K });
  T(s, 5.9, CT + 0.1, 3.6, 0.65, 'S = 100 · Σ wₖ·fₖ / Σ wₖ', { font: 'head', size: 21, color: WH, align: 'center', valign: 'middle', margin: 0 });
  T(s, 6.0, CT + 0.75, 3.4, 0.42, 'only over factors with data this month', { size: 12.5, color: G5, align: 'center', margin: 0 });
  [['≥ 90', 'Excellent', K, WH], ['75 – 89', 'Good', D2, WH], ['60 – 74', 'Average', G4, K], ['< 60', 'Needs improvement', L, K]].forEach(([r, g, f, c], i) => {
    const y = 2.92 + i * 0.52;
    R(s, 5.9, y, 3.6, 0.44, { fill: f, line: i === 3 ? G3 : undefined, lineW: 0.75 });
    T(s, 6.05, y, 1.2, 0.44, r, { size: 14, bold: true, color: c, valign: 'middle', margin: 0 });
    T(s, 7.2, y, 2.15, 0.44, g, { size: 14, color: c, valign: 'middle', align: 'right', margin: 0 });
  });
}

section = 'Implementation';
[
  ['Implementation: Administration', 'Super Admin and Company Admin workspaces', ['ui/sa-dashboard.png', 'TbUserShield', 'Super Admin dashboard', 'Totals across all companies; manage or freeze a company.'], ['ui/ca-dashboard.png', 'TbBriefcase', 'Company Admin dashboard', 'Live attendance, pending leave and items to act on.'], 'Show how the Super Admin enters a company and how the Company Admin sees only that company.'],
  ['Implementation: Attendance', 'Daily attendance and biometric devices', ['ui/ca-attendance.png', 'TbCalendarEvent', 'Daily attendance', 'Check-in, check-out, status and source of each record.'], ['ui/ca-biometric.png', 'TbFingerprint', 'Biometric devices', 'Registered terminals, live punch log, test simulator.'], 'Point out the late status and the source column, then the live punch log.'],
  ['Implementation: Tasks and KPI', 'Work assignment, review and KPI reporting', ['ui/ca-tasks.png', 'TbChecklist', 'Task board', 'Assign tasks, then review and rate submissions.'], ['ui/em-kpi.png', 'TbChartBar', 'Employee KPI page', 'Daily KPI report form with a monthly breakdown.'], 'Tasks and ratings feed the performance score shown earlier.'],
  ['Implementation: Recruitment', 'Public application funnel and the employee workspace', ['ui/apply.png', 'TbUserSearch', 'Public application funnel', 'Registration, IQ and department tests, documents, NDA.'], ['ui/em-dashboard.png', 'TbUser', 'Employee workspace', 'Check in and out, tasks, leave and personal KPI.'], 'Candidates never log in; each step is tied to the session. Approved candidates become employees in one click.'],
].forEach(([title, sub, a, b, notes]) => {
  const s = slide({ title, sub, notes });
  shot(s, 0.5, CT, 4.4, 2.55, ...a);
  shot(s, 5.1, CT, 4.4, 2.55, ...b);
});

section = 'Evaluation';
{
  const s = slide({ title: 'Security Design', sub: 'Threats from the OWASP Top 10 (2021) and the control for each', notes: 'Each control is verified by an automated test or a configuration review (Table 6.2 of the thesis). Security headers are also sent on every response.' });
  [['TbBuildings', 'Cross-tenant access', 'Scoped queries; another company’s record returns 404.'],
   ['TbUserShield', 'Privilege escalation', 'Role middleware on every route group.'],
   ['TbLock', 'Document disclosure', 'Private disk; files sent after an ownership check.'],
   ['TbCode', 'Injection and XSS', 'Bound SQL parameters; escaped output.'],
   ['TbHandStop', 'Brute force and abuse', 'Login throttling; rate limits on public forms.'],
   ['TbPlugConnectedX', 'Device spoofing', 'Shared secret; unknown devices only logged.']].forEach(([ic, t, b], i) => {
    const x = 0.5 + (i % 3) * 3.067, y = CT + Math.floor(i / 3) * 1.8;
    card(s, x, y, 2.867, 1.6, ic, t, b);
  });
}
{
  const s = slide({ title: 'Testing and Results', sub: 'PHPUnit feature and unit tests, plus black-box tests on seeded data', notes: 'All 58 tests pass. The chart shows the real scores the system computed for one company in November 2026.' });
  [['TbCircleCheck', '58', 'tests passed'], ['TbListCheck', '357', 'assertions checked'], ['TbBug', '0', 'failures']].forEach(([ic, n, l], i) => {
    const y = CT + i * 0.95, dark = i === 0;
    R(s, 0.5, y, 3.4, 0.82, { fill: dark ? K : L, line: dark ? K : G5, lineW: 0.75 });
    ICON(s, ic, 0.68, y + 0.23, 0.36, dark ? WH : K);
    T(s, 1.15, y, 1.15, 0.82, n, { font: 'head', size: 30, bold: true, color: dark ? WH : K, valign: 'middle', margin: 0 });
    T(s, 2.3, y, 1.55, 0.82, l, { size: 14, color: dark ? WH : D2, valign: 'middle', margin: 0 });
  });
  T(s, 0.5, 4.38, 3.4, 0.6, 'Plus 15 black-box scenarios on a seeded database of 3 companies and 40 users.', { size: 12.5, color: D2, margin: 0 });
  const scores = JSON.parse(fs.readFileSync(path.join(ROOT, 'scores.json'), 'utf8')).sort((a, b) => a.total - b.total);
  add(s, { t: 'chart', x: 4.2, y: CT - 0.1, w: 5.3, h: 3.55, title: 'Monthly performance score, Grow Wave, Nov 2026',
    labels: scores.map(r => r.name), values: scores.map(r => r.total) });
}

section = 'Closing';
{
  const s = slide({ title: 'Limitations and Future Work', notes: 'Be honest about the limits; each one has a matching item in the future work.' });
  R(s, 0.5, CT - 0.05, 4.35, 3.5, { fill: L, line: G5, lineW: 0.75 });
  ICON(s, 'TbAlertTriangle', 0.72, CT + 0.08, 0.38);
  T(s, 1.2, CT + 0.05, 3.5, 0.45, 'Limitations', { font: 'head', size: 19, bold: true, valign: 'middle', margin: 0 });
  T(s, 0.75, CT + 0.65, 3.95, 2.75, ['Payslip has no tax or paid leave types yet', 'Online tests are reviewed by HR, not auto-marked',
    'All companies share one database', 'No native mobile app or offline mode', 'Load-model service time is assumed'].join('\n'), { size: 14.5, bullets: true, paraAfter: 7, margin: 0 });
  R(s, 5.15, CT - 0.05, 4.35, 3.5, { fill: WH, line: K, lineW: 1 });
  ICON(s, 'TbRocket', 5.37, CT + 0.08, 0.38);
  T(s, 5.85, CT + 0.05, 3.5, 0.45, 'Future work', { font: 'head', size: 19, bold: true, valign: 'middle', margin: 0 });
  ['Complete payroll: tax, provident fund', 'Automatic marking and ranking', 'Mobile app with geofenced check-in',
    'E-mail and in-app notifications', 'Subscription billing and 2FA'].forEach((t, i) => {
    const y = CT + 0.68 + i * 0.53;
    num(s, 5.4, y, 0.36, i + 1, { size: 12 });
    T(s, 5.9, y - 0.04, 3.45, 0.44, t, { size: 14.5, valign: 'middle', margin: 0 });
  });
}
{
  const s = slide({ title: 'Conclusion', notes: 'Close with the main message: one secure, low-cost system that many small companies can share.' });
  [['TbFingerprint', 'Record', 'attendance and leave'], ['TbChartBar', 'Evaluate', 'tasks, KPI, score'], ['TbReceipt2', 'Pay', 'payslip from days worked'], ['TbUserPlus', 'Hire', 'public funnel with tests']].forEach(([ic, t, b], i) => {
    const cx = 1.55 + i * 2.3;
    O(s, cx - 0.5, CT - 0.05, 1.0, 1.0, { fill: K });
    ICON(s, ic, cx - 0.27, CT + 0.18, 0.54, WH);
    T(s, cx - 1.0, CT + 1.05, 2.0, 0.36, t, { size: 17, bold: true, align: 'center', margin: 0 });
    T(s, cx - 1.0, CT + 1.4, 2.0, 0.34, b, { size: 13, color: D2, align: 'center', margin: 0 });
    if (i < 3) ARR(s, cx + 0.6, CT + 0.45, cx + 1.7, CT + 0.45, { width: 1.5 });
  });
  R(s, 0.5, 3.4, 9, 0.85, { fill: K });
  T(s, 0.8, 3.4, 8.4, 0.85, 'One secure multi-tenant system replaces registers, spreadsheets and chat groups for small companies.', { font: 'head', size: 17, bold: true, color: WH, align: 'center', valign: 'middle', margin: 0 });
  [['58 / 58', 'automated tests passed'], ['3', 'companies on one deployment'], ['100%', 'open-source technology']].forEach(([n, l], i) => {
    const x = 0.5 + i * 3.0;
    T(s, x, 4.38, 3.0, 0.38, n, { font: 'head', size: 21, bold: true, align: 'center', margin: 0 });
    T(s, x, 4.74, 3.0, 0.3, l, { size: 13, color: D2, align: 'center', margin: 0 });
  });
}
{
  const s = slide({ kind: 'TITLE', notes: 'Thank the board and invite questions.' });
  frame(s);
  T(s, 0.5, 1.45, 9, 0.9, 'Thank You', { font: 'head', size: 48, bold: true, align: 'center', valign: 'middle', margin: 0 });
  T(s, 0.5, 2.35, 9, 0.5, 'Questions?', { size: 22, italic: true, color: D2, align: 'center', margin: 0 });
  T(s, 0.5, 3.45, 9, 0.36, 'Md Abdullah  ·  Reg. No. 20502002717  ·  Session 2021–2022', { size: 15, align: 'center', margin: 0 });
  T(s, 0.5, 3.85, 9, 0.32, 'Department of Computer Science and Engineering, Dhaka City College', { size: 13, color: D2, align: 'center', margin: 0 });
}

// ---------------------------------------------------------------- shared helpers
// "**bold** text\nnext paragraph" -> [[{text, bold}]]
function paragraphs(text) {
  return String(text).split('\n').map(line => line.split(/(\*\*[^*]+\*\*)/).filter(Boolean)
    .map(seg => seg.startsWith('**') ? { text: seg.slice(2, -2), bold: true } : { text: seg }));
}
const imgCache = {};
async function prepImage(e) {
  const key = e.icon ? 'icon:' + e.icon + ':' + e.color : e.file + (e.gray ? ':g' : '');
  if (!imgCache[key] && e.icon) {
    fs.mkdirSync(path.join(BUILD, 'img'), { recursive: true });
    const out = path.join(BUILD, 'img', `${e.icon}_${e.color}.png`);
    const svg = renderToStaticMarkup(React.createElement(TB[e.icon], { size: 512, color: '#' + e.color, strokeWidth: 1.75 }));
    await sharp(Buffer.from(svg)).resize(512, 512).png().toFile(out);
    imgCache[key] = { out, ar: 1 };
  }
  if (!imgCache[key]) {
    fs.mkdirSync(path.join(BUILD, 'img'), { recursive: true });
    const src = path.join(ROOT, 'img', e.file);
    const base = e.file.replace(/[\/.]/g, '_');
    let out, pipe = sharp(src);
    if (e.gray) { out = path.join(BUILD, 'img', base + '_g.png'); pipe = pipe.grayscale().resize({ width: 2400, withoutEnlargement: true }).png(); }
    else { out = path.join(BUILD, 'img', base + '.jpg'); pipe = pipe.flatten({ background: '#ffffff' }).jpeg({ quality: 92, chromaSubsampling: '4:4:4' }); }
    await pipe.toFile(out);
    const m = await sharp(out).metadata();
    imgCache[key] = { out, ar: m.width / m.height };
  }
  const { out, ar } = imgCache[key];
  // Fit inside the box, centred.
  let w = e.w, h = e.w / ar;
  if (h > e.h) { h = e.h; w = e.h * ar; }
  return { out, x: e.x + (e.w - w) / 2, y: e.y + (e.h - h) / 2, w, h };
}

// ---------------------------------------------------------------- pptx back end
async function buildPptx() {
  const pres = new pptxgen();
  pres.layout = 'LAYOUT_16x9';
  pres.author = 'Md Abdullah';
  pres.company = 'Dhaka City College';
  pres.title = 'BluHRM: SaaS-Based Human Resource Management System';
  pres.theme = { headFontFace: THEME.headFontFace, bodyFontFace: THEME.bodyFontFace };
  const C = pres.SchemeColor;
  const SC = { [K]: C.text1, [WH]: C.background1, [D2]: C.text2, [L]: C.background2, [D1]: C.accent1, [G1]: C.accent2,
    [G2]: C.accent3, [G3]: C.accent4, [G4]: C.accent5, [G5]: C.accent6 };
  const sc = hex => SC[hex] || (() => { throw new Error('colour outside the palette: ' + hex); })();

  pres.defineSlideMaster({ title: 'TITLE', background: { color: WH }, objects: [] });
  pres.defineSlideMaster({
    title: 'CONTENT', background: { color: WH },
    objects: [
      { placeholder: { options: { name: 'label', type: 'body', x: HDR.label[0], y: HDR.label[1], w: HDR.label[2], h: HDR.label[3], fontFace: FONT.body, fontSize: 11, bold: true, color: G1, charSpacing: 1.5, valign: 'middle', margin: 0 }, text: '' } },
      { placeholder: { options: { name: 'title', type: 'title', x: HDR.title[0], y: HDR.title[1], w: HDR.title[2], h: HDR.title[3], fontFace: FONT.head, fontSize: 28, bold: true, color: K, valign: 'middle', margin: 0 }, text: '' } },
      { placeholder: { options: { name: 'sub', type: 'body', x: HDR.sub[0], y: HDR.sub[1], w: HDR.sub[2], h: HDR.sub[3], fontFace: FONT.body, fontSize: 14, italic: true, color: D2, valign: 'top', margin: 0 }, text: '' } },
      { text: { text: FOOTER, options: { x: 0.5, y: 5.2, w: 7.5, h: 0.28, fontFace: FONT.body, fontSize: 10, color: G1, margin: 0, valign: 'middle' } } },
    ],
    slideNumber: { x: 8.9, y: 5.2, w: 0.6, h: 0.28, fontFace: FONT.body, fontSize: 10, color: G1, align: 'right', margin: 0 },
  });

  let lastSection = null, n = 0;
  for (const s of S) {
    n++;
    if (s.section !== lastSection) { pres.addSection({ title: s.section }); lastSection = s.section; }
    const sl = pres.addSlide({ masterName: s.kind || 'CONTENT', sectionTitle: s.section });
    if (!s.kind) {
      sl.addText(s.section.toUpperCase(), { placeholder: 'label', bullet: false });
      sl.addText(s.title, { placeholder: 'title' });
      if (s.sub) sl.addText(s.sub, { placeholder: 'sub', bullet: false });
    }
    let id = 0;
    for (const e of s.els) {
      const name = `s${n}-${e.t}-${++id}`;
      if (e.t === 'shape') {
        const shape = { rect: pres.shapes.RECTANGLE, ellipse: pres.shapes.OVAL, diamond: pres.shapes.DIAMOND }[e.shape];
        const o = { x: e.x, y: e.y, w: e.w, h: e.h, objectName: name };
        if (e.fill) o.fill = { color: sc(e.fill) };
        if (e.line) o.line = { color: sc(e.line), width: e.lineW || 1 };
        sl.addShape(shape, o);
      } else if (e.t === 'line') {
        const dx = e.x2 - e.x1, dy = e.y2 - e.y1;
        sl.addShape(pres.shapes.LINE, {
          x: Math.min(e.x1, e.x2), y: Math.min(e.y1, e.y2), w: Math.abs(dx), h: Math.abs(dy),
          flipH: dx < 0, flipV: dy < 0, objectName: name,
          line: { color: sc(e.color), width: e.width, ...(e.arrow ? { endArrowType: 'triangle' } : {}) },
        });
      } else if (e.t === 'text') {
        const paras = paragraphs(e.text), runs = [];
        paras.forEach((p, pi) => p.forEach((seg, si) => {
          const o = { bold: !!(e.bold || seg.bold) };
          if (e.bullets) o.bullet = { indent: 14 };
          if (e.paraAfter != null) o.paraSpaceAfter = e.paraAfter;
          if (si === p.length - 1 && pi < paras.length - 1) o.breakLine = true;
          runs.push({ text: seg.text, options: o });
        }));
        sl.addText(runs, {
          x: e.x, y: e.y, w: e.w, h: e.h, isTextBox: true, objectName: name,
          fontFace: FONT[e.font || 'body'], fontSize: e.size || 14, italic: !!e.italic, color: sc(e.color || K),
          align: e.align || 'left', valign: e.valign || 'top', margin: e.margin ?? 3, charSpacing: e.charSpacing,
          lineSpacingMultiple: 1.0,
        });
      } else if (e.t === 'img') {
        const f = await prepImage(e);
        if (e.border) sl.addShape(pres.shapes.RECTANGLE, { x: f.x - 0.02, y: f.y - 0.02, w: f.w + 0.04, h: f.h + 0.04, line: { color: sc(e.border), width: 0.75 }, objectName: name + '-frame' });
        sl.addImage({ path: f.out, x: f.x, y: f.y, w: f.w, h: f.h, altText: e.icon ? e.icon.slice(2) + ' icon' : path.basename(e.file, '.png').replace(/-/g, ' '), objectName: name });
      } else if (e.t === 'table') {
        const rows = e.rows.map((r, ri) => r.map((c, ci) => ({
          text: c,
          options: ri === 0
            ? { bold: true, color: sc(WH), fill: { color: sc(K) } }
            : { bold: (e.boldFirst && ci === 0) || (e.boldLast && ci === r.length - 1), color: sc(K), fill: { color: sc(ri % 2 ? WH : L) } },
        })));
        sl.addTable(rows, {
          x: e.x, y: e.y, w: e.w, colW: e.colW, rowH: e.rowH, fontFace: FONT.body, fontSize: e.size, valign: 'middle',
          border: { type: 'solid', pt: 0.75, color: G4 }, margin: [0.04, 0.1, 0.04, 0.1], objectName: name,
        });
      } else if (e.t === 'chart') {
        sl.addChart(pres.charts.BAR, [{ name: 'Score', labels: e.labels, values: e.values }], {
          x: e.x, y: e.y, w: e.w, h: e.h, barDir: 'bar', objectName: name,
          chartColors: [D1], barGapWidthPct: 40,
          showTitle: true, title: e.title, titleFontSize: 14, titleBold: true, titleColor: K, titleFontFace: '+mn-lt',
          showValue: true, dataLabelPosition: 'outEnd', dataLabelFontSize: 11, dataLabelColor: K, dataLabelFontFace: '+mn-lt', dataLabelFormatCode: '0.0',
          catAxisLabelFontSize: 11, catAxisLabelColor: K, catAxisLabelFontFace: '+mn-lt',
          valAxisMinVal: 0, valAxisMaxVal: 100, valAxisMajorUnit: 20, valAxisLabelFontSize: 10, valAxisLabelColor: D2, valAxisLabelFontFace: '+mn-lt',
          valGridLine: { color: G5, size: 0.5 }, catGridLine: { style: 'none' }, showLegend: false,
        });
      }
    }
    if (s.notes) sl.addNotes(s.notes);
  }
  await pres.writeFile({ fileName: OUT });
  await applyTheme(OUT);
  console.log('wrote', OUT, S.length, 'slides', (fs.statSync(OUT).size / 1048576).toFixed(1) + ' MB');
}

// pptxgenjs writes Office's stock colour scheme; replace it with THEME so the scheme colours
// used above resolve to the black-and-white palette. Also mend an axis element that
// PowerPoint offers to repair (crossesAt="autoZero" must be <c:crosses>).
async function applyTheme(file) {
  const JSZip = require(require.resolve('jszip', { paths: [require.resolve('pptxgenjs')] }));
  const zip = await JSZip.loadAsync(fs.readFileSync(file));
  const c = THEME.colors;
  const slot = k => `<a:${k}><a:srgbClr val="${c[k]}"/></a:${k}>`;
  const scheme = `<a:clrScheme name="${THEME.name}">${['dk1', 'lt1', 'dk2', 'lt2', 'accent1', 'accent2', 'accent3', 'accent4', 'accent5', 'accent6', 'hlink', 'folHlink'].map(slot).join('')}</a:clrScheme>`;
  for (const name of Object.keys(zip.files)) {
    if (/^ppt\/theme\/theme\d+\.xml$/.test(name)) {
      let xml = await zip.file(name).async('string');
      xml = xml.replace(/<a:clrScheme[\s\S]*?<\/a:clrScheme>/, scheme).replace(/(<a:theme[^>]*\bname=")[^"]*"/, `$1${THEME.name}"`);
      zip.file(name, xml);
    } else if (/^ppt\/charts\/chart\d+\.xml$/.test(name)) {
      const xml = await zip.file(name).async('string');
      zip.file(name, xml.replace(/<c:crossesAt val="autoZero"\/>/g, '<c:crosses val="autoZero"/>'));
    }
  }
  fs.writeFileSync(file, await zip.generateAsync({ type: 'nodebuffer', compression: 'DEFLATE' }));
}

// ---------------------------------------------------------------- HTML preview back end
const esc = t => String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
async function buildHtml() {
  const px = v => (v * 96).toFixed(1) + 'px';
  const out = [];
  let n = 0;
  for (const s of S) {
    n++;
    const parts = [];
    if (!s.kind) {
      const at = b => `left:${px(b[0])};top:${px(b[1])};width:${px(b[2])};height:${px(b[3])}`;
      parts.push(`<div class="tx" style="${at(HDR.label)};justify-content:center;font:bold 11pt Calibri;letter-spacing:1.5pt;color:#${G1}">${esc(s.section.toUpperCase())}</div>`);
      parts.push(`<div class="tx" style="${at(HDR.title)};justify-content:center;font:bold 28pt Cambria">${esc(s.title)}</div>`);
      if (s.sub) parts.push(`<div class="tx" style="${at(HDR.sub)};font:italic 14pt Calibri;color:#${D2}">${esc(s.sub)}</div>`);
      parts.push(`<div class="tx" style="left:${px(0.5)};top:${px(5.2)};width:${px(7.5)};height:${px(0.28)};justify-content:center;font:10pt Calibri;color:#${G1}">${esc(FOOTER)}</div>`);
      parts.push(`<div class="tx" style="left:${px(8.9)};top:${px(5.2)};width:${px(0.6)};height:${px(0.28)};justify-content:center;text-align:right;font:10pt Calibri;color:#${G1}">${n}</div>`);
    }
    const svgWrap = inner => `<svg width="960" height="540" style="position:absolute;left:0;top:0">${inner}</svg>`;
    for (const e of s.els) {
      if (e.t === 'shape') {
        const br = e.shape === 'ellipse' ? 'border-radius:50%;' : '';
        if (e.shape === 'diamond') {
          parts.push(svgWrap(`<polygon points="${[[e.x + e.w / 2, e.y], [e.x + e.w, e.y + e.h / 2], [e.x + e.w / 2, e.y + e.h], [e.x, e.y + e.h / 2]].map(p => p.map(v => v * 96).join(',')).join(' ')}" fill="#${e.fill || 'none'}" stroke="#${e.line || 'none'}" stroke-width="${(e.lineW || 1) * 1.333}"/>`));
        } else {
          parts.push(`<div style="position:absolute;box-sizing:border-box;left:${px(e.x)};top:${px(e.y)};width:${px(e.w)};height:${px(e.h)};${br}background:${e.fill ? '#' + e.fill : 'none'};${e.line ? `border:${(e.lineW || 1) * 1.333}px solid #${e.line};` : ''}"></div>`);
        }
      } else if (e.t === 'line') {
        parts.push(svgWrap(`<line x1="${e.x1 * 96}" y1="${e.y1 * 96}" x2="${e.x2 * 96}" y2="${e.y2 * 96}" stroke="#${e.color}" stroke-width="${e.width * 1.333}" ${e.arrow ? `marker-end="url(#a${e.color})"` : ''}/>`));
      } else if (e.t === 'text') {
        const ps = paragraphs(e.text).map(p => {
          const inner = p.map(seg => seg.bold ? `<b>${esc(seg.text)}</b>` : esc(seg.text)).join('') || '&nbsp;';
          return `<p style="margin:0 0 ${e.paraAfter || 0}pt 0;${e.bullets ? 'padding-left:14pt;text-indent:-14pt' : ''}">${e.bullets ? '•<span style="display:inline-block;width:9pt"></span>' : ''}${inner}</p>`;
        }).join('');
        const jc = { top: 'flex-start', middle: 'center', bottom: 'flex-end' }[e.valign || 'top'];
        const m = (e.margin ?? 3) + 'pt';
        parts.push(`<div class="tx" data-chk="1" style="left:${px(e.x)};top:${px(e.y)};width:${px(e.w)};height:${px(e.h)};padding:${m};justify-content:${jc};text-align:${e.align || 'left'};font-family:${FONT[e.font || 'body']};font-size:${e.size || 14}pt;${e.bold ? 'font-weight:bold;' : ''}${e.italic ? 'font-style:italic;' : ''}color:#${e.color || K};${e.charSpacing ? `letter-spacing:${e.charSpacing}pt;` : ''}">${ps}</div>`);
      } else if (e.t === 'img') {
        const f = await prepImage(e);
        if (e.border) parts.push(`<div style="position:absolute;box-sizing:border-box;left:${px(f.x - 0.02)};top:${px(f.y - 0.02)};width:${px(f.w + 0.04)};height:${px(f.h + 0.04)};border:1px solid #${e.border}"></div>`);
        parts.push(`<img src="file:///${f.out.replace(/\\/g, '/')}" style="position:absolute;left:${px(f.x)};top:${px(f.y)};width:${px(f.w)};height:${px(f.h)}">`);
      } else if (e.t === 'table') {
        const cols = e.colW.map(w => `<col style="width:${px(w)}">`).join('');
        const rows = e.rows.map((r, ri) => `<tr style="height:${px(e.rowH)}">${r.map((c, ci) => {
          const st = ri === 0 ? `background:#${K};color:#fff;font-weight:bold` : `background:#${ri % 2 ? WH : L};${(e.boldFirst && ci === 0) || (e.boldLast && ci === r.length - 1) ? 'font-weight:bold' : ''}`;
          return `<td style="${st}">${esc(c)}</td>`;
        }).join('')}</tr>`).join('');
        parts.push(`<table data-chk="t" style="position:absolute;left:${px(e.x)};top:${px(e.y)};width:${px(e.w)};font:${e.size}pt Calibri;border-collapse:collapse;table-layout:fixed">${cols}${rows}</table>`);
      } else if (e.t === 'chart') {
        // Approximation of the native chart, for layout checking only.
        const top = e.y + 0.45, lab = 1.35, plotW = e.w - lab - 0.45, rowH = (e.h - 0.7) / e.labels.length;
        parts.push(`<div class="tx" style="left:${px(e.x)};top:${px(e.y)};width:${px(e.w)};height:${px(0.35)};justify-content:center;text-align:center;font:bold 14pt Calibri">${esc(e.title)}</div>`);
        [...e.labels].reverse().forEach((l, i) => {
          const v = [...e.values].reverse()[i], y = top + i * rowH;
          parts.push(`<div class="tx" style="left:${px(e.x)};top:${px(y)};width:${px(lab - 0.05)};height:${px(rowH)};justify-content:center;text-align:right;font:11pt Calibri">${esc(l)}</div>`);
          parts.push(`<div style="position:absolute;left:${px(e.x + lab)};top:${px(y + rowH * 0.15)};width:${px(plotW * v / 100)};height:${px(rowH * 0.7)};background:#${D1}"></div>`);
          parts.push(`<div class="tx" style="left:${px(e.x + lab + plotW * v / 100 + 0.04)};top:${px(y)};width:${px(0.5)};height:${px(rowH)};justify-content:center;font:11pt Calibri">${v.toFixed(1)}</div>`);
        });
      }
    }
    const markers = [...new Set(s.els.filter(e => e.t === 'line' && e.arrow).map(e => e.color))]
      .map(c => `<marker id="a${c}" markerWidth="8" markerHeight="8" refX="7" refY="4" orient="auto" markerUnits="userSpaceOnUse"><path d="M0,0 L8,4 L0,8 z" fill="#${c}"/></marker>`).join('');
    out.push(`<div class="slide" id="s${n}"><svg width="0" height="0" style="position:absolute"><defs>${markers}</defs></svg>${parts.join('')}</div>`);
  }
  const html = `<!doctype html><meta charset="utf-8"><style>
body{margin:0;background:#888}.slide{position:relative;width:960px;height:540px;background:#fff;margin:0 0 20px;overflow:hidden}
.tx{position:absolute;box-sizing:border-box;display:flex;flex-direction:column;line-height:1.2;white-space:pre-wrap}
td{border:1px solid #${G4};padding:0.04in 0.1in;vertical-align:middle;line-height:1.15}
</style>${out.join('\n')}`;
  const file = path.join(BUILD, 'preview.html');
  fs.writeFileSync(file, html);
  return file;
}

async function preview(file) {
  const puppeteer = require('puppeteer-core');
  const browser = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const page = await browser.newPage();
  await page.setViewport({ width: 1000, height: 800, deviceScaleFactor: 1.5 });
  await page.goto('file:///' + file.replace(/\\/g, '/'), { waitUntil: 'load' });
  // Report text that does not fit its box (the most common slide defect).
  const over = await page.evaluate(() => [...document.querySelectorAll('[data-chk="1"]')].map(d => {
    const r = d.getBoundingClientRect(); let maxB = r.top, maxR = r.left;
    for (const p of d.children) { const pr = p.getBoundingClientRect(); maxB = Math.max(maxB, pr.bottom); }
    const range = document.createRange(); range.selectNodeContents(d);
    for (const rc of range.getClientRects()) maxR = Math.max(maxR, rc.right);
    return { slide: d.closest('.slide').id, text: d.textContent.slice(0, 50), over: Math.round(maxB - r.bottom), wide: Math.round(maxR - r.right) };
  }).filter(o => o.over > 1));
  over.forEach(o => console.log('OVERFLOW', JSON.stringify(o)));
  const els = await page.$$('.slide');
  for (let i = 0; i < els.length; i++) await els[i].screenshot({ path: path.join(BUILD, `s${String(i + 1).padStart(2, '0')}.png`) });
  await browser.close();
  console.log('previews in', BUILD);
}

(async () => {
  fs.mkdirSync(BUILD, { recursive: true });
  await buildPptx();
  const html = await buildHtml();
  if (process.argv.includes('--preview')) await preview(html);
})().catch(e => { console.error(e); process.exit(1); });
