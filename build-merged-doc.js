const fs = require('fs');
const path = require('path');
const {
  Document, Packer, Paragraph, TextRun, HeadingLevel, ImageRun,
  AlignmentType, PageBreak,
} = require('docx');
const { imageSize: sizeOf } = require('image-size');

const HOME_DIR  = path.join(__dirname, 'audit_shots');
const PAGES_DIR = path.join(__dirname, 'audit_pages');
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
    children: [new TextRun({ text, bold: opts.bold, color: opts.color, size: opts.size, italics: opts.italics, font: FONT })],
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
function pageBreak() { return new Paragraph({ children: [new PageBreak()] }); }

// ============== HOME PAGE shots + captions ==============

const homeShots = {
  desktop: [
    { file: 'desktop-00.png', label: 'Header + hero',                note: 'Top promo bar shows red colour but text is small. Hero video plays fine but the "GET IN TOUCH" button has no border / fill — looks like plain text, easy to miss as a click target.' },
    { file: 'desktop-01.png', label: 'Hero, mid-scroll',             note: 'Promo bar suddenly flips to BLACK background while scrolling. Looks like an unintended state change, the colour should stay consistent.' },
    { file: 'desktop-02.png', label: '"Since 1971" entry',           note: 'Body paragraph text fades in letter-by-letter. On a normal scroll the text appears half-hidden / half-visible like this for a few seconds — feels broken instead of "animated".' },
    { file: 'desktop-03.png', label: '"Since 1971" mid-animation',   note: 'Same section — paragraph still loading, image on right is fine but the left text area looks empty. Loading sequence is too slow for the scroll speed.' },
    { file: 'desktop-04.png', label: '"Since 1971" final',           note: 'Once the animation finishes the text reads fine, but the right-side image is too tall vs the left text — vertical balance is off, image bottom hangs.' },
    { file: 'desktop-05.png', label: 'Heavy white space',            note: 'A whole viewport of empty white area between sections. Too much spacing — feels like a missing image / broken module.' },
    { file: 'desktop-06.png', label: 'Pinned headline overflow',     note: 'This is the "century of trust, lifetime of pride" pinned section. Heading is starting from BEFORE the viewport edge — first letters are clipped (left-cut). Container width is wrong.' },
    { file: 'desktop-07.png', label: 'Brand intro / accordion',      note: 'Red brand card "Crystal" expanded by default, others (Crystalina / SparkMate / ValMate) collapsed. Active state difference is too extreme — collapsed items look like plain text, no visible chevron.' },
    { file: 'desktop-08.png', label: 'Brand panel + product image',  note: 'Right side product video + "Learn More" button works, but the panel jumps in height as accordion items change — content shift is jarring.' },
    { file: 'desktop-09.png', label: 'Trusted Partners',             note: 'Logo grid is OK but logos are different sizes / aspect ratios. DMart Ready, Zepto, Smart Bazaar, Metro etc are all rendered with their original sizes, no normalization.' },
    { file: 'desktop-10.png', label: '"Made In India" entry',        note: 'Heading text "Made / In India" is far to the LEFT and the India map is far to the RIGHT — huge empty gap in the middle. Section feels broken.' },
    { file: 'desktop-11.png', label: 'Map mid-scroll',               note: 'Map starts coming up from bottom while "Made" heading is still being revealed. Two animations are out of sync — map gets cut by viewport edge while heading still shows top half.' },
    { file: 'desktop-12.png', label: '"Available In Multiple Locations" clipped', note: 'The right-side card heading reads "Available In Multipl…" — the word "Locations" is completely outside the viewport. Card width is wider than the column / overflow not handled.' },
    { file: 'desktop-13.png', label: 'Brands carousel arrow',        note: 'Visible navigation arrow on the right but no left arrow / pagination dots. Carousel control is incomplete.' },
    { file: 'desktop-14.png', label: 'Resources / blog cards',       note: 'Three blog cards but middle one ("Why Triply Cookware is a…") title is truncated with "…". Truncation cuts the title mid-word, no proper line-clamp ellipsis.' },
    { file: 'desktop-15.png', label: '"No. 1 Brand" red CTA',        note: 'CTA section works but the model image inside the heart-shape pushes ABOVE the section background — the heart sticks out of the red band. Z-index / overflow logic is loose.' },
    { file: 'desktop-16.png', label: 'Footer + leftover hero text',  note: 'On the footer view a stray "GET IN TOUCH" black pill is floating at the top-left of the footer — looks like a sticky CTA that did not detach. Should not be there.' },
  ],
  tablet: [
    { file: 'tablet-00.png', label: 'Header + HERO BLANK',           note: 'At 820px the hero video does NOT load — entire hero area is blank white. Below the empty hero, "Since 1971" image is bleeding off the right edge of the screen.' },
    { file: 'tablet-01.png', label: 'Half a century / stats',        note: '"Half a century of trust" headline + KNOW MORE pill look fine, but stats (50+ / 1991+ / 996+ / 10Cr+) labels are squeezed too close to numbers, hard to read.' },
    { file: 'tablet-02.png', label: 'Brands red panel',              note: 'Brand list (Crystal / Crystalina / SparkMate / ValMate) collapsed lines look very thin against the bold red panel. No visible accordion arrow on the right.' },
    { file: 'tablet-03.png', label: 'Trusted partners + map',        note: 'Logo grid still 5-up at this width — logos squeeze. Below it, "Made In India" heading sits on the LEFT and the map crops to the right side — same desktop layout, no tablet-specific design.' },
    { file: 'tablet-04.png', label: 'Stats list + Resources',        note: '"03 Factories / 05 Warehouses / 1,00,000+ Outlets / 3,00,000 sq feet" list is horizontally cramped, with label very close to number. Below it the Resources blog grid breaks to 2+1 layout — third card looks orphaned.' },
    { file: 'tablet-05.png', label: 'Red CTA + footer top',          note: 'CTA model heart image is huge vs the headline + button on the left. Footer below uses 3 columns but contact column is too wide vs the others.' },
    { file: 'tablet-06.png', label: 'Footer bottom',                 note: 'Footer copyright + Privacy Policy / Terms Condition links are pushed to the bottom edge with the WhatsApp FAB sitting on top of "Terms Condit…" — FAB clips the link.' },
  ],
  mobile: [
    { file: 'mobile-00.png', label: 'HOME PAGE BLANK — major bug',   note: 'On mobile the entire home page hero is BLANK. No background image, no video, no headline — just a white area below the header. The user lands on the site and sees nothing. This is the most critical issue.' },
    { file: 'mobile-01.png', label: '"Since 1971" with hob',         note: 'Section finally loads. Heading "Since 1971" and paragraph read fine, but the gas hob image below is too dark — looks like a flat photo, not the lifestyle vibe the section needs.' },
    { file: 'mobile-02.png', label: 'KNOW MORE + stats',             note: '"KNOW MORE" black pill button is good. Stats 50+ / 1991+ / 996+ / 10Cr+ are clear too. BUT the red wavy line that ends the section is touching the next red block — no breathing room, the two reds blend together.' },
    { file: 'mobile-03.png', label: 'Brands accordion',              note: 'On mobile only Crystalina / SparkMate / ValMate names are visible — the active "Crystal" item is hidden behind the sticky header. Default-open item should be the one visible, not above the fold.' },
    { file: 'mobile-04.png', label: 'Trusted Partners 2-col',        note: 'Logo grid drops to 2 columns. Logos are uneven — Smart Bazaar is a red box, Metro has a coloured background, others are transparent. Visually inconsistent.' },
    { file: 'mobile-05.png', label: 'India map + stats',             note: 'Map is fine but the stat list below ("03 Offices / 03 Factories / 05 Warehouses / 1,00,000+ Outlets / 3,00,000 sq feet Factory Size") has the label hugging the right edge — too far from the number, hard to scan.' },
    { file: 'mobile-06.png', label: 'Resources blog cards',          note: 'Cards stack vertically. Card image heights are inconsistent (first card image taller, second slightly shorter). Date "8th December, 2025" and "Know More" arrow are on the same row — works but tight.' },
    { file: 'mobile-07.png', label: '"No. 1 Brand" red CTA',         note: '"The no. 1 Brand for your home" heading + GET IN TOUCH button look good. Heart-shape model image is well placed. But the section just ends abruptly — no visual transition into footer below.' },
    { file: 'mobile-08.png', label: 'Footer',                        note: 'Footer logo + tagline + social icons OK. Brands (Crystal / Crystalina / Valmate / Sparkmate) + Quick Link (About Us / Catalogue / Career) + Contact Us layout is clean. Note: "Valmate" and "Sparkmate" are written lowercase here but capitalised elsewhere — inconsistent.' },
    { file: 'mobile-09.png', label: 'Footer bottom',                 note: 'Footer "© 2026 Crystal" + Privacy Policy + Terms Conditi… — last link is CLIPPED by the WhatsApp floating button. WhatsApp FAB sits on top of the footer link, blocks the click.' },
  ],
};

// ============== PAGES (about/contact/archive/product) ==============

const URLS = JSON.parse(fs.readFileSync(path.join(PAGES_DIR, 'urls.json'), 'utf8'));
const PAGE_META = JSON.parse(fs.readFileSync(path.join(__dirname, 'audit_pages_meta.json'), 'utf8'));
const PAGE_CAPS = JSON.parse(fs.readFileSync(path.join(__dirname, 'audit_pages_captions.json'), 'utf8'));

function pageListShots(prefix) {
  return fs.readdirSync(PAGES_DIR)
    .filter(f => f.startsWith(prefix + '-') && f.endsWith('.png'))
    .sort();
}

function viewBlockHome(label, vname, viewport, shots, maxPx) {
  const out = [];
  out.push(H(`${label} view  •  ${viewport}`, HeadingLevel.HEADING_2, '2A3550'));
  shots.forEach((s, i) => {
    out.push(imageBlock(path.join(HOME_DIR, s.file), maxPx));
    out.push(caption(`${label} ${i + 1}: ${s.label}`, s.note));
  });
  return out;
}

function viewBlockPage(pageKey, label, vname, viewport, maxPx) {
  const out = [];
  out.push(H(`${label} view  •  ${viewport}`, HeadingLevel.HEADING_2, '2A3550'));
  const files = pageListShots(`${pageKey}-${vname}`);
  files.forEach((f, i) => {
    const key = path.basename(f, '.png');
    const note = PAGE_CAPS[key] || `Scroll position ${i + 1} on the ${pageKey} page (${vname}).`;
    out.push(imageBlock(path.join(PAGES_DIR, f), maxPx));
    out.push(caption(`${label} ${i + 1}`, note));
  });
  return out;
}

function pageBlock(meta) {
  const out = [];
  out.push(pageBreak());
  out.push(H(meta.title, HeadingLevel.HEADING_1, 'C00000'));
  out.push(txt('URL: ' + (URLS[meta.key] || meta.url), { italics: true, color: '0563C1', after: 80 }));
  out.push(txt(meta.summary, { after: 200 }));

  out.push(...viewBlockPage(meta.key, 'Desktop', 'desktop', '1440 × 900', 560));
  out.push(...viewBlockPage(meta.key, 'Tablet',  'tablet',  '820 × 1180',  420));
  out.push(...viewBlockPage(meta.key, 'Mobile',  'mobile',  '390 × 844',   260));

  out.push(H('Page-level issues to fix', HeadingLevel.HEADING_2, '2A3550'));
  for (const i of meta.issues) out.push(bullet(i));
  return out;
}

// ============== DOC ==============

const homeBlockers = [
  'Mobile home page is BLANK on first load — hero video / image not rendering at 390px.',
  'Pinned headline ("century of trust, lifetime of pride") overflows viewport on desktop and tablet — first letters clipped.',
  'Desktop "Available In Multiple Locations" card clipped on right edge — "Locations" word fully outside viewport.',
  'Scroll-triggered text reveal stutters on every viewport — words show half-visible state for too long.',
  'Promo bar background flips between red and black during scroll on desktop — unintended.',
  'WhatsApp FAB overlaps footer links (Terms Condition partially hidden) on tablet and mobile.',
];

const allBlockers = [
  'HOME — Mobile hero is blank on first load (no video / image).',
  'HOME — Pinned headline overflows viewport on desktop + tablet.',
  'HOME — "Available In Multiple Locations" clipped on the right (desktop).',
  'ABOUT — Stats numbers do not match between desktop (1970 / 985 / 10+Cr) and mobile (1980 / 990 / 10Cr).',
  'ABOUT — Accreditation certificate is a clearly dummy placeholder (Kristen Kennedy / Chris Kah / E-Commerce Marketing Master).',
  'ABOUT — Vision / Mission / Values on mobile only shows Vision; other two tabs not visible.',
  'CONTACT — Desktop map iframe is broken (renders mostly empty grey, only a fragment visible). Tablet / mobile work.',
  'ARCHIVE — Product category page is COMPLETELY BROKEN — shows WP default 404 widget area, zero products. All category URLs land here.',
  'PRODUCT — Every product image is broken (broken-image icons). All cards are identical Lorem ipsum placeholders.',
  'PRODUCT — FAQ uses Section 1…6 with Lorem ipsum body. Pure placeholder content.',
  'GLOBAL — WhatsApp FAB clips footer links on tablet and mobile across every page.',
];

const doc = new Document({
  creator: 'QA / UI review',
  title: 'Crystal Cook N Serve — full UI audit',
  styles: {
    default: { document: { run: { font: FONT } } },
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
      // ===== Cover =====
      new Paragraph({
        spacing: { after: 80 },
        children: [new TextRun({ text: 'UI Audit — full website', bold: true, size: 44, color: 'C00000', font: FONT })],
      }),
      new Paragraph({
        spacing: { after: 60 },
        children: [new TextRun({ text: 'Crystal Cook N Serve Products (project preview)', bold: true, size: 26, font: FONT })],
      }),
      new Paragraph({
        spacing: { after: 60 },
        children: [new TextRun({ text: 'https://proj.leo9studio.in/projects/crystal-wp/', italics: true, color: '0563C1', size: 20, font: FONT })],
      }),
      new Paragraph({
        spacing: { after: 60 },
        children: [new TextRun({ text: 'Pages covered: Home  •  About Us  •  Contact Us  •  Product Archive  •  Single Product', size: 20, color: '555555', font: FONT, italics: true })],
      }),
      new Paragraph({
        spacing: { after: 240 },
        children: [new TextRun({ text: 'Reviewed on ' + new Date().toISOString().slice(0,10) + ' • Chrome (latest) • Desktop 1440 × 900, Tablet 820 × 1180, Mobile 390 × 844', size: 18, color: '555555', font: FONT })],
      }),

      H('Top blockers (read first)', HeadingLevel.HEADING_2, '2A3550'),
      ...allBlockers.map(b => bullet(b)),

      H('How this audit was done', HeadingLevel.HEADING_2, '2A3550'),
      txt('Opened every page on three viewports (desktop 1440 × 900, tablet 820 × 1180, mobile 390 × 844). Scrolled top to bottom, captured screenshots at every scroll step, and wrote the specific issue directly below each screenshot. The doc is grouped page-by-page so a developer can fix one page at a time.'),
      pageBreak(),

      // ===== Home =====
      H('Home page', HeadingLevel.HEADING_1, 'C00000'),
      txt('URL: https://proj.leo9studio.in/projects/crystal-wp/', { italics: true, color: '0563C1', after: 80 }),
      txt('Brand home page with hero video, scroll-pinned headlines, brand cards, partners grid, India map and footer.', { after: 200 }),

      H('Top blockers for the home page', HeadingLevel.HEADING_2, '2A3550'),
      ...homeBlockers.map(b => bullet(b)),

      ...viewBlockHome('Desktop', 'desktop', '1440 × 900', homeShots.desktop, 560),
      ...viewBlockHome('Tablet',  'tablet',  '820 × 1180',  homeShots.tablet,  420),
      ...viewBlockHome('Mobile',  'mobile',  '390 × 844',   homeShots.mobile,  260),

      // ===== Inner pages =====
      ...PAGE_META.flatMap(p => pageBlock(p)),

      // ===== Closing =====
      pageBreak(),
      H('Quick fix priority across the site', HeadingLevel.HEADING_1, 'C00000'),
      txt('P1 — must fix before launch:', { bold: true }),
      bullet('Fix the blank mobile home page (no hero video / image rendering at 390px).'),
      bullet('Wire the product category archive template — currently shows WP default 404 / widget area instead of products.'),
      bullet('Replace placeholder product cards on /product/ with real images, titles, sizes, types.'),
      bullet('Replace dummy certificate on About Us with real accreditations.'),
      bullet('Fix the desktop map embed on Contact Us — iframe sizing is broken.'),
      bullet('Constrain the pinned home headline + "Available In Multiple Locations" card so they don\'t overflow viewport edges.'),
      bullet('Resolve scroll-triggered text reveal stutter (clamp progress 0–1, use rAF).'),
      bullet('Synchronise About Us stats numbers across viewports (single source).'),

      txt('P2 — should fix:', { bold: true }),
      bullet('Add a proper tablet breakpoint (768–1024) so tablet does not inherit desktop grid.'),
      bullet('Reposition WhatsApp floating button so it does not clip footer links (16px gap + safe-area on mobile).'),
      bullet('Show all Vision / Mission / Values tabs clearly on mobile and desktop.'),
      bullet('Use proper line-clamp + ellipsis on blog and product card titles so they do not cut mid-word.'),
      bullet('Normalise Trusted Partners logo sizes (uniform height, transparent background, consistent padding).'),
      bullet('Add inline validation + success/error feedback to the Contact Us form. Consider terms / privacy checkbox.'),
      bullet('Lock the home promo bar background to one colour — do not flip on scroll.'),

      txt('P3 — polish:', { bold: true }),
      bullet('Hover / focus states on all nav links and "Know More" arrows.'),
      bullet('Tighten vertical spacing on the home page — large empty bands between sections.'),
      bullet('Capitalisation consistency for brand names (Valmate vs ValMate, Sparkmate vs SparkMate) across all pages.'),
      bullet('Make accordion collapsed items clearly clickable (visible chevron, touch padding).'),
      bullet('Add left arrow / dots to brand carousel on the home page.'),
      bullet('Mobile typography pass: min 14px body, 16px CTAs, 44 × 44 px tap targets for social + footer links.'),
      bullet('Remove leftover red carousel arrow buttons floating with no content on About Us.'),
      bullet('Add a real category banner, breadcrumb and product grid skeleton to the (currently broken) product archive template.'),
    ],
  }],
});

Packer.toBuffer(doc).then(buf => {
  const out = path.join(__dirname, 'Crystal-Full-UI-Audit.docx');
  fs.writeFileSync(out, buf);
  console.log('WROTE', out, buf.length, 'bytes');
});
