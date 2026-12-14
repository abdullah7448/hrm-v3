// Thesis generator: content.js (descriptors) -> BluHRM_Thesis.docx
const fs = require('fs');
const path = require('path');
const sharp = require('sharp');
const {
  Document, Packer, Paragraph, TextRun, ImageRun, Table, TableRow, TableCell, WidthType, BorderStyle,
  AlignmentType, HeadingLevel, PageBreak, Header, Footer, PageNumber, NumberFormat, TableOfContents,
  StyleLevel, ShadingType, LevelFormat, TabStopType, VerticalAlign, PageOrientation, SectionType,
} = require('docx');
const content = require('./content');
const PREVIEW = process.env.PREVIEW_FROM ? Number(process.env.PREVIEW_FROM) : 0;

const FONT = 'Times New Roman';
const BRAND = '215E51';
const CONTENT_W = 8666; // A4 width 11906 - 1800 left - 1440 right
const IMG = path.join(__dirname, 'img');

// ---------- inline markup: **bold**, *italic*, `code` ----------
function runs(text, base = {}) {
  const out = [];
  const re = /(\*\*[^*]+\*\*|\*[^*]+\*|`[^`]+`)/g;
  let last = 0, m;
  while ((m = re.exec(text))) {
    if (m.index > last) out.push(new TextRun({ text: text.slice(last, m.index), ...base }));
    const t = m[0];
    if (t.startsWith('**')) out.push(new TextRun({ text: t.slice(2, -2), bold: true, ...base }));
    else if (t.startsWith('`')) out.push(new TextRun({ text: t.slice(1, -1), font: 'Consolas', size: (base.size || 24) - 3, ...base, ...{ font: 'Consolas' } }));
    else out.push(new TextRun({ text: t.slice(1, -1), italics: true, ...base }));
    last = m.index + t.length;
  }
  if (last < text.length) out.push(new TextRun({ text: text.slice(last), ...base }));
  return out;
}

// ---------- numbering pass ----------
const figs = {}, tabs = {}, eqs = {};
const figList = [], tabList = [];
content.chapters.forEach((ch, ci) => {
  let f = 0, t = 0, e = 0;
  ch.blocks.forEach(b => {
    if (b[0] === 'fig') { f++; figs[b[1]] = `${ci + 1}.${f}`; }
    if (b[0] === 'tab') { t++; tabs[b[1]] = `${ci + 1}.${t}`; }
    if (b[0] === 'eq') { e++; eqs[b[2]] = `${ci + 1}.${e}`; }
  });
});
content.back.forEach((ex, xi) => {
  if (!ex.blocks) return;
  const L = String.fromCharCode(64 + xi); let f = 0, t = 0;
  ex.blocks.forEach(b => { if (b[0] === 'fig') { f++; figs[b[1]] = L + '.' + f; } if (b[0] === 'tab') { t++; tabs[b[1]] = L + '.' + t; } });
});
const refs = s => s
  .replace(/\{fig:([\w-]+)\}/g, (_, k) => { if (!figs[k]) throw new Error('fig ' + k); return 'Figure ' + figs[k]; })
  .replace(/\{tab:([\w-]+)\}/g, (_, k) => { if (!tabs[k]) throw new Error('tab ' + k); return 'Table ' + tabs[k]; })
  .replace(/\{eq:([\w-]+)\}/g, (_, k) => { if (!eqs[k]) throw new Error('eq ' + k); return 'Equation (' + eqs[k] + ')'; });

// ---------- block renderers ----------
let listInstance = 0;
const border = { style: BorderStyle.SINGLE, size: 4, color: 'B9C4C1' };
const cellBorders = { top: border, bottom: border, left: border, right: border };

function para(text, o = {}) {
  return new Paragraph({ children: runs(refs(text), o.run || {}), alignment: o.align || AlignmentType.JUSTIFIED, style: o.style, spacing: o.spacing, keepNext: o.keepNext, indent: o.indent });
}
function list(items, ordered) {
  listInstance++;
  return items.map(it => new Paragraph({
    children: runs(refs(it)), alignment: AlignmentType.JUSTIFIED,
    numbering: { reference: ordered ? 'nums' : 'bullets', level: 0, instance: listInstance },
    spacing: { after: 60, line: 320 },
  }));
}
function table(key, caption, headers, rows, widths, o = {}) {
  const total = widths.reduce((a, b) => a + b, 0);
  const W = widths.map(w => Math.round(w / total * CONTENT_W));
  W[W.length - 1] = CONTENT_W - W.slice(0, -1).reduce((a, b) => a + b, 0);
  const cell = (txt, i, head, shade) => new TableCell({
    borders: cellBorders, width: { size: W[i], type: WidthType.DXA }, verticalAlign: VerticalAlign.CENTER,
    shading: head ? { fill: BRAND, type: ShadingType.CLEAR, color: 'auto' } : (shade ? { fill: 'F2F7F5', type: ShadingType.CLEAR, color: 'auto' } : undefined),
    margins: { top: 60, bottom: 60, left: 100, right: 100 },
    children: String(txt).split('\n').map(line => new Paragraph({
      children: runs(refs(line), { size: o.size || 20, color: head ? 'FFFFFF' : undefined, bold: head ? true : undefined }),
      spacing: { after: 0, line: 260 }, alignment: AlignmentType.LEFT,
    })),
  });
  const tbl = new Table({
      width: { size: CONTENT_W, type: WidthType.DXA }, columnWidths: W,
      rows: [new TableRow({ tableHeader: true, children: headers.map((h, i) => cell(h, i, true)) }),
        ...rows.map((r, ri) => new TableRow({ cantSplit: true, children: r.map((c, i) => cell(c, i, false, ri % 2 === 1)) }))],
    });
  if (!tabs[key]) return [tbl, new Paragraph({ children: [], spacing: { after: 120 } })];
  tabList.push([tabs[key], caption]);
  return [
    new Paragraph({ style: 'TableCaption', children: [new TextRun({ text: `Table ${tabs[key]}: `, bold: true }), ...runs(caption)], keepNext: true }),
    tbl,
    new Paragraph({ children: [], spacing: { after: 120 } }),
  ];
}
const imgMeta = {};
function figure(key, file, caption, widthIn = 6.0) {
  const { width, height, buf, type } = imgMeta[file];
  const w = Math.round(widthIn * 96), h = Math.round(w * height / width);
  figList.push([figs[key], caption]);
  return [
    new Paragraph({
      alignment: AlignmentType.CENTER, keepNext: true, spacing: { before: 120, after: 60 },
      children: [new ImageRun({ type, data: buf, transformation: { width: w, height: h }, altText: { title: caption, description: caption, name: key } })],
    }),
    new Paragraph({ style: 'FigureCaption', children: [new TextRun({ text: `Figure ${figs[key]}: `, bold: true }), ...runs(caption)] }),
  ];
}
function equation(text, key) {
  return new Paragraph({
    tabStops: [{ type: TabStopType.CENTER, position: CONTENT_W / 2 }, { type: TabStopType.RIGHT, position: CONTENT_W }],
    spacing: { before: 120, after: 120 },
    children: [new TextRun({ text: '\t' }), new TextRun({ text, font: 'Cambria Math', italics: false, size: 24 }), new TextRun({ text: `\t(${eqs[key]})` })],
  });
}
function note(title, text) {
  return new Table({
    width: { size: CONTENT_W, type: WidthType.DXA }, columnWidths: [CONTENT_W],
    rows: [new TableRow({ children: [new TableCell({
      width: { size: CONTENT_W, type: WidthType.DXA },
      borders: { top: { style: BorderStyle.NONE, size: 0, color: 'FFFFFF' }, bottom: { style: BorderStyle.NONE, size: 0, color: 'FFFFFF' }, right: { style: BorderStyle.NONE, size: 0, color: 'FFFFFF' }, left: { style: BorderStyle.SINGLE, size: 24, color: '267462' } },
      shading: { fill: 'F0F9F6', type: ShadingType.CLEAR, color: 'auto' },
      margins: { top: 100, bottom: 100, left: 180, right: 140 },
      children: [new Paragraph({ children: [new TextRun({ text: title, bold: true, color: BRAND, size: 22 })], spacing: { after: 40 } }),
        new Paragraph({ children: runs(refs(text), { size: 22 }), spacing: { after: 0, line: 300 }, alignment: AlignmentType.JUSTIFIED })],
    })] })],
  });
}
function code(lines) {
  return new Table({
    width: { size: CONTENT_W, type: WidthType.DXA }, columnWidths: [CONTENT_W],
    rows: [new TableRow({ children: [new TableCell({
      width: { size: CONTENT_W, type: WidthType.DXA }, borders: cellBorders,
      shading: { fill: 'F7F6F4', type: ShadingType.CLEAR, color: 'auto' }, margins: { top: 80, bottom: 80, left: 160, right: 120 },
      children: lines.map(l => new Paragraph({ children: [new TextRun({ text: l || ' ', font: 'Consolas', size: 18 })], spacing: { after: 0, line: 250 } })),
    })] })],
  });
}

function render(blocks) {
  const out = [];
  for (const b of blocks) {
    switch (b[0]) {
      case 'h2': out.push(new Paragraph({ heading: HeadingLevel.HEADING_2, children: [new TextRun(b[1])] })); break;
      case 'h3': out.push(new Paragraph({ heading: HeadingLevel.HEADING_3, children: [new TextRun(b[1])] })); break;
      case 'p': out.push(para(b[1])); break;
      case 'ul': out.push(...list(b[1], false)); break;
      case 'ol': out.push(...list(b[1], true)); break;
      case 'fig': out.push(...figure(b[1], b[2], b[3], b[4])); break;
      case 'tab': out.push(...table(b[1], b[2], b[3], b[4], b[5], b[6] || {})); break;
      case 'eq': out.push(equation(b[1], b[2])); break;
      case 'note': out.push(note(b[1], b[2]), new Paragraph({ children: [], spacing: { after: 80 } })); break;
      case 'code': out.push(code(b[1]), new Paragraph({ children: [], spacing: { after: 80 } })); break;
      case 'pb': out.push(new Paragraph({ children: [new PageBreak()] })); break;
      default: throw new Error('unknown block ' + b[0]);
    }
  }
  return out;
}

// ---------- page furniture ----------
function header(label) {
  return new Header({ children: [new Paragraph({
    alignment: AlignmentType.RIGHT, border: { bottom: { style: BorderStyle.SINGLE, size: 4, color: '9AA7A3', space: 4 } },
    children: [new TextRun({ text: label, italics: true, size: 18, color: '5F5B55' })],
  })] });
}
function footer() {
  return new Footer({ children: [new Paragraph({ alignment: AlignmentType.CENTER, children: [new TextRun({ children: [PageNumber.CURRENT], size: 20 })] })] });
}
const PAGE = { size: { width: 11906, height: 16838 }, margin: { top: 1440, bottom: 1300, left: 1800, right: 1440, header: 700, footer: 600 } };

function centered(text, size, o = {}) {
  return new Paragraph({ alignment: AlignmentType.CENTER, spacing: { before: o.before || 0, after: o.after ?? 120, line: o.line || 300 },
    children: [new TextRun({ text, size, bold: o.bold, color: o.color, italics: o.italics, allCaps: o.caps, font: FONT })] });
}

(async () => {
  for (const dir of ['ui', 'dia']) for (const f of fs.readdirSync(path.join(IMG, dir))) if (f.endsWith('.png')) {
    const p = path.join(IMG, dir, f); const m = await sharp(p).metadata();
    const buf = dir === 'ui' ? await sharp(p).flatten({ background: '#ffffff' }).jpeg({ quality: 86 }).toBuffer() : fs.readFileSync(p);
    imgMeta[`${dir}/${f}`] = { width: m.width, height: m.height, buf, type: dir === 'ui' ? 'jpg' : 'png' };
  }
  const M = content.meta;

  // Cover
  const cover = [
    centered(M.university.toUpperCase(), 28, { bold: true, color: BRAND, before: 200 }),
    centered(M.college, 26, { bold: true, after: 600 }),
    centered('A Project Thesis on', 24, { italics: true, after: 160 }),
    centered(M.title, 40, { bold: true, color: '1B3F38', after: 160, line: 420 }),
    centered(M.subtitle, 26, { italics: true, after: 900 }),
    centered('Submitted by', 22, { color: '5F5B55', after: 60 }),
    centered(M.author, 30, { bold: true, after: 60 }),
    centered(`Registration No.: ${M.reg}`, 22, { after: 40 }),
    centered(`Session: ${M.session}`, 22, { after: 600 }),
    centered('Supervised by', 22, { color: '5F5B55', after: 60 }),
    centered(M.supervisor, 26, { bold: true, after: 40 }),
    centered(M.supervisorTitle, 22, { after: 800 }),
    centered('A thesis submitted in partial fulfilment of the requirements for the degree of', 22, { after: 60 }),
    centered(M.degree, 24, { bold: true, after: 400 }),
    centered(M.dept, 22, { bold: true, after: 40 }),
    centered(M.college, 22, { after: 40 }),
    centered(M.date, 22, { after: 0 }),
  ];

  const pre = [];
  const preTitle = t => new Paragraph({ heading: HeadingLevel.HEADING_1, alignment: AlignmentType.CENTER, pageBreakBefore: pre.length > 0, children: [new TextRun(t)] });
  for (const sec of content.front) {
    pre.push(preTitle(sec.title));
    pre.push(...render(sec.blocks));
    if (sec.signatures) {
      for (const sg of sec.signatures) {
        pre.push(new Paragraph({ spacing: { before: 520, after: 0 }, children: [new TextRun({ text: '______________________________' })] }));
        sg.forEach((l, i) => pre.push(new Paragraph({ spacing: { after: 0 }, children: [new TextRun({ text: l, bold: i === 0, size: 22 })] })));
      }
    }
  }
  pre.push(new Paragraph({ heading: HeadingLevel.HEADING_1, alignment: AlignmentType.CENTER, pageBreakBefore: true, children: [new TextRun('Table of Contents')] }));
  pre.push(new TableOfContents('Table of Contents', { hyperlink: true, headingStyleRange: '1-2' }));
  pre.push(new Paragraph({ heading: HeadingLevel.HEADING_1, alignment: AlignmentType.CENTER, pageBreakBefore: true, children: [new TextRun('List of Figures')] }));
  pre.push(new TableOfContents('List of Figures', { hyperlink: true, stylesWithLevels: [new StyleLevel('Figure Caption', 1)] }));
  pre.push(new Paragraph({ heading: HeadingLevel.HEADING_1, alignment: AlignmentType.CENTER, pageBreakBefore: true, children: [new TextRun('List of Tables')] }));
  pre.push(new TableOfContents('List of Tables', { hyperlink: true, stylesWithLevels: [new StyleLevel('Table Caption', 1)] }));
  pre.push(new Paragraph({ heading: HeadingLevel.HEADING_1, alignment: AlignmentType.CENTER, pageBreakBefore: true, children: [new TextRun('List of Abbreviations')] }));
  pre.push(...table('abbr', 'Abbreviations used in this thesis', ['Abbreviation', 'Meaning'], content.abbreviations, [1, 3]));

  const sections = PREVIEW ? [] : [
    { properties: { page: PAGE, titlePage: true }, children: cover },
    { properties: { page: { ...PAGE, pageNumbers: { start: 1, formatType: NumberFormat.LOWER_ROMAN } }, type: SectionType.NEXT_PAGE },
      headers: { default: header(M.short) }, footers: { default: footer() }, children: pre },
  ];
  content.chapters.forEach((ch, i) => {
    if (PREVIEW && i + 1 < PREVIEW) { render(ch.blocks); return; }
    const opener = [
      new Paragraph({ alignment: AlignmentType.LEFT, spacing: { before: 600, after: 0 }, children: [new TextRun({ text: `CHAPTER ${i + 1}`, bold: true, size: 26, color: '358F79', characterSpacing: 40 })] }),
      new Paragraph({ heading: HeadingLevel.HEADING_1, border: { bottom: { style: BorderStyle.SINGLE, size: 12, color: BRAND, space: 8 } }, spacing: { before: 60, after: 360 }, children: [new TextRun(`${i + 1}. ${ch.title}`)] }),
    ];
    sections.push({
      properties: { page: { ...PAGE, pageNumbers: i === 0 ? { start: 1, formatType: NumberFormat.DECIMAL } : { formatType: NumberFormat.DECIMAL } }, type: SectionType.NEXT_PAGE },
      headers: { default: header(`Chapter ${i + 1}: ${ch.title}`) }, footers: { default: footer() },
      children: [...opener, ...render(ch.blocks)],
    });
  });
  for (const ex of content.back) {
    sections.push({
      properties: { page: { ...PAGE, pageNumbers: { formatType: NumberFormat.DECIMAL } }, type: SectionType.NEXT_PAGE },
      headers: { default: header(ex.title) }, footers: { default: footer() },
      children: [new Paragraph({ heading: HeadingLevel.HEADING_1, border: { bottom: { style: BorderStyle.SINGLE, size: 12, color: BRAND, space: 8 } }, spacing: { before: 600, after: 360 }, children: [new TextRun(ex.title)] }),
        ...(ex.refs ? ex.refs.map((r, i) => new Paragraph({ children: [new TextRun(`[${i + 1}]\t`), ...runs(r)], tabStops: [{ type: TabStopType.LEFT, position: 560 }], indent: { left: 560, hanging: 560 }, spacing: { after: 120, line: 300 }, alignment: AlignmentType.LEFT })) : render(ex.blocks))],
    });
  }

  const doc = new Document({
    creator: M.author, title: M.title, description: M.subtitle,
    features: { updateFields: true },
    styles: {
      default: { document: { run: { font: FONT, size: 24 }, paragraph: { spacing: { after: 160, line: 360 } } } },
      paragraphStyles: [
        { id: 'Heading1', name: 'Heading 1', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { font: FONT, size: 36, bold: true, color: '1B3F38' }, paragraph: { spacing: { before: 240, after: 240 }, keepNext: true, outlineLevel: 0 } },
        { id: 'Heading2', name: 'Heading 2', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { font: FONT, size: 28, bold: true, color: BRAND }, paragraph: { spacing: { before: 320, after: 140 }, keepNext: true, outlineLevel: 1 } },
        { id: 'Heading3', name: 'Heading 3', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { font: FONT, size: 25, bold: true, italics: true, color: '1E4C43' }, paragraph: { spacing: { before: 220, after: 100 }, keepNext: true, outlineLevel: 2 } },
        { id: 'FigureCaption', name: 'Figure Caption', basedOn: 'Normal', next: 'Normal', run: { font: FONT, size: 21, color: '3A3834' }, paragraph: { alignment: AlignmentType.CENTER, spacing: { before: 40, after: 240, line: 276 } } },
        { id: 'TableCaption', name: 'Table Caption', basedOn: 'Normal', next: 'Normal', run: { font: FONT, size: 21, color: '3A3834' }, paragraph: { alignment: AlignmentType.CENTER, spacing: { before: 200, after: 100, line: 276 }, keepNext: true } },
      ],
    },
    numbering: { config: [
      { reference: 'bullets', levels: [{ level: 0, format: LevelFormat.BULLET, text: '•', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 640, hanging: 320 } } } }] },
      { reference: 'nums', levels: [{ level: 0, format: LevelFormat.DECIMAL, text: '%1.', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 640, hanging: 360 } } } }] },
    ] },
    sections,
  });
  const buf = await Packer.toBuffer(doc);
  const out = path.join(__dirname, PREVIEW ? 'preview-part.docx' : 'BluHRM_Thesis.docx');
  fs.writeFileSync(out, buf);
  console.log('wrote', out, (buf.length / 1048576).toFixed(1) + ' MB', 'figures', figList.length, 'tables', tabList.length);
})().catch(e => { console.error(e); process.exit(1); });
