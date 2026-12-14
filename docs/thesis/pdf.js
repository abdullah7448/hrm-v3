// Builds BluHRM_Thesis.pdf from the same content descriptors as gen.js,
// using HTML + CSS paged media (Paged.js) rendered by headless Chrome.
const fs = require('fs');
const path = require('path');
const sharp = require('sharp');
const puppeteer = require('puppeteer-core');
const content = require('./content');

const BUILD = path.join(__dirname, 'build');
fs.mkdirSync(path.join(BUILD, 'img'), { recursive: true });
const CHROME = process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';

// ---------- numbering (same rules as gen.js) ----------
const figs = {}, tabs = {}, eqs = {};
content.chapters.forEach((ch, ci) => {
  let f = 0, t = 0, e = 0;
  ch.blocks.forEach(b => {
    if (b[0] === 'fig') figs[b[1]] = `${ci + 1}.${++f}`;
    if (b[0] === 'tab') tabs[b[1]] = `${ci + 1}.${++t}`;
    if (b[0] === 'eq') eqs[b[2]] = `${ci + 1}.${++e}`;
  });
});
content.back.forEach((ex, xi) => {
  if (!ex.blocks) return;
  const L = String.fromCharCode(64 + xi); let f = 0, t = 0;
  ex.blocks.forEach(b => { if (b[0] === 'fig') figs[b[1]] = `${L}.${++f}`; if (b[0] === 'tab') tabs[b[1]] = `${L}.${++t}`; });
});

const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const refs = s => s
  .replace(/\{fig:([\w-]+)\}/g, (_, k) => `<a href="#fig-${k}">Figure ${figs[k]}</a>`)
  .replace(/\{tab:([\w-]+)\}/g, (_, k) => `<a href="#tab-${k}">Table ${tabs[k]}</a>`)
  .replace(/\{eq:([\w-]+)\}/g, (_, k) => `Equation (${eqs[k]})`);
const inline = s => refs(esc(s))
  .replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>')
  .replace(/`([^`]+)`/g, '<code>$1</code>')
  .replace(/\*([^*]+)\*/g, '<i>$1</i>');

let headCount = 0;
const toc = [], lof = [], lot = [];
async function imgSrc(file) {
  const src = path.join(__dirname, 'img', file);
  if (file.startsWith('ui/')) {
    const out = path.join(BUILD, 'img', file.replace('/', '-').replace('.png', '.jpg'));
    if (!fs.existsSync(out) || fs.statSync(out).mtimeMs < fs.statSync(src).mtimeMs) {
      await sharp(src).flatten({ background: '#fff' }).resize(1600).jpeg({ quality: 82 }).toFile(out);
    }
    return 'file:///' + out.replace(/\\/g, '/');
  }
  return 'file:///' + src.replace(/\\/g, '/');
}

async function render(blocks, level) {
  let h = '';
  for (const b of blocks) {
    switch (b[0]) {
      case 'h2': { const id = 'h' + (++headCount); toc.push([2, b[1], id]); h += `<h2 id="${id}">${esc(b[1])}</h2>`; break; }
      case 'h3': { const id = 'h' + (++headCount); toc.push([3, b[1], id]); h += `<h3 id="${id}">${esc(b[1])}</h3>`; break; }
      case 'p': h += `<p>${inline(b[1])}</p>`; break;
      case 'ul': h += `<ul>${b[1].map(i => `<li>${inline(i)}</li>`).join('')}</ul>`; break;
      case 'ol': h += `<ol>${b[1].map(i => `<li>${inline(i)}</li>`).join('')}</ol>`; break;
      case 'fig': {
        const [, key, file, cap, w] = b; lof.push([figs[key], cap, 'fig-' + key]);
        const width = Math.min(w || 6, 5.7);
        h += `<figure id="fig-${key}"><img src="${await imgSrc(file)}" style="width:${width}in"><figcaption><b>Figure ${figs[key]}:</b> ${inline(cap)}</figcaption></figure>`;
        break;
      }
      case 'tab': {
        const [, key, cap, head, rows, widths, o = {}] = b;
        const tot = widths.reduce((a, c) => a + c, 0);
        if (tabs[key]) lot.push([tabs[key], cap, 'tab-' + key]);
        h += `<div class="tbl" id="tab-${key}">` + (tabs[key] ? `<div class="tcap"><b>Table ${tabs[key]}:</b> ${inline(cap)}</div>` : '') +
          `<table class="${o.size && o.size < 20 ? 'small' : ''}"><colgroup>${widths.map(w => `<col style="width:${(w / tot * 100).toFixed(1)}%">`).join('')}</colgroup>` +
          `<thead><tr>${head.map(c => `<th>${inline(c)}</th>`).join('')}</tr></thead><tbody>` +
          rows.map(r => `<tr>${r.map(c => `<td>${String(c).split('\n').map(inline).join('<br>')}</td>`).join('')}</tr>`).join('') + '</tbody></table></div>';
        break;
      }
      case 'eq': h += `<div class="eq"><span class="eqt">${esc(b[1])}</span><span class="eqn">(${eqs[b[2]]})</span></div>`; break;
      case 'note': h += `<p class="note"><b>${esc(b[1])}.</b> ${inline(b[2])}</p>`; break;
      case 'code': h += `<pre>${b[1].map(esc).join('\n')}</pre>`; break;
      case 'pb': h += '<div class="pb"></div>'; break;
      default: throw new Error(b[0]);
    }
  }
  return h;
}

(async () => {
  const M = content.meta;
  let body = '';
  // Cover
  body += `<section class="cover">
    <div class="c-uni">${esc(M.university.toUpperCase())}</div>
    <div class="c-col">${esc(M.college)}</div>
    <div class="c-on">A Project Thesis on</div>
    <div class="c-title">${esc(M.title.toUpperCase())}</div>
    <div class="c-sub">${esc(M.subtitle)}</div>
    <div class="c-lbl">Submitted by</div><div class="c-name">${esc(M.author)}</div>
    <div>Registration No.: ${esc(M.reg)}</div><div>Session: ${esc(M.session)}</div>
    <div class="c-lbl">Supervised by</div><div class="c-name">${esc(M.supervisor)}</div><div>${esc(M.supervisorTitle)}</div>
    <div class="c-req">A thesis submitted in partial fulfilment of the requirements for the degree of</div>
    <div class="c-deg">${esc(M.degree)}</div>
    <div class="c-dept">${esc(M.dept)}<br>${esc(M.college)}<br>${esc(M.date)}</div>
  </section>`;

  // Front matter
  let front = '';
  for (const sec of content.front) {
    const id = 'h' + (++headCount); toc.push([0, sec.title, id]);
    front += `<section class="fm"><h1 class="fmt" id="${id}">${esc(sec.title)}</h1>${await render(sec.blocks)}`;
    if (sec.signatures) front += sec.signatures.map(sg => `<div class="sig"><div class="sigline"></div>${sg.map((l, i) => i ? `<div>${esc(l)}</div>` : `<div><b>${esc(l)}</b></div>`).join('')}</div>`).join('');
    front += '</section>';
  }
  const abbrId = 'h' + (++headCount); toc.push([0, 'List of Abbreviations', abbrId]);
  const abbr = `<section class="fm"><h1 class="fmt" id="${abbrId}">List of Abbreviations</h1>${await render([['tab', 'abbr', '', ['Abbreviation', 'Meaning'], content.abbreviations, [1, 3]]])}</section>`;

  // Chapters
  let chapters = '';
  for (const [i, ch] of content.chapters.entries()) {
    const id = 'h' + (++headCount); toc.push([1, `${i + 1}. ${ch.title}`, id]);
    chapters += `<section class="chapter${i === 0 ? ' first' : ''}"><div class="runhead">Chapter ${i + 1}: ${esc(ch.title)}</div>
      <div class="chno">CHAPTER ${i + 1}</div><h1 class="cht" id="${id}">${esc(ch.title.toUpperCase())}</h1>${await render(ch.blocks)}</section>`;
  }
  for (const ex of content.back) {
    const id = 'h' + (++headCount); toc.push([1, ex.title, id]);
    chapters += `<section class="chapter"><div class="runhead">${esc(ex.title)}</div><h1 class="cht" id="${id}">${esc(ex.title.toUpperCase())}</h1>` +
      (ex.refs ? `<ol class="refs">${ex.refs.map(r => `<li>${inline(r)}</li>`).join('')}</ol>` : await render(ex.blocks)) + '</section>';
  }

  const tocItem = (lvl, text, id) => `<li class="l${lvl}"><a href="#${id}"><span class="t">${esc(text)}</span><span class="pg"></span></a></li>`;
  const lists = `
    <section class="fm"><h1 class="fmt">Table of Contents</h1><ul class="toc">${toc.map(([l, t, id]) => tocItem(l, t, id)).join('')}</ul></section>
    <section class="fm"><h1 class="fmt">List of Figures</h1><ul class="toc">${lof.map(([n, c, id]) => tocItem('f', `Figure ${n}: ${c.replace(/[*`]/g, '')}`, id)).join('')}</ul></section>
    <section class="fm"><h1 class="fmt">List of Tables</h1><ul class="toc">${lot.map(([n, c, id]) => tocItem('f', `Table ${n}: ${c.replace(/[*`]/g, '')}`, id)).join('')}</ul></section>`;

  // Order: cover, declaration.. abstract, TOC, LoF, LoT, abbreviations, chapters
  const html = `<!doctype html><html><head><meta charset="utf-8"><title>${esc(M.title)}</title>
<style>${fs.readFileSync(path.join(__dirname, 'thesis.css'), 'utf8').replace('__SHORT__', M.short.replace(/"/g, '\\"'))}</style>
<script>window.PagedConfig = { auto: true, after: () => { window.__done = true; } };</script>
<script src="${'file:///' + path.join(__dirname, 'node_modules/pagedjs/dist/paged.polyfill.js').replace(/\\/g, '/')}"></script>
</head><body>${body}${front}${lists}${abbr}${chapters}</body></html>`;
  const htmlFile = path.join(BUILD, 'thesis.html');
  fs.writeFileSync(htmlFile, html);

  const browser = await puppeteer.launch({ executablePath: CHROME, headless: true, args: ['--allow-file-access-from-files'] });
  const page = await browser.newPage();
  page.on('pageerror', e => console.error('pageerror', e.message));
  await page.goto('file:///' + htmlFile.replace(/\\/g, '/'), { timeout: 300000 });
  await page.waitForFunction('window.__done === true', { timeout: 300000 });
  // Chrome scopes Paged.js's page-counter reset to the single page it sits on, so the
  // arabic footer would restart at 1 only on the first chapter page. Write the numbers
  // explicitly, counting from that reset (the TOC already uses the same calculation).
  await page.evaluate(() => {
    const css = [];
    let n = null;
    document.querySelectorAll('.pagedjs_page').forEach(pg => {
      const reset = getComputedStyle(pg).counterReset;
      const m = /page\s+(-?\d+)/.exec(reset || '');
      if (m) n = parseInt(m[1], 10); else if (n !== null) n += 1;
      if (n !== null && pg.classList.contains('pagedjs_main_page')) {
        css.push(`.pagedjs_page[data-page-number="${pg.dataset.pageNumber}"] .pagedjs_margin-bottom-center > .pagedjs_margin-content::after { content: "${n}" !important; }`);
      }
    });
    const s = document.createElement('style');
    s.textContent = css.join('\n');
    document.head.appendChild(s);
  });
  const pages = await page.$$eval('.pagedjs_page', p => p.length);
  const out = path.join(__dirname, 'BluHRM_Thesis.pdf');
  await page.pdf({ path: out, preferCSSPageSize: true, printBackground: true, timeout: 300000 });
  console.log('wrote', out, 'pages', pages, (fs.statSync(out).size / 1048576).toFixed(1) + ' MB');

  // Optional page previews: node pdf.js --preview 1,5,9
  const pi = process.argv.indexOf('--preview');
  if (pi > 0) {
    const want = process.argv[pi + 1] === 'all' ? Array.from({ length: pages }, (_, i) => i + 1) : process.argv[pi + 1].split(',').map(Number);
    fs.mkdirSync(path.join(BUILD, 'pages'), { recursive: true });
    const els = await page.$$('.pagedjs_page');
    for (const n of want) if (els[n - 1]) await els[n - 1].screenshot({ path: path.join(BUILD, 'pages', `p${String(n).padStart(3, '0')}.png`) });
  }
  await browser.close();
})().catch(e => { console.error(e); process.exit(1); });
