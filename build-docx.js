// Build TFR-LIVE-CLASSES-GUIDE.docx from the markdown source.
const fs = require('fs');
const path = require('path');
const {
  Document,
  Packer,
  Paragraph,
  TextRun,
  HeadingLevel,
  AlignmentType,
  PageOrientation,
  LevelFormat,
  Table,
  TableRow,
  TableCell,
  WidthType,
  BorderStyle,
  ShadingType,
  ExternalHyperlink,
  PageBreak,
  convertInchesToTwip,
} = require('docx');

const SRC = path.join(__dirname, 'TFR-LIVE-CLASSES-GUIDE.md');
const OUT = path.join(__dirname, 'TFR-LIVE-CLASSES-GUIDE.docx');

const md = fs.readFileSync(SRC, 'utf8');

// ---------- helpers ----------
const FONT = 'Arial';
const MONO = 'Courier New';
const GRAY_HEADER = 'E8E8E8';
const GRAY_CODE = 'F4F4F4';
const BORDER_GRAY = 'CCCCCC';

const cellBorder = {
  top: { style: BorderStyle.SINGLE, size: 4, color: BORDER_GRAY },
  bottom: { style: BorderStyle.SINGLE, size: 4, color: BORDER_GRAY },
  left: { style: BorderStyle.SINGLE, size: 4, color: BORDER_GRAY },
  right: { style: BorderStyle.SINGLE, size: 4, color: BORDER_GRAY },
};

const cellMargin = { top: 80, bottom: 80, left: 120, right: 120 };

// Parse inline markdown into TextRun[] / ExternalHyperlink[]
function parseInline(text) {
  const runs = [];
  // tokenizer for **bold**, *italic*, `code`, [link](url)
  const re = /(\*\*([^*]+)\*\*)|(\*([^*]+)\*)|(`([^`]+)`)|(\[([^\]]+)\]\(([^)]+)\))/g;
  let last = 0;
  let m;
  while ((m = re.exec(text)) !== null) {
    if (m.index > last) {
      runs.push(new TextRun({ text: text.slice(last, m.index), font: FONT, size: 22 }));
    }
    if (m[1]) {
      runs.push(new TextRun({ text: m[2], font: FONT, size: 22, bold: true }));
    } else if (m[3]) {
      runs.push(new TextRun({ text: m[4], font: FONT, size: 22, italics: true }));
    } else if (m[5]) {
      runs.push(new TextRun({ text: m[6], font: MONO, size: 20, shading: { type: ShadingType.CLEAR, fill: GRAY_CODE, color: 'auto' } }));
    } else if (m[7]) {
      const label = m[8];
      const url = m[9];
      runs.push(new ExternalHyperlink({
        link: url,
        children: [new TextRun({ text: label, font: FONT, size: 22, style: 'Hyperlink', color: '0563C1', underline: {} })],
      }));
    }
    last = re.lastIndex;
  }
  if (last < text.length) {
    runs.push(new TextRun({ text: text.slice(last), font: FONT, size: 22 }));
  }
  if (runs.length === 0) {
    runs.push(new TextRun({ text: text, font: FONT, size: 22 }));
  }
  return runs;
}

function parseInlineSized(text, size, font = FONT, opts = {}) {
  // Variant for table cells / smaller text — preserve formatting
  const runs = [];
  const re = /(\*\*([^*]+)\*\*)|(\*([^*]+)\*)|(`([^`]+)`)|(\[([^\]]+)\]\(([^)]+)\))/g;
  let last = 0;
  let m;
  while ((m = re.exec(text)) !== null) {
    if (m.index > last) {
      runs.push(new TextRun({ text: text.slice(last, m.index), font, size, ...opts }));
    }
    if (m[1]) {
      runs.push(new TextRun({ text: m[2], font, size, bold: true, ...opts }));
    } else if (m[3]) {
      runs.push(new TextRun({ text: m[4], font, size, italics: true, ...opts }));
    } else if (m[5]) {
      runs.push(new TextRun({ text: m[6], font: MONO, size: size - 2, shading: { type: ShadingType.CLEAR, fill: GRAY_CODE, color: 'auto' } }));
    } else if (m[7]) {
      runs.push(new ExternalHyperlink({
        link: m[9],
        children: [new TextRun({ text: m[8], font, size, color: '0563C1', underline: {} })],
      }));
    }
    last = re.lastIndex;
  }
  if (last < text.length) {
    runs.push(new TextRun({ text: text.slice(last), font, size, ...opts }));
  }
  if (runs.length === 0) {
    runs.push(new TextRun({ text, font, size, ...opts }));
  }
  return runs;
}

// Build a table from a markdown block
function buildTable(headerCells, bodyRows) {
  const colCount = headerCells.length;
  // total = 9360 DXA
  const colWidth = Math.floor(9360 / colCount);
  const columnWidths = Array(colCount).fill(colWidth);

  const header = new TableRow({
    tableHeader: true,
    children: headerCells.map(text => new TableCell({
      width: { size: colWidth, type: WidthType.DXA },
      shading: { type: ShadingType.CLEAR, fill: GRAY_HEADER, color: 'auto' },
      margins: cellMargin,
      borders: cellBorder,
      children: [new Paragraph({
        children: parseInlineSized(text, 20, FONT, { bold: true }),
      })],
    })),
  });

  const rows = bodyRows.map(row => new TableRow({
    children: row.map(text => new TableCell({
      width: { size: colWidth, type: WidthType.DXA },
      margins: cellMargin,
      borders: cellBorder,
      children: [new Paragraph({
        children: parseInlineSized(text, 20),
      })],
    })),
  }));

  return new Table({
    width: { size: 9360, type: WidthType.DXA },
    columnWidths,
    rows: [header, ...rows],
  });
}

// Build a code block (single-cell table with monospace text)
function buildCodeBlock(code) {
  const lines = code.split('\n');
  const paragraphs = lines.map(line => new Paragraph({
    spacing: { before: 0, after: 0, line: 260 },
    children: [new TextRun({ text: line || ' ', font: MONO, size: 18 })],
  }));
  return new Table({
    width: { size: 9360, type: WidthType.DXA },
    columnWidths: [9360],
    rows: [new TableRow({
      children: [new TableCell({
        width: { size: 9360, type: WidthType.DXA },
        shading: { type: ShadingType.CLEAR, fill: GRAY_CODE, color: 'auto' },
        margins: { top: 120, bottom: 120, left: 160, right: 160 },
        borders: cellBorder,
        children: paragraphs,
      })],
    })],
  });
}

// ---------- markdown parser ----------
const lines = md.split('\n');
const elements = [];

// Cover page
elements.push(new Paragraph({
  alignment: AlignmentType.CENTER,
  spacing: { before: 2400, after: 240 },
  children: [new TextRun({ text: 'TFR Live Classes — Implementation Guide', font: FONT, size: 56, bold: true })],
}));
elements.push(new Paragraph({
  alignment: AlignmentType.CENTER,
  spacing: { after: 240 },
  children: [new TextRun({ text: 'Complete User Guide (Admin · Teacher · Coordinator · Student)', font: FONT, size: 32, italics: true, color: '555555' })],
}));
elements.push(new Paragraph({
  alignment: AlignmentType.CENTER,
  spacing: { before: 600, after: 120 },
  children: [new TextRun({ text: 'Site: https://tfrplay.com', font: FONT, size: 24 })],
}));
elements.push(new Paragraph({
  alignment: AlignmentType.CENTER,
  spacing: { after: 120 },
  children: [new TextRun({ text: 'Version: Live Classes v1 (Phases 1–7 complete)', font: FONT, size: 24 })],
}));
elements.push(new Paragraph({
  alignment: AlignmentType.CENTER,
  spacing: { after: 120 },
  children: [new TextRun({ text: 'Last updated: 26-May-2026', font: FONT, size: 24 })],
}));
elements.push(new Paragraph({ children: [new PageBreak()] }));

let i = 0;
let bulletStack = 0;
let numberCounter = 0;

function flushList() {
  bulletStack = 0;
  numberCounter = 0;
}

while (i < lines.length) {
  const line = lines[i];

  // Skip the first 8 lines because cover page already shows them
  if (i < 8) { i++; continue; }

  // horizontal rule
  if (/^---\s*$/.test(line)) {
    elements.push(new Paragraph({
      spacing: { before: 120, after: 120 },
      border: { bottom: { style: BorderStyle.SINGLE, size: 6, color: BORDER_GRAY, space: 1 } },
      children: [new TextRun({ text: '', font: FONT, size: 22 })],
    }));
    i++; continue;
  }

  // headings
  const h = line.match(/^(#{1,6})\s+(.*)$/);
  if (h) {
    const level = h[1].length;
    const text = h[2].trim();
    let heading, size;
    if (level === 1) { heading = HeadingLevel.HEADING_1; size = 40; }
    else if (level === 2) { heading = HeadingLevel.HEADING_2; size = 32; }
    else if (level === 3) { heading = HeadingLevel.HEADING_3; size = 28; }
    else if (level === 4) { heading = HeadingLevel.HEADING_4; size = 24; }
    else { heading = HeadingLevel.HEADING_5; size = 22; }

    elements.push(new Paragraph({
      heading,
      spacing: { before: level === 1 ? 360 : 240, after: 120 },
      children: [new TextRun({ text, font: FONT, size, bold: true, color: level === 1 ? '1F3864' : (level === 2 ? '2E5395' : '000000') })],
    }));
    i++; continue;
  }

  // fenced code block
  if (/^```/.test(line)) {
    const lang = line.replace(/^```/, '').trim();
    const buf = [];
    i++;
    while (i < lines.length && !/^```/.test(lines[i])) {
      buf.push(lines[i]);
      i++;
    }
    i++; // skip closing ```
    elements.push(buildCodeBlock(buf.join('\n')));
    elements.push(new Paragraph({ spacing: { after: 120 }, children: [new TextRun({ text: '', font: FONT, size: 22 })] }));
    continue;
  }

  // tables (look for | header | header |\n |---|---|)
  if (/^\|.*\|/.test(line) && i + 1 < lines.length && /^\|[\s:-]+\|/.test(lines[i+1])) {
    const headerCells = line.split('|').slice(1, -1).map(s => s.trim());
    i += 2; // skip separator
    const bodyRows = [];
    while (i < lines.length && /^\|.*\|/.test(lines[i])) {
      const cells = lines[i].split('|').slice(1, -1).map(s => s.trim());
      bodyRows.push(cells);
      i++;
    }
    elements.push(buildTable(headerCells, bodyRows));
    elements.push(new Paragraph({ spacing: { after: 120 }, children: [new TextRun({ text: '', font: FONT, size: 22 })] }));
    continue;
  }

  // blockquote
  if (/^>\s?/.test(line)) {
    const text = line.replace(/^>\s?/, '');
    elements.push(new Paragraph({
      spacing: { before: 80, after: 80 },
      indent: { left: 360 },
      border: { left: { style: BorderStyle.SINGLE, size: 18, color: '888888', space: 8 } },
      children: parseInlineSized(text, 22, FONT, { italics: true, color: '555555' }),
    }));
    i++; continue;
  }

  // unordered list item
  const ul = line.match(/^(\s*)-\s+(.*)$/);
  if (ul) {
    const indentLevel = Math.floor(ul[1].length / 2);
    elements.push(new Paragraph({
      numbering: { reference: 'bullets', level: Math.min(indentLevel, 2) },
      spacing: { before: 40, after: 40 },
      children: parseInlineSized(ul[2], 22),
    }));
    i++; continue;
  }

  // ordered list item
  const ol = line.match(/^(\s*)(\d+)\.\s+(.*)$/);
  if (ol) {
    const indentLevel = Math.floor(ol[1].length / 2);
    elements.push(new Paragraph({
      numbering: { reference: 'numbers', level: Math.min(indentLevel, 2) },
      spacing: { before: 40, after: 40 },
      children: parseInlineSized(ol[3], 22),
    }));
    i++; continue;
  }

  // blank line
  if (/^\s*$/.test(line)) {
    elements.push(new Paragraph({ spacing: { after: 80 }, children: [new TextRun({ text: '', font: FONT, size: 22 })] }));
    i++; continue;
  }

  // italic-only line wrapped in *…* on its own (end of file marker)
  const italicOnly = line.match(/^\*(.+)\*\s*$/);
  if (italicOnly) {
    elements.push(new Paragraph({
      alignment: AlignmentType.CENTER,
      spacing: { before: 240, after: 120 },
      children: [new TextRun({ text: italicOnly[1], font: FONT, size: 22, italics: true, color: '777777' })],
    }));
    i++; continue;
  }

  // default paragraph
  elements.push(new Paragraph({
    spacing: { before: 60, after: 60 },
    children: parseInline(line),
  }));
  i++;
}

// ---------- document ----------
const doc = new Document({
  creator: 'TFR',
  title: 'TFR Live Classes — Implementation Guide',
  description: 'Complete user guide for Admin, Teacher, Coordinator and Student roles',
  styles: {
    default: {
      document: { run: { font: FONT, size: 22 } },
      heading1: {
        run: { font: FONT, size: 40, bold: true, color: '1F3864' },
        paragraph: { spacing: { before: 360, after: 120 }, outlineLevel: 0 },
      },
      heading2: {
        run: { font: FONT, size: 32, bold: true, color: '2E5395' },
        paragraph: { spacing: { before: 240, after: 120 }, outlineLevel: 1 },
      },
      heading3: {
        run: { font: FONT, size: 28, bold: true, color: '000000' },
        paragraph: { spacing: { before: 200, after: 100 }, outlineLevel: 2 },
      },
      heading4: {
        run: { font: FONT, size: 24, bold: true },
        paragraph: { spacing: { before: 160, after: 80 }, outlineLevel: 3 },
      },
    },
  },
  numbering: {
    config: [
      {
        reference: 'bullets',
        levels: [
          { level: 0, format: LevelFormat.BULLET, text: '•', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 360, hanging: 260 } } } },
          { level: 1, format: LevelFormat.BULLET, text: '◦', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 720, hanging: 260 } } } },
          { level: 2, format: LevelFormat.BULLET, text: '▪', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 1080, hanging: 260 } } } },
        ],
      },
      {
        reference: 'numbers',
        levels: [
          { level: 0, format: LevelFormat.DECIMAL, text: '%1.', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 360, hanging: 260 } } } },
          { level: 1, format: LevelFormat.DECIMAL, text: '%2.', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 720, hanging: 260 } } } },
          { level: 2, format: LevelFormat.DECIMAL, text: '%3.', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 1080, hanging: 260 } } } },
        ],
      },
    ],
  },
  sections: [{
    properties: {
      page: {
        size: { width: 12240, height: 15840, orientation: PageOrientation.PORTRAIT },
        margin: {
          top: convertInchesToTwip(1),
          bottom: convertInchesToTwip(1),
          left: convertInchesToTwip(1),
          right: convertInchesToTwip(1),
        },
      },
    },
    children: elements,
  }],
});

Packer.toBuffer(doc).then(buf => {
  fs.writeFileSync(OUT, buf);
  console.log('Wrote', OUT, buf.length, 'bytes');
}).catch(err => {
  console.error('Failed:', err);
  process.exit(1);
});
