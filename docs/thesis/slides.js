// Builds the defence presentation BluHRM_Presentation.pptx from the thesis content.
// One slide spec feeds two back ends: pptxgenjs (the deck) and an HTML preview
// (build/slides/preview.html, screenshotted with --preview) used to check the layout.
//
//   node slides.js            -> BluHRM_Presentation.pptx
//   node slides.js --preview  -> also build/slides/sNN.png for every slide
const fs = require('fs');
const path = require('path');
const sharp = require('sharp');
const pptxgen = require('pptxgenjs');

const ROOT = __dirname;
const OUT = path.join(ROOT, 'BluHRM_Presentation.pptx');
const BUILD = path.join(ROOT, 'build', 'slides');
const W = 10, H = 5.625;

// Black-and-white palette. Every colour used below comes from here.
const K = '000000', D1 = '262626', D2 = '404040', G1 = '595959', G2 = '7F7F7F', G3 = 'A6A6A6',
  G4 = 'BFBFBF', G5 = 'D9D9D9', L = 'F2F2F2', WH = 'FFFFFF';
const THEME = {
  name: 'BluHRM Mono', headFontFace: 'Cambria', bodyFontFace: 'Calibri',
  colors: { dk1: K, lt1: WH, dk2: D2, lt2: L, accent1: D1, accent2: G1, accent3: G2, accent4: G3,
    accent5: G4, accent6: G5, hlink: K, folHlink: G1 },
};
const FONT = { head: 'Cambria', body: 'Calibri' };

// ---------------------------------------------------------------- slide spec
const S = [];
let section = '';
function slide(o) { const s = { els: [], section, ...o }; S.push(s); return s; }
const add = (s, e) => { s.els.push(e); return e; };
const T = (s, x, y, w, h, text, o = {}) => add(s, { t: 'text', x, y, w, h, text, ...o });
const R = (s, x, y, w, h, o = {}) => add(s, { t: 'shape', shape: 'rect', x, y, w, h, ...o });
const O = (s, x, y, w, h, o = {}) => add(s, { t: 'shape', shape: 'ellipse', x, y, w, h, ...o });
const DM = (s, x, y, w, h, o = {}) => add(s, { t: 'shape', shape: 'diamond', x, y, w, h, ...o });
const LN = (s, x1, y1, x2, y2, o = {}) => add(s, { t: 'line', x1, y1, x2, y2, color: G1, width: 1.25, ...o });
const ARR = (s, x1, y1, x2, y2, o = {}) => LN(s, x1, y1, x2, y2, { arrow: true, ...o });
const IMG = (s, file, x, y, w, h, o = {}) => add(s, { t: 'img', file, x, y, w, h, ...o });
const TAB = (s, x, y, w, colW, rows, o = {}) => add(s, { t: 'table', x, y, w, colW, rows, ...o });

// Small building blocks shared by several slides.
function num(s, x, y, d, n, o = {}) {
  O(s, x, y, d, d, { fill: o.fill || K });
  T(s, x, y, d, d, String(n), { size: o.size || 14, bold: true, color: o.color || WH, align: 'center', valign: 'middle', margin: 0 });
}
function card(s, x, y, w, h, n, title, body, o = {}) {
  R(s, x, y, w, h, { fill: o.fill || L, line: o.line || G5, lineW: 0.75 });
  const tx = n == null ? x + 0.18 : x + 0.72;
  if (n != null) num(s, x + 0.18, y + 0.2, 0.42, n, { size: 13 });
  T(s, tx, y + 0.16, x + w - 0.15 - tx, 0.5, title, { size: o.titleSize || 14, bold: true, valign: 'middle', margin: 0 });
  T(s, x + 0.18, y + 0.78, w - 0.36, h - 0.9, body, { size: o.bodySize || 12.5, color: D2, margin: 0 });
}
function box(s, x, y, w, h, text, o = {}) {
  const shape = o.shape || 'rect';
  add(s, { t: 'shape', shape, x, y, w, h, fill: o.fill || WH, line: o.line === undefined ? K : o.line, lineW: o.lineW || 1 });
  const inset = shape === 'diamond' ? w * 0.18 : 0.08;
  T(s, x + inset, y, w - 2 * inset, h, text, { size: o.size || 12, align: 'center', valign: 'middle', margin: 0, color: o.color || K, bold: o.bold });
}
function shot(s, x, y, w, h, file, title, desc) {
  IMG(s, file, x, y, w, h, { border: G4 });
  T(s, x, y + h + 0.12, w, 0.3, title, { size: 14, bold: true, margin: 0 });
  T(s, x, y + h + 0.42, w, 0.5, desc, { size: 12, color: G1, margin: 0 });
}

// ---------------------------------------------------------------- content
section = 'Opening';
{
  const s = slide({ kind: 'TITLE', notes: 'Introduce yourself and the supervisor. One sentence on what BluHRM is: an HR system that many companies share, each seeing only its own data.' });
  T(s, 0.5, 0.42, 9, 0.3, 'NATIONAL UNIVERSITY, BANGLADESH', { size: 12, bold: true, align: 'center', color: D2, charSpacing: 2, margin: 0 });
  T(s, 0.5, 0.72, 9, 0.5, 'DHAKA CITY COLLEGE', { font: 'head', size: 26, bold: true, align: 'center', charSpacing: 1, margin: 0 });
  T(s, 0.5, 1.22, 9, 0.3, 'Department of Computer Science and Engineering', { size: 13, align: 'center', color: D2, margin: 0 });
  T(s, 0.5, 1.78, 9, 0.28, 'B.SC. (HONS.) IN CSE  |  FINAL YEAR PROJECT PRESENTATION', { size: 11, align: 'center', color: G1, charSpacing: 1, margin: 0 });
  T(s, 0.6, 2.1, 8.8, 0.6, 'SaaS-Based Human Resource Management System', { font: 'head', size: 26, bold: true, align: 'center', valign: 'middle', margin: 0 });
  T(s, 0.9, 2.72, 8.2, 0.55, 'BluHRM: A Multi-Tenant Platform for Attendance, Performance Management and Online Recruitment', { size: 14, italic: true, align: 'center', color: G1, margin: 0 });
  for (const [x, label, name, info] of [
    [1.2, 'PRESENTED BY', 'Md Abdullah', 'Registration No.: 20502002717\nSession: 2021–2022'],
    [5.2, 'SUPERVISED BY', 'Md Shahiduzzaman', 'Assistant Professor, Dept. of CSE\nDhaka City College'],
  ]) {
    R(s, x, 3.5, 3.6, 1.3, { fill: L, line: G5, lineW: 0.75 });
    T(s, x + 0.25, 3.62, 3.1, 0.25, label, { size: 10, bold: true, color: G1, charSpacing: 1.5, margin: 0 });
    T(s, x + 0.25, 3.88, 3.1, 0.35, name, { font: 'head', size: 17, bold: true, margin: 0 });
    T(s, x + 0.25, 4.24, 3.1, 0.5, info, { size: 12, color: D2, margin: 0 });
  }
  T(s, 0.5, 5.0, 9, 0.28, 'December 2026', { size: 11, align: 'center', color: G1, margin: 0 });
}
{
  const s = slide({ title: 'Outline', notes: 'The talk follows the thesis: problem, proposed system, design, implementation, testing and conclusion.' });
  const items = ['Introduction', 'Existing System', 'Drawbacks', 'Objectives', 'Proposed System', 'Why Preferable', 'Key Features', 'Requirements',
    'Methodology', 'System Architecture', 'Multi-Tenancy and Database', 'Attendance and Performance Logic', 'Implementation', 'Security and Testing', 'Limitations and Conclusion'];
  items.forEach((it, i) => {
    const col = i < 8 ? 0 : 1, row = i < 8 ? i : i - 8;
    const x = col ? 5.3 : 0.7, y = 1.3 + row * 0.47;
    num(s, x, y, 0.36, i + 1, { size: 11 });
    T(s, x + 0.55, y, 3.9, 0.36, it, { size: 15, valign: 'middle', margin: 0 });
  });
}

section = 'Problem';
{
  const s = slide({ title: 'Introduction', notes: 'Small companies in Bangladesh still run HR on paper, spreadsheets and chat. BluHRM puts it in one system that many companies can share at low cost.' });
  [['HR work is scattered', 'Attendance, leave, tasks and salary live in registers, spreadsheets and chat groups.'],
   ['SMEs need affordable software', 'Foreign HR platforms charge per employee and ignore local practice such as the Friday weekly holiday.'],
   ['One platform, many companies', 'BluHRM is a multi-tenant SaaS HRM built with Laravel 12, Vue 3 and MySQL.']].forEach(([t, b], i) => {
    const y = 1.35 + i * 1.22;
    num(s, 0.5, y, 0.44, i + 1);
    T(s, 1.15, y - 0.02, 4.7, 0.4, t, { size: 16, bold: true, valign: 'middle', margin: 0 });
    T(s, 1.15, y + 0.4, 4.7, 0.7, b, { size: 13, color: D2, margin: 0 });
  });
  [['4', 'user roles, each with its own workspace'], ['35', 'database tables, 22 of them for HR data'], ['58', 'automated tests, all passing']].forEach(([n, l], i) => {
    const y = 1.35 + i * 1.22;
    R(s, 6.3, y, 3.2, 1.0, { fill: L, line: G5, lineW: 0.75 });
    T(s, 6.45, y, 1.15, 1.0, n, { font: 'head', size: 34, bold: true, valign: 'middle', align: 'center', margin: 0 });
    T(s, 7.65, y, 1.75, 1.0, l, { size: 13, color: D2, valign: 'middle', margin: 0 });
  });
}
{
  const s = slide({ title: 'Existing System', sub: 'HR data is spread over devices, files and chat groups', notes: 'Describe how a typical small company works today. Each step is manual, so errors and delays add up.' });
  const steps = [['Fingerprint terminal', 'Punches stay inside the device'], ['Excel register', 'HR copies attendance by hand'], ['Chat and e-mail', 'Leave, tasks and CVs arrive as messages'], ['Manual salary', 'Calculated at month end in a sheet']];
  steps.forEach(([t, b], i) => {
    const x = 0.5 + i * 2.35;
    R(s, x, 1.55, 1.9, 1.45, { fill: WH, line: K, lineW: 1 });
    num(s, x + 0.73, 1.7, 0.44, i + 1, { size: 13 });
    T(s, x + 0.1, 2.2, 1.7, 0.3, t, { size: 14, bold: true, align: 'center', margin: 0 });
    T(s, x + 0.1, 2.5, 1.7, 0.45, b, { size: 11.5, color: G1, align: 'center', margin: 0 });
    if (i < 3) ARR(s, x + 1.92, 2.275, x + 2.33, 2.275, { color: K });
  });
  R(s, 0.5, 3.4, 9, 0.8, { fill: K });
  T(s, 0.8, 3.4, 8.4, 0.8, 'Result: data arrives late, disputes are common and no one has a complete record of an employee.', { size: 16, color: WH, align: 'center', valign: 'middle', margin: 0 });
  T(s, 0.5, 4.45, 9, 0.5, 'Based on discussions with the operations staff of small companies and a review of their spreadsheets (Thesis, Section 1.2).', { size: 12, italic: true, color: G1, align: 'center', margin: 0 });
}
{
  const s = slide({ title: 'Drawbacks', notes: 'Six problems found in the existing practice. Each one maps to a module of BluHRM.' });
  [['Fragmented attendance', 'Punches stay on the terminal; late arrivals are found days later.'],
   ['No single employee record', 'Documents, salary and shift are spread over many files.'],
   ['Unmeasured performance', 'Work is assigned in chat and rated from memory.'],
   ['Manual recruitment', 'CVs by e-mail, tests on paper, no record of the source.'],
   ['Unsuitable commercial tools', 'Priced per employee in foreign currency; not linked to local devices.'],
   ['Weak data protection', 'Salary sheets and ID documents are shared in messaging apps.']].forEach(([t, b], i) => {
    const x = 0.5 + (i % 3) * 3.067, y = 1.35 + Math.floor(i / 3) * 1.88;
    card(s, x, y, 2.867, 1.68, i + 1, t, b);
  });
}
{
  const s = slide({ title: 'Objectives', notes: 'These objectives are taken from Section 1.4 of the thesis. Each is checked again in the results.' });
  ['Design a relational database in which every company’s data is isolated by a tenant key.',
   'Provide role-based workspaces for the Super Admin, Company Admin, Employee and Candidate.',
   'Integrate biometric terminals so that punches become attendance records automatically.',
   'Automate leave, task assignment, daily work updates and role-specific KPI reports.',
   'Define a transparent monthly performance score from tasks, attendance, updates and ratings.'].forEach((t, i) => {
    const y = 1.35 + i * 0.74;
    R(s, 0.5, y, 9, 0.6, { fill: i % 2 ? WH : L, line: G5, lineW: 0.75 });
    num(s, 0.65, y + 0.1, 0.4, i + 1, { size: 12 });
    T(s, 1.25, y, 8.1, 0.6, t, { size: 15, valign: 'middle', margin: 0 });
  });
}

section = 'Proposed Solution';
{
  const s = slide({ title: 'Proposed System', sub: 'One deployment serves many companies, each isolated by company_id', notes: 'Data flows from terminals and forms into Laravel services, is stored once per company, and comes out as reports and payslips.' });
  [['INPUT', 'Punches, HR data', 'terminals, forms, applications'], ['PROCESS', 'Laravel services', 'attendance, scoring, payroll'],
   ['DATA', 'MySQL database', 'company_id on every row'], ['OUTPUT', 'Reports, payslips', 'dashboards, KPI, ranking']].forEach(([lab, t, b], i) => {
    const x = 0.5 + i * 2.35;
    R(s, x, 1.35, 1.9, 1.2, { fill: i === 3 ? K : L, line: i === 3 ? K : G4, lineW: 0.75 });
    const c = i === 3 ? WH : K;
    T(s, x + 0.12, 1.45, 1.66, 0.25, lab, { size: 10, bold: true, charSpacing: 1.5, color: i === 3 ? G5 : G1, margin: 0 });
    T(s, x + 0.12, 1.72, 1.66, 0.35, t, { size: 14, bold: true, color: c, margin: 0 });
    T(s, x + 0.12, 2.07, 1.66, 0.4, b, { size: 11.5, color: i === 3 ? G5 : G1, margin: 0 });
    if (i < 3) ARR(s, x + 1.92, 1.95, x + 2.33, 1.95, { color: K });
  });
  T(s, 0.5, 2.8, 9, 0.35, 'Four role-based workspaces', { size: 15, bold: true, margin: 0 });
  [['SA', 'Super Admin', 'Creates and manages client companies; can work inside any of them.'],
   ['CA', 'Company Admin', 'Runs HR for one company: staff, attendance, leave, tasks and pay.'],
   ['EM', 'Employee', 'Checks in, applies for leave, submits tasks and daily updates.'],
   ['CN', 'Candidate', 'Applies through a public link and completes the tests.']].forEach(([ab, t, b], i) => {
    const x = 0.5 + i * 2.3;
    R(s, x, 3.2, 2.1, 1.75, { fill: WH, line: G4, lineW: 0.75 });
    num(s, x + 0.15, 3.35, 0.48, ab, { size: 11 });
    T(s, x + 0.72, 3.35, 1.3, 0.48, t, { size: 13.5, bold: true, valign: 'middle', margin: 0 });
    T(s, x + 0.15, 3.95, 1.82, 0.95, b, { size: 12, color: D2, margin: 0 });
  });
}
{
  const s = slide({ title: 'Why Preferable', sub: 'Existing practice compared with BluHRM', notes: 'The main gain is that everything is connected: attendance feeds the score and the payslip automatically.' });
  TAB(s, 0.5, 1.4, 9, [1.8, 3.3, 3.9], [
    ['Aspect', 'Existing practice', 'BluHRM'],
    ['Attendance', 'Copied from the terminal by hand', 'Live punches from biometric terminals'],
    ['Companies', 'One installation per organisation', 'Many companies on one deployment, isolated'],
    ['Performance', 'Judged from memory', 'Automatic monthly score from 0 to 100'],
    ['Recruitment', 'CVs by e-mail, tests on paper', 'Public funnel with tests and documents'],
    ['Payroll', 'Spreadsheet formulas', 'Payslip from attendance and leave'],
    ['Cost', 'Per-employee fee in foreign currency', 'Open-source stack, own hosting cost only'],
  ], { size: 13.5, rowH: 0.47, boldLast: true });
}
{
  const s = slide({ title: 'Key Features', notes: 'Eight modules. All of them work inside the company the user belongs to.' });
  [['Multi-tenancy', 'Each company sees only its own data.'], ['Biometric attendance', 'Live punches with shift and grace rules.'],
   ['Leave management', 'Apply, approve and track every request.'], ['Tasks and updates', 'Assign, submit, review and rate work.'],
   ['KPI and score', 'Role-based KPI and a monthly score.'], ['Payroll', 'Payslip from the real days of each month.'],
   ['Recruitment', 'IQ and department tests, documents, NDA.'], ['Security', 'Roles, private files, rate limits, headers.']].forEach(([t, b], i) => {
    const x = 0.5 + (i % 4) * 2.3, y = 1.35 + Math.floor(i / 4) * 1.85;
    card(s, x, y, 2.1, 1.65, i + 1, t, b, { titleSize: 13, bodySize: 12 });
  });
}
{
  const s = slide({ title: 'Requirements', notes: 'The client needs only a browser. The server can be a small cloud machine.' });
  [[0.5, 'User end', ['PC, laptop or smartphone', 'Chrome, Edge, Firefox or Safari', 'Internet connection (broadband or 4G)', 'Optional fingerprint or card terminal']],
   [5.1, 'Server and developer end', ['2 vCPU, 2–4 GB RAM, 20 GB SSD', 'PHP 8.2+, Composer 2, Nginx or Apache', 'MySQL 8.0 or MariaDB 10.4+', 'Node.js 18+ for the build and device bridge']]].forEach(([x, t, items]) => {
    R(s, x, 1.35, 4.4, 2.45, { fill: L, line: G5, lineW: 0.75 });
    T(s, x + 0.25, 1.45, 3.9, 0.45, t, { font: 'head', size: 17, bold: true, valign: 'middle', margin: 0 });
    T(s, x + 0.25, 1.95, 3.95, 1.75, items.join('\n'), { size: 13.5, bullets: true, paraAfter: 5, margin: 0 });
  });
  T(s, 0.5, 4.02, 9, 0.3, 'Technology stack', { size: 13, bold: true, margin: 0 });
  const chips = ['Laravel 12', 'Vue 3', 'Inertia.js', 'Tailwind CSS', 'MySQL', 'Spatie roles', 'PHPUnit'];
  const cw = (9 - 6 * 0.12) / chips.length;
  chips.forEach((c, i) => box(s, 0.5 + i * (cw + 0.12), 4.4, cw, 0.42, c, { size: 12, line: K, lineW: 0.75 }));
}

section = 'Design';
{
  const s = slide({ title: 'Methodology', sub: 'Iterative-incremental development, one module at a time', notes: 'Each module went through all six stages before the next one started.' });
  const st = [['Requirement analysis', 'stakeholder needs, role matrix'], ['Design', 'ERD, wireframes, design system'], ['Implementation', 'Laravel and Vue, module by module'],
    ['Testing', 'PHPUnit feature tests, manual QA'], ['Hardening', 'tenant scoping, headers, limits'], ['Deployment', 'build, migrate, seed']];
  const cx = i => 1.2 + i * 1.52;
  LN(s, cx(0), 1.92, cx(5), 1.92, { color: G4, width: 2 });
  st.forEach(([t, b], i) => {
    num(s, cx(i) - 0.36, 1.56, 0.72, i + 1, { size: 18 });
    T(s, cx(i) - 0.72, 2.45, 1.44, 0.5, t, { size: 13.5, bold: true, align: 'center', valign: 'top', margin: 0 });
    T(s, cx(i) - 0.72, 2.95, 1.44, 0.7, b, { size: 11.5, color: G1, align: 'center', margin: 0 });
  });
  R(s, 0.5, 3.95, 9, 0.95, { fill: L, line: G5, lineW: 0.75 });
  T(s, 0.75, 3.95, 8.5, 0.95, '**Module order:** attendance → leave → tasks → KPI and performance → payroll → recruitment. After each module the cycle was repeated with design changes, new tests and a security review.', { size: 13.5, valign: 'middle', margin: 0 });
}
{
  const s = slide({ title: 'System Architecture', sub: 'Three tiers inside one Laravel application', notes: 'Explain the three tiers from top to bottom. The WebSocket bridge is the only extra process.' });
  IMG(s, 'dia/architecture.png', 0.5, 1.3, 5.9, 3.75, { gray: true, border: G5 });
  [['Presentation tier', 'Vue 3 pages rendered through Inertia.js and styled with Tailwind CSS.'],
   ['Application tier', 'Laravel 12: middleware pipeline, 20 controllers, domain services and 22 models.'],
   ['Data and device tier', 'MySQL or MariaDB, a private file disk and a WebSocket bridge for terminals.']].forEach(([t, b], i) => {
    const y = 1.35 + i * 1.25;
    num(s, 6.7, y, 0.36, i + 1, { size: 11 });
    T(s, 7.2, y - 0.02, 2.3, 0.4, t, { size: 14, bold: true, valign: 'middle', margin: 0 });
    T(s, 7.2, y + 0.4, 2.3, 0.8, b, { size: 12, color: D2, margin: 0 });
  });
}
{
  const s = slide({ title: 'Multi-Tenancy Design', sub: 'Shared database with row-level isolation by company_id', notes: 'The key idea: every query goes through one tenant-resolution rule, so a user can never reach another company’s rows.' });
  [['Super Admin', 'picks a company (session)'], ['Company Admin', 'company_id = 1'], ['Employee', 'company_id = 1']].forEach(([t, b], i) => {
    const y = 1.4 + i * 0.82;
    R(s, 0.5, y, 2.1, 0.64, { fill: WH, line: K, lineW: 1 });
    T(s, 0.6, y + 0.04, 1.9, 0.3, t, { size: 13, bold: true, align: 'center', margin: 0 });
    T(s, 0.6, y + 0.32, 1.9, 0.28, b, { size: 11, color: G1, align: 'center', margin: 0 });
    ARR(s, 2.62, y + 0.32, 3.03, y + 0.32, { color: K });
  });
  R(s, 3.05, 1.4, 2.3, 2.28, { fill: K });
  T(s, 3.2, 1.55, 2.0, 0.35, 'Tenant resolution', { size: 15, bold: true, color: WH, align: 'center', margin: 0 });
  T(s, 3.2, 2.0, 2.0, 1.55, 'One rule in every controller:\n\ncompanyId = Super Admin\n? active company in session\n: user.company_id', { size: 11.5, color: G5, align: 'center', margin: 0 });
  ARR(s, 5.37, 2.54, 5.73, 2.54, { color: K });
  R(s, 5.75, 2.14, 1.6, 0.8, { fill: L, line: G4, lineW: 0.75 });
  T(s, 5.8, 2.14, 1.5, 0.8, '**Scoped query**\nwhere company_id = ?', { size: 11.5, align: 'center', valign: 'middle', margin: 0 });
  [['Company 1: Grow Wave', true], ['Company 2', false], ['Company 3', false]].forEach(([t, on], i) => {
    const y = 1.4 + i * 0.82;
    R(s, 7.75, y, 1.75, 0.64, { fill: on ? WH : L, line: on ? K : G4, lineW: on ? 1.5 : 0.75 });
    T(s, 7.8, y, 1.65, 0.64, t, { size: 12, bold: on, color: on ? K : G2, align: 'center', valign: 'middle', margin: 0 });
  });
  ARR(s, 7.37, 2.4, 7.73, 1.75, { color: K });
  R(s, 0.5, 4.0, 9, 0.95, { fill: L, line: G5, lineW: 0.75 });
  T(s, 0.75, 4.0, 8.5, 0.95, '**Guarantees:** another company’s record returns 404; IDs in forms are validated against the same company; documents are streamed only after an ownership check. All three are covered by automated tests.', { size: 13, valign: 'middle', margin: 0 });
}
{
  const s = slide({ title: 'Database Design (ER Diagram)', sub: 'Main entities around the tenant table', notes: 'companies is the tenant table. Every other table carries company_id, so deleting a company removes its data through cascading keys.' });
  const left = [['users', 'company_id, shift_id (FK)\nemp_id, name, email, salary'], ['departments', 'company_id (FK), parent_id\nname'],
    ['positions', 'company_id (FK)\ntitle, questions (JSON)'], ['shifts', 'company_id (FK)\nin_time, out_time, grace_minutes']];
  const right = [['attendances', 'company_id, user_id (FK)\ndate, check_in, check_out, status'], ['leaves', 'company_id, user_id (FK)\nleave_type, start_date, end_date'],
    ['tasks', 'company_id, assigned_to (FK)\ndue_date, status, rating'], ['candidates', 'company_id (FK)\nposition, status, documents']];
  const ent = (x, y, w, name, body, h = 0.84) => {
    R(s, x, y, w, h, { fill: WH, line: K, lineW: 1 });
    R(s, x, y, w, 0.28, { fill: K });
    T(s, x + 0.08, y, w - 0.16, 0.28, name, { size: 11.5, bold: true, color: WH, valign: 'middle', margin: 0 });
    T(s, x + 0.08, y + 0.32, w - 0.16, h - 0.36, body, { size: 10.5, color: D2, margin: 0 });
  };
  const cX = 3.95, cW = 2.1, cY = 2.3, cH = 1.4;
  [left, right].forEach((col, side) => col.forEach(([n, b], i) => {
    const x = side ? 7.15 : 0.5, y = 1.3 + i * 0.95;
    ent(x, y, 2.35, n, b);
    const ex = side ? x : x + 2.35, cx = side ? cX + cW : cX, cy = cY + 0.2 + i * 0.33;
    LN(s, ex, y + 0.42, cx, cy, { color: G1, width: 1 });
  }));
  ent(cX, cY, cW, 'companies', 'id (PK)\nname, email, phone\ndomain, status', cH);
  T(s, 3.55, 3.95, 2.9, 1.0, '35 tables in total\n22 domain tables, 39 foreign keys\nEvery line is N : 1 through company_id', { size: 11.5, color: G1, align: 'center', margin: 0 });
  T(s, 3.55, 1.35, 2.9, 0.5, 'PK primary key  ·  FK foreign key', { size: 10.5, color: G2, align: 'center', margin: 0 });
}
{
  const s = slide({ title: 'Biometric Attendance Flow', sub: 'From a finger on the terminal to an attendance record', notes: 'Walk through the flowchart. The same rules apply whether the punch comes from the WebSocket bridge or the Tipsoi cloud.' });
  box(s, 0.5, 1.4, 1.75, 0.8, 'Employee places finger or card', { fill: L, line: G4 });
  box(s, 2.6, 1.4, 1.95, 0.8, 'Bridge sends the punch with a shared secret');
  box(s, 4.9, 1.3, 2.0, 1.0, 'Device and employee known?', { shape: 'diamond', fill: L, size: 11 });
  box(s, 7.3, 1.4, 2.2, 0.8, 'Store log as unmatched for admin review', { fill: L, line: G4 });
  box(s, 4.9, 2.6, 2.0, 1.0, 'Check-in exists today?', { shape: 'diamond', fill: L, size: 11 });
  box(s, 2.6, 2.7, 1.95, 0.8, 'Create check-in; late if t > shift in + grace');
  box(s, 4.9, 3.9, 2.0, 1.0, 'Within 2 min of check-in?', { shape: 'diamond', fill: L, size: 11 });
  box(s, 7.3, 4.0, 2.2, 0.8, 'Ignore as duplicate', { fill: L, line: G4 });
  box(s, 2.6, 4.0, 1.95, 0.8, 'Set check-out and worked minutes');
  const lab = (x, y, t) => T(s, x, y, 0.4, 0.22, t, { size: 10.5, bold: true, color: G1, margin: 0 });
  ARR(s, 2.25, 1.8, 2.58, 1.8, { color: K }); ARR(s, 4.55, 1.8, 4.88, 1.8, { color: K });
  ARR(s, 6.9, 1.8, 7.28, 1.8, { color: K }); lab(6.98, 1.52, 'No');
  ARR(s, 5.9, 2.3, 5.9, 2.58, { color: K }); lab(5.98, 2.3, 'Yes');
  ARR(s, 4.9, 3.1, 4.57, 3.1, { color: K }); lab(4.6, 2.82, 'No');
  ARR(s, 5.9, 3.6, 5.9, 3.88, { color: K }); lab(5.98, 3.6, 'Yes');
  ARR(s, 6.9, 4.4, 7.28, 4.4, { color: K }); lab(6.98, 4.12, 'Yes');
  ARR(s, 4.9, 4.4, 4.57, 4.4, { color: K }); lab(4.6, 4.12, 'No');
  T(s, 0.5, 2.7, 1.85, 2.1, 'Punches also arrive every minute from the Tipsoi cloud API.\n\nA punch earlier than the stored check-in replaces it.', { size: 11.5, color: G1, margin: 0, paraAfter: 0 });
}
{
  const s = slide({ title: 'Monthly Performance Score', sub: 'Four weighted factors, re-normalised over the factors that have data', notes: 'Weights are 40, 25, 15 and 20. If an employee has no reviewed task this month, the task factor is skipped instead of counted as zero.' });
  [['40', 'Tasks', 'T = 0.6 · done/due + 0.4 · on-time/done'], ['25', 'Attendance', 'A = (P + L + 0.5H − 0.5L) / W'],
   ['15', 'Daily updates', 'U = min(1, update days / W)'], ['20', 'Review rating', 'R = average rating / 5']].forEach(([w, t, f], i) => {
    const y = 1.35 + i * 0.86;
    R(s, 0.5, y, 0.72, 0.72, { fill: K });
    T(s, 0.5, y, 0.72, 0.72, w, { font: 'head', size: 20, bold: true, color: WH, align: 'center', valign: 'middle', margin: 0 });
    R(s, 1.22, y, 4.28, 0.72, { fill: L, line: G5, lineW: 0.75 });
    T(s, 1.4, y + 0.06, 4.0, 0.3, t, { size: 14, bold: true, margin: 0 });
    T(s, 1.4, y + 0.36, 4.0, 0.3, f, { font: 'head', size: 12, italic: true, color: D2, margin: 0 });
  });
  T(s, 0.5, 4.83, 5.0, 0.3, 'Example: Farhana Islam, Nov 2026, scored S ≈ 82.8 (Good)', { size: 10.5, color: G1, margin: 0 });
  R(s, 5.9, 1.35, 3.6, 1.3, { fill: K });
  T(s, 5.9, 1.45, 3.6, 0.6, 'S = 100 · Σ wₖ·fₖ / Σ wₖ', { font: 'head', size: 20, color: WH, align: 'center', valign: 'middle', margin: 0 });
  T(s, 6.0, 2.05, 3.4, 0.45, 'sum only over factors that have data this month', { size: 11, color: G5, align: 'center', margin: 0 });
  [['≥ 90', 'Excellent', K, WH], ['75 – 89', 'Good', D2, WH], ['60 – 74', 'Average', G4, K], ['< 60', 'Needs improvement', L, K]].forEach(([r, g, f, c], i) => {
    const y = 2.85 + i * 0.53;
    R(s, 5.9, y, 3.6, 0.45, { fill: f, line: i === 3 ? G4 : undefined, lineW: 0.75 });
    T(s, 6.05, y, 1.2, 0.45, r, { size: 13, bold: true, color: c, valign: 'middle', margin: 0 });
    T(s, 7.2, y, 2.15, 0.45, g, { size: 13, color: c, valign: 'middle', align: 'right', margin: 0 });
  });
}

section = 'Implementation';
[
  ['Implementation: Administration', 'Super Admin and Company Admin workspaces', ['ui/sa-dashboard.png', 'Super Admin dashboard', 'Totals across all companies; manage, edit or freeze a company.'], ['ui/ca-dashboard.png', 'Company Admin dashboard', 'Live attendance, pending leave and items that need action.'], 'Show how the Super Admin enters a company and how the Company Admin sees only that company.'],
  ['Implementation: Attendance', 'Daily attendance and biometric devices', ['ui/ca-attendance.png', 'Daily attendance', 'Check-in, check-out, status and source of every record.'], ['ui/ca-biometric.png', 'Biometric devices', 'Registered terminals, live punch log and a test simulator.'], 'Point out the late status and the source column, then the live punch log.'],
  ['Implementation: Tasks and KPI', 'Work assignment, review and KPI reporting', ['ui/ca-tasks.png', 'Task board', 'Assign tasks, then review and rate what employees submit.'], ['ui/em-kpi.png', 'Employee KPI page', 'Daily KPI report form with a monthly breakdown.'], 'Tasks and ratings feed the performance score shown earlier.'],
  ['Implementation: Recruitment and Self-Service', 'Public application funnel and the employee workspace', ['ui/apply.png', 'Public application funnel', 'Registration, IQ test, department test, documents, rules and NDA.'], ['ui/em-dashboard.png', 'Employee workspace', 'Check in and out, tasks, leave and personal KPI in one place.'], 'Candidates never log in; each step is tied to the session. Approved candidates become employees in one click.'],
].forEach(([title, sub, a, b, notes]) => {
  const s = slide({ title, sub, notes });
  shot(s, 0.5, 1.35, 4.4, 2.75, ...a);
  shot(s, 5.1, 1.35, 4.4, 2.75, ...b);
});

section = 'Evaluation';
{
  const s = slide({ title: 'Security Design', sub: 'Threats mapped to the OWASP Top 10 (2021)', notes: 'Each control is verified either by an automated test or by a configuration review, as listed in Table 6.2 of the thesis.' });
  TAB(s, 0.5, 1.35, 9, [2.6, 6.4], [
    ['Threat', 'Control in BluHRM'],
    ['Cross-tenant access', 'One tenant-resolution rule and company-scoped queries; other companies’ records return 404'],
    ['Privilege escalation', 'Role middleware on every route group (Spatie roles)'],
    ['Document disclosure', 'Files on a private disk, streamed only after an ownership check'],
    ['SQL injection and XSS', 'Eloquent bound parameters, Vue output escaping, question HTML sanitised'],
    ['Brute force and form abuse', 'Login throttling; funnel limits of 30 per minute and 5 per minute per IP'],
    ['Device spoofing', 'Shared secret on biometric endpoints; unknown devices are only logged'],
    ['Misconfiguration', 'Security headers on every response; debug mode off in production'],
  ], { size: 12.5, rowH: 0.44, boldFirst: true });
}
{
  const s = slide({ title: 'Testing and Results', sub: 'PHPUnit feature and unit tests, plus black-box tests on seeded data', notes: 'All 58 tests pass. The chart shows the real scores the system computed for one company in November 2026.' });
  [['58', 'tests passed'], ['357', 'assertions checked'], ['0', 'failures']].forEach(([n, l], i) => {
    const y = 1.35 + i * 0.98;
    R(s, 0.5, y, 3.4, 0.82, { fill: i === 0 ? K : L, line: i === 0 ? K : G5, lineW: 0.75 });
    T(s, 0.6, y, 1.25, 0.82, n, { font: 'head', size: 28, bold: true, color: i === 0 ? WH : K, align: 'center', valign: 'middle', margin: 0 });
    T(s, 1.95, y, 1.85, 0.82, l, { size: 14, color: i === 0 ? WH : D2, valign: 'middle', margin: 0 });
  });
  T(s, 0.5, 4.33, 3.4, 0.7, 'Plus 15 black-box scenarios run on a seeded database of 3 companies and 40 users.', { size: 12, color: G1, margin: 0 });
  const scores = JSON.parse(fs.readFileSync(path.join(ROOT, 'scores.json'), 'utf8')).sort((a, b) => a.total - b.total);
  add(s, { t: 'chart', x: 4.2, y: 1.3, w: 5.3, h: 3.75, title: 'Monthly performance score, Grow Wave, Nov 2026',
    labels: scores.map(r => r.name), values: scores.map(r => r.total) });
}

section = 'Closing';
{
  const s = slide({ title: 'Limitations and Future Work', notes: 'Be honest about the limits; each one has a matching item in the future work.' });
  R(s, 0.5, 1.35, 4.35, 3.6, { fill: L, line: G5, lineW: 0.75 });
  T(s, 0.75, 1.45, 3.9, 0.45, 'Limitations', { font: 'head', size: 18, bold: true, valign: 'middle', margin: 0 });
  T(s, 0.75, 1.98, 3.95, 2.9, ['Payslip pays per present day; tax and paid leave types are not modelled',
    'IQ and department tests are reviewed by HR, not marked automatically', 'All companies share one database',
    'No native mobile app or offline mode', 'Load-model service time is assumed, not yet measured'].join('\n'), { size: 13.5, bullets: true, paraAfter: 8, margin: 0 });
  R(s, 5.15, 1.35, 4.35, 3.6, { fill: WH, line: K, lineW: 1 });
  T(s, 5.4, 1.45, 3.9, 0.45, 'Future work', { font: 'head', size: 18, bold: true, valign: 'middle', margin: 0 });
  ['Complete payroll: tax, provident fund, bank export', 'Automatic test marking and candidate ranking', 'Mobile app with geofenced check-in',
    'E-mail and in-app notifications', 'Subscription billing and two-factor login'].forEach((t, i) => {
    const y = 2.0 + i * 0.57;
    num(s, 5.4, y, 0.34, i + 1, { size: 11 });
    T(s, 5.88, y - 0.04, 3.45, 0.45, t, { size: 13, valign: 'middle', margin: 0 });
  });
}
{
  const s = slide({ title: 'Conclusion', notes: 'Close with the main message: one secure, low-cost system that many small companies can share.' });
  const st = [['Record', 'biometric attendance and leave'], ['Evaluate', 'tasks, KPI and monthly score'], ['Pay', 'payslip from the real days worked'], ['Hire', 'public funnel with tests']];
  st.forEach(([t, b], i) => {
    const cx = 1.55 + i * 2.3;
    O(s, cx - 0.6, 1.35, 1.2, 1.2, { fill: K });
    T(s, cx - 0.6, 1.35, 1.2, 1.2, t, { size: 15, bold: true, color: WH, align: 'center', valign: 'middle', margin: 0 });
    T(s, cx - 1.0, 2.65, 2.0, 0.5, b, { size: 12, color: G1, align: 'center', margin: 0 });
    if (i < 3) ARR(s, cx + 0.68, 1.95, cx + 1.62, 1.95, { color: K, width: 1.5 });
  });
  R(s, 0.5, 3.35, 9, 0.85, { fill: L, line: G5, lineW: 0.75 });
  T(s, 0.75, 3.35, 8.5, 0.85, 'One secure multi-tenant system replaces registers, spreadsheets and chat groups for small companies.', { font: 'head', size: 17, bold: true, align: 'center', valign: 'middle', margin: 0 });
  [['58 / 58', 'automated tests passed'], ['3', 'companies on one deployment'], ['100%', 'open-source technology']].forEach(([n, l], i) => {
    const x = 0.5 + i * 3.0;
    T(s, x, 4.35, 3.0, 0.4, n, { font: 'head', size: 20, bold: true, align: 'center', margin: 0 });
    T(s, x, 4.72, 3.0, 0.3, l, { size: 12, color: G1, align: 'center', margin: 0 });
  });
}
{
  const s = slide({ kind: 'TITLE', notes: 'Thank the board and invite questions.' });
  T(s, 0.5, 1.55, 9, 0.9, 'Thank You', { font: 'head', size: 46, bold: true, align: 'center', valign: 'middle', margin: 0 });
  T(s, 0.5, 2.45, 9, 0.5, 'Questions?', { size: 20, italic: true, color: G1, align: 'center', margin: 0 });
  T(s, 0.5, 3.65, 9, 0.35, 'Md Abdullah  ·  Reg. No. 20502002717  ·  Session 2021–2022', { size: 13, align: 'center', margin: 0 });
  T(s, 0.5, 4.0, 9, 0.3, 'Department of Computer Science and Engineering, Dhaka City College', { size: 12, color: G1, align: 'center', margin: 0 });
}

// ---------------------------------------------------------------- shared helpers
// "**bold** text\nnext paragraph" -> [[{text, bold}]]
function paragraphs(text) {
  return String(text).split('\n').map(line => line.split(/(\*\*[^*]+\*\*)/).filter(Boolean)
    .map(seg => seg.startsWith('**') ? { text: seg.slice(2, -2), bold: true } : { text: seg }));
}
const imgCache = {};
async function prepImage(e) {
  const key = e.file + (e.gray ? ':g' : '');
  if (!imgCache[key]) {
    fs.mkdirSync(path.join(BUILD, 'img'), { recursive: true });
    const src = path.join(ROOT, 'img', e.file);
    const base = e.file.replace(/[\/.]/g, '_');
    let out, pipe = sharp(src);
    if (e.gray) { out = path.join(BUILD, 'img', base + '_g.png'); pipe = pipe.grayscale().resize({ width: 2400, withoutEnlargement: true }).png(); }
    else { out = path.join(BUILD, 'img', base + '.jpg'); pipe = pipe.resize({ width: 1800, withoutEnlargement: true }).flatten({ background: '#ffffff' }).jpeg({ quality: 85 }); }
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
      { placeholder: { options: { name: 'title', type: 'title', x: 0.5, y: 0.28, w: 9, h: 0.6, fontFace: FONT.head, fontSize: 28, bold: true, color: K, valign: 'middle', margin: 0 }, text: '' } },
      { placeholder: { options: { name: 'sub', type: 'body', x: 0.5, y: 0.86, w: 9, h: 0.32, fontFace: FONT.body, fontSize: 13, italic: true, color: G1, valign: 'top', margin: 0 }, text: '' } },
      { text: { text: 'BluHRM  |  SaaS-Based Human Resource Management System  |  Dhaka City College', options: { x: 0.5, y: 5.2, w: 7.5, h: 0.28, fontFace: FONT.body, fontSize: 9, color: G2, margin: 0, valign: 'middle' } } },
    ],
    slideNumber: { x: 8.9, y: 5.2, w: 0.6, h: 0.28, fontFace: FONT.body, fontSize: 9, color: G2, align: 'right', margin: 0 },
  });

  let lastSection = null, n = 0;
  for (const s of S) {
    n++;
    if (s.section !== lastSection) { pres.addSection({ title: s.section }); lastSection = s.section; }
    const sl = pres.addSlide({ masterName: s.kind || 'CONTENT', sectionTitle: s.section });
    if (!s.kind) {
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
        sl.addImage({ path: f.out, x: f.x, y: f.y, w: f.w, h: f.h, altText: path.basename(e.file, '.png').replace(/-/g, ' '), objectName: name });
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
          chartColors: [D2], barGapWidthPct: 45,
          showTitle: true, title: e.title, titleFontSize: 12, titleColor: K, titleFontFace: '+mn-lt',
          showValue: true, dataLabelPosition: 'outEnd', dataLabelFontSize: 9, dataLabelColor: K, dataLabelFontFace: '+mn-lt', dataLabelFormatCode: '0.0',
          catAxisLabelFontSize: 9, catAxisLabelColor: D2, catAxisLabelFontFace: '+mn-lt',
          valAxisMinVal: 0, valAxisMaxVal: 100, valAxisMajorUnit: 20, valAxisLabelFontSize: 9, valAxisLabelColor: G1, valAxisLabelFontFace: '+mn-lt',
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
      parts.push(`<div class="tx" style="left:${px(0.5)};top:${px(0.28)};width:${px(9)};height:${px(0.6)};justify-content:center;font:bold 28pt Cambria">${esc(s.title)}</div>`);
      if (s.sub) parts.push(`<div class="tx" style="left:${px(0.5)};top:${px(0.86)};width:${px(9)};height:${px(0.32)};font:italic 13pt Calibri;color:#${G1}">${esc(s.sub)}</div>`);
      parts.push(`<div class="tx" style="left:${px(0.5)};top:${px(5.2)};width:${px(7.5)};height:${px(0.28)};justify-content:center;font:9pt Calibri;color:#${G2}">BluHRM  |  SaaS-Based Human Resource Management System  |  Dhaka City College</div>`);
      parts.push(`<div class="tx" style="left:${px(8.9)};top:${px(5.2)};width:${px(0.6)};height:${px(0.28)};justify-content:center;text-align:right;font:9pt Calibri;color:#${G2}">${n}</div>`);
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
        const top = e.y + 0.4, lab = 1.15, plotW = e.w - lab - 0.45, rowH = (e.h - 0.7) / e.labels.length;
        parts.push(`<div class="tx" style="left:${px(e.x)};top:${px(e.y)};width:${px(e.w)};height:${px(0.35)};justify-content:center;text-align:center;font:12pt Calibri">${esc(e.title)}</div>`);
        [...e.labels].reverse().forEach((l, i) => {
          const v = [...e.values].reverse()[i], y = top + i * rowH;
          parts.push(`<div class="tx" style="left:${px(e.x)};top:${px(y)};width:${px(lab - 0.05)};height:${px(rowH)};justify-content:center;text-align:right;font:9pt Calibri;color:#${D2}">${esc(l)}</div>`);
          parts.push(`<div style="position:absolute;left:${px(e.x + lab)};top:${px(y + rowH * 0.15)};width:${px(plotW * v / 100)};height:${px(rowH * 0.7)};background:#${D2}"></div>`);
          parts.push(`<div class="tx" style="left:${px(e.x + lab + plotW * v / 100 + 0.04)};top:${px(y)};width:${px(0.5)};height:${px(rowH)};justify-content:center;font:9pt Calibri">${v.toFixed(1)}</div>`);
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
  }).filter(o => o.over > 1 || o.wide > 1));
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
