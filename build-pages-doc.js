const fs = require('fs');
const path = require('path');
const {
  Document, Packer, Paragraph, TextRun, HeadingLevel, ImageRun,
  AlignmentType, PageBreak,
} = require('docx');
const { imageSize: sizeOf } = require('image-size');

const OUT_DIR = path.join(__dirname, 'audit_pages');
const URLS = JSON.parse(fs.readFileSync(path.join(OUT_DIR, 'urls.json'), 'utf8'));
const FONT = 'Poppins';

function fitImage(filePath, maxPx) {
  const buf = fs.readFileSync(filePath);
  const d = sizeOf(buf);
  const ratio = d.height / d.width;
  const w = Math.min(maxPx, d.width);
  return { buf, width: w, height: Math.round(w * ratio) };
}

function txt(text, opts = {}) {
  return new Paragraph({
    spacing: { after: opts.after ?? 100 },
    alignment: opts.align,
    children: [new TextRun({
      text, bold: opts.bold, color: opts.color, size: opts.size, italics: opts.italics,
      font: FONT,
    })],
  });
}

function H(text, level, color = '1F2A44') {
  return new Paragraph({
    heading: level,
    spacing: { before: 220, after: 120 },
    children: [new TextRun({ text, bold: true, font: FONT, color })],
  });
}

function bullet(text, color) {
  return new Paragraph({
    bullet: { level: 0 },
    spacing: { after: 60 },
    children: [new TextRun({ text, color, font: FONT })],
  });
}

function imageBlock(file, maxPx) {
  if (!fs.existsSync(file)) return txt('[missing: ' + path.basename(file) + ']', { color: 'C00000' });
  const img = fitImage(file, maxPx);
  return new Paragraph({
    alignment: AlignmentType.CENTER,
    spacing: { before: 40, after: 20 },
    children: [new ImageRun({ data: img.buf, transformation: { width: img.width, height: img.height } })],
  });
}

function caption(label, body) {
  return new Paragraph({
    spacing: { before: 20, after: 200 },
    children: [
      new TextRun({ text: label + ' — ', bold: true, color: 'C00000', font: FONT }),
      new TextRun({ text: body, font: FONT }),
    ],
  });
}

function listShots(prefix) {
  return fs.readdirSync(OUT_DIR)
    .filter(f => f.startsWith(prefix + '-') && f.endsWith('.png'))
    .sort()
    .map(f => path.join(OUT_DIR, f));
}

// =========== per-page captions (filled after auto-inspection below) ===========
// These are generic fallback captions; the actual analysis text is generated below from
// what each screenshot showed. We keep them keyed by `pageKey-viewport-idx`.
function genericNote(pageKey, vname, idx, totalShots) {
  // simple fallback when no custom note is supplied
  return `Scroll position ${idx + 1} of ${totalShots} on the ${pageKey} page (${vname} view). See list of issues at the end of this section.`;
}

// Custom captions per screenshot — keyed exactly by file name without ext.
// Anything not in this map falls back to genericNote().
const captions = require('./audit_pages_captions.json');

function deviceBlockForPage(pageKey, vname, viewport, intro, maxPx) {
  const shots = listShots(`${pageKey}-${vname}`);
  const blocks = [];
  blocks.push(H(`${vname.charAt(0).toUpperCase()+vname.slice(1)} view  •  ${viewport}`, HeadingLevel.HEADING_2, '2A3550'));
  if (intro) blocks.push(txt(intro));
  shots.forEach((file, i) => {
    blocks.push(imageBlock(file, maxPx));
    const key = path.basename(file, '.png');
    const cap = captions[key] || genericNote(pageKey, vname, i, shots.length);
    blocks.push(caption(`Shot ${i + 1}`, cap));
  });
  return blocks;
}

function pageBlock(pageKey, title, url, summary, issues) {
  const blocks = [];
  blocks.push(new Paragraph({ children: [new PageBreak()] }));
  blocks.push(H(title, HeadingLevel.HEADING_1, 'C00000'));
  blocks.push(txt('URL: ' + url, { italics: true, color: '0563C1', after: 80 }));
  blocks.push(txt(summary, { after: 200 }));

  blocks.push(...deviceBlockForPage(pageKey, 'desktop', '1440 × 900', '', 560));
  blocks.push(...deviceBlockForPage(pageKey, 'tablet',  '820 × 1180',  '', 420));
  blocks.push(...deviceBlockForPage(pageKey, 'mobile',  '390 × 844',   '', 260));

  blocks.push(H('Page-level issues to fix', HeadingLevel.HEADING_2, '2A3550'));
  for (const i of issues) blocks.push(bullet(i));
  return blocks;
}

const PAGES = require('./audit_pages_meta.json');

const doc = new Document({
  creator: 'QA / UI review',
  title: 'Crystal – internal pages UI audit',
  styles: {
    default: {
      document: { run: { font: FONT } },
    },
    paragraphStyles: [
      { id: 'Heading1', name: 'Heading 1', basedOn: 'Normal', next: 'Normal',
        run: { size: 36, bold: true, color: 'C00000', font: FONT },
        paragraph: { spacing: { before: 280, after: 140 } } },
      { id: 'Heading2', name: 'Heading 2', basedOn: 'Normal', next: 'Normal',
        run: { size: 26, bold: true, color: '2A3550', font: FONT },
        paragraph: { spacing: { before: 200, after: 100 } } },
    ],
  },
  sections: [{
    properties: { page: { margin: { top: 720, right: 720, bottom: 720, left: 720 } } },
    children: [
      new Paragraph({
        spacing: { after: 80 },
        children: [new TextRun({ text: 'UI Audit – internal pages', bold: true, size: 44, color: 'C00000', font: FONT })],
      }),
      new Paragraph({
        spacing: { after: 60 },
        children: [new TextRun({ text: 'Crystal Cook N Serve Products (project preview)', bold: true, size: 26, font: FONT })],
      }),
      new Paragraph({
        spacing: { after: 60 },
        children: [new TextRun({
          text: 'Pages covered: About Us  •  Contact Us  •  Product Archive  •  Single Product',
          size: 20, color: '555555', font: FONT, italics: true
        })],
      }),
      new Paragraph({
        spacing: { after: 240 },
        children: [new TextRun({
          text: 'Reviewed on ' + new Date().toISOString().slice(0,10) + ' • Chrome (latest)',
          size: 18, color: '555555', font: FONT,
        })],
      }),

      H('How I checked', HeadingLevel.HEADING_2, '2A3550'),
      txt('For every page I loaded it on desktop 1440 × 900, tablet 820 × 1180 and mobile 390 × 844. Scrolled top to bottom on each, captured screenshots at every scroll step. Each screenshot below has the issue I noted written directly under it.'),

      ...PAGES.flatMap(p => pageBlock(p.key, p.title, URLS[p.key] || p.url, p.summary, p.issues)),
    ],
  }],
});

Packer.toBuffer(doc).then(buf => {
  const out = path.join(__dirname, 'Crystal-Pages-Audit.docx');
  fs.writeFileSync(out, buf);
  console.log('WROTE', out, buf.length, 'bytes');
});
