const puppeteer = require('puppeteer-core');
const path = require('path');
const fs = require('fs');
const BASE = 'http://127.0.0.1:8000';
const OUT = path.join(__dirname, 'img', 'ui');
fs.mkdirSync(OUT, { recursive: true });
const wait = ms => new Promise(r => setTimeout(r, ms));

async function login(page, email, pw) {
  await page.goto(BASE + '/login', { waitUntil: 'networkidle2' });
  await page.type('#email', email);
  await page.type('#password', pw);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), page.click('button[type=submit]')]);
}
async function shot(page, url, name, opts = {}) {
  await page.goto(BASE + url, { waitUntil: 'networkidle2', timeout: 30000 }).catch(() => {});
  await wait(opts.delay || 900);
  if (opts.before) await opts.before(page);
  await page.screenshot({ path: path.join(OUT, name + '.png'), fullPage: !!opts.full });
  console.log('ok', name);
}

(async () => {
  const browser = await puppeteer.launch({
    executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe',
    headless: true,
    defaultViewport: { width: 1440, height: 900, deviceScaleFactor: 1.5 },
  });

  // Public pages
  let ctx = await browser.createBrowserContext();
  let page = await ctx.newPage();
  await shot(page, '/login', 'login');
  await shot(page, '/apply/grow-wave', 'apply');
  await ctx.close();

  // Super admin
  ctx = await browser.createBrowserContext();
  page = await ctx.newPage();
  await login(page, process.env.ADMIN_EMAIL, process.env.ADMIN_PASSWORD);
  await shot(page, '/dashboard', 'sa-dashboard');
  await shot(page, '/companies', 'sa-companies');
  await shot(page, '/companies/create', 'sa-company-create');
  await shot(page, '/system-settings', 'sa-settings');
  await page.goto(BASE + '/companies/1/manage', { waitUntil: 'networkidle2' });
  await shot(page, '/dashboard', 'ca-dashboard');
  await shot(page, '/employees', 'ca-employees');
  await shot(page, '/employees/create', 'ca-employee-create');
  await shot(page, '/employees/5', 'ca-employee-profile');
  await shot(page, '/departments', 'ca-departments');
  await shot(page, '/positions', 'ca-positions');
  await shot(page, '/shifts', 'ca-shifts');
  await shot(page, '/company/attendance/today', 'ca-attendance');
  await shot(page, '/biometric', 'ca-biometric');
  await shot(page, '/leaves', 'ca-leaves');
  await shot(page, '/tasks', 'ca-tasks');
  await shot(page, '/performance', 'ca-performance');
  await shot(page, '/kpi', 'ca-kpi');
  await shot(page, '/kpi/settings', 'ca-kpi-settings');
  await shot(page, '/applications', 'ca-applications');
  await shot(page, '/email-templates', 'ca-email-templates');
  await ctx.close();

  // Employee
  ctx = await browser.createBrowserContext();
  page = await ctx.newPage();
  await login(page, process.env.EMPLOYEE_EMAIL, process.env.EMPLOYEE_PASSWORD);
  await shot(page, '/dashboard', 'em-dashboard');
  await shot(page, '/my-tasks', 'em-tasks');
  await shot(page, '/my-attendance', 'em-attendance');
  await shot(page, '/my-kpi', 'em-kpi');
  await shot(page, '/leaves', 'em-leaves');
  await shot(page, '/profile', 'em-profile');
  await ctx.close();

  await browser.close();
})().catch(e => { console.error(e); process.exit(1); });
