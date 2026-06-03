const fs = require('fs');
const path = require('path');
const {
  Document, Packer, Paragraph, TextRun, HeadingLevel, ImageRun,
  AlignmentType, PageBreak,
} = require('docx');
const { imageSize: sizeOf } = require('image-size');

const OUT_DIR = path.join(__dirname, 'audit_shots');
const URL = 'https://proj.leo9studio.in/projects/crystal-wp/';

function fitImage(filePath, maxWidthPx) {
  const buf = fs.readFileSync(filePath);
  const d = sizeOf(buf);
  const ratio = d.height / d.width;
  const w = Math.min(maxWidthPx, d.width);
  const h = Math.round(w * ratio);
  return { buf, width: w, height: h };
}

function txt(text, opts = {}) {
  return new Paragraph({
    spacing: { after: opts.after ?? 100 },
    alignment: opts.align,
    children: [new TextRun({ text, bold: opts.bold, color: opts.color, size: opts.size, italics: opts.italics })],
  });
}

function H(text, level) {
  return new Paragraph({
    heading: level,
    spacing: { before: 220, after: 120 },
    children: [new TextRun({ text, bold: true })],
  });
}

function bullet(text) {
  return new Paragraph({
    bullet: { level: 0 },
    spacing: { after: 60 },
    children: [new TextRun({ text })],
  });
}

function imageBlock(file, maxPx) {
  if (!fs.existsSync(file)) return txt('[missing screenshot: ' + path.basename(file) + ']', { color: 'C00000' });
  const img = fitImage(file, maxPx);
  return new Paragraph({
    alignment: AlignmentType.CENTER,
    spacing: { before: 40, after: 20 },
    children: [new ImageRun({ data: img.buf, transformation: { width: img.width, height: img.height } })],
  });
}

function captionPara(label, body) {
  return new Paragraph({
    spacing: { before: 20, after: 200 },
    alignment: AlignmentType.LEFT,
    children: [
      new TextRun({ text: label + ' — ', bold: true, color: 'C00000' }),
      new TextRun({ text: body }),
    ],
  });
}

// ----------- shots + per-image captions -----------

const desktop = [
  { file: 'desktop-00.png', label: 'Header + hero',
    note: 'Top promo bar shows red colour but text is small. Hero video plays fine but the "GET IN TOUCH" button has no border / fill — looks like plain text, easy to miss as a click target.' },
  { file: 'desktop-01.png', label: 'Hero, mid-scroll',
    note: 'Promo bar suddenly flips to BLACK background while scrolling. Looks like an unintended state change, the colour should stay consistent.' },
  { file: 'desktop-02.png', label: '"Since 1971" entry',
    note: 'Body paragraph text fades in letter-by-letter. On a normal scroll the text appears half-hidden / half-visible like this for a few seconds — feels broken instead of "animated".' },
  { file: 'desktop-03.png', label: '"Since 1971" mid-animation',
    note: 'Same section — paragraph still loading, image on right is fine but the left text area looks empty. Loading sequence is too slow for the scroll speed.' },
  { file: 'desktop-04.png', label: '"Since 1971" final',
    note: 'Once the animation finishes the text reads fine, but the right-side image is too tall vs the left text — vertical balance is off, image bottom hangs.' },
  { file: 'desktop-05.png', label: 'Heavy white space',
    note: 'A whole viewport of empty white area between sections. Too much spacing — feels like a missing image / broken module.' },
  { file: 'desktop-06.png', label: 'Pinned headline overflow',
    note: 'This is the "century of trust, lifetime of pride" pinned section. Heading is starting from BEFORE the viewport edge — first letters are clipped (left-cut). Container width is wrong.' },
  { file: 'desktop-07.png', label: 'Brand intro / accordion',
    note: 'Red brand card "Crystal" expanded by default, others (Crystalina / SparkMate / ValMate) collapsed. Active state difference is too extreme — collapsed items look like plain text, no visible chevron.' },
  { file: 'desktop-08.png', label: 'Brand panel + product image',
    note: 'Right side product video + "Learn More" button works, but the panel jumps in height as accordion items change — content shift is jarring.' },
  { file: 'desktop-09.png', label: 'Trusted Partners',
    note: 'Logo grid is OK but logos are different sizes / aspect ratios. DMart Ready, Zepto, Smart Bazaar, Metro etc are all rendered with their original sizes, no normalization.' },
  { file: 'desktop-10.png', label: '"Made In India" entry',
    note: 'Heading text "Made / In India" is far to the LEFT and the India map is far to the RIGHT — huge empty gap in the middle. Section feels broken.' },
  { file: 'desktop-11.png', label: 'Map mid-scroll',
    note: 'Map starts coming up from bottom while "Made" heading is still being revealed. Two animations are out of sync — map gets cut by viewport edge while heading still shows top half.' },
  { file: 'desktop-12.png', label: '"Available In Multiple Locations" clipped',
    note: 'The right-side card heading reads "Available In Multipl…" — the word "Locations" is completely outside the viewport. Card width is wider than the column / overflow not handled.' },
  { file: 'desktop-13.png', label: 'Brands carousel arrow',
    note: 'Visible navigation arrow on the right but no left arrow / pagination dots. Carousel control is incomplete.' },
  { file: 'desktop-14.png', label: 'Resources / blog cards',
    note: 'Three blog cards but middle one ("Why Triply Cookware is a…") title is truncated with "…". Truncation cuts the title mid-word, no proper line-clamp ellipsis.' },
  { file: 'desktop-15.png', label: '"No. 1 Brand" red CTA',
    note: 'CTA section works but the model image inside the heart-shape pushes ABOVE the section background — the heart sticks out of the red band. Z-index / overflow logic is loose.' },
  { file: 'desktop-16.png', label: 'Footer + leftover hero text',
    note: 'On the footer view a stray "GET IN TOUCH" black pill is floating at the top-left of the footer — looks like a sticky CTA that did not detach. Should not be there.' },
];

const tablet = [
  { file: 'tablet-00.png', label: 'Header + HERO BLANK',
    note: 'At 820px the hero video does NOT load — entire hero area is blank white. Below the empty hero, "Since 1971" image is bleeding off the right edge of the screen.' },
  { file: 'tablet-01.png', label: 'Half a century / stats',
    note: '"Half a century of trust" headline + KNOW MORE pill look fine, but stats (50+ / 1991+ / 996+ / 10Cr+) labels are squeezed too close to numbers, hard to read.' },
  { file: 'tablet-02.png', label: 'Brands red panel',
    note: 'Brand list (Crystal / Crystalina / SparkMate / ValMate) collapsed lines look very thin against the bold red panel. No visible accordion arrow on the right.' },
  { file: 'tablet-03.png', label: 'Trusted partners + map',
    note: 'Logo grid still 5-up at this width — logos squeeze. Below it, "Made In India" heading sits on the LEFT and the map crops to the right side — same desktop layout, no tablet-specific design.' },
  { file: 'tablet-04.png', label: 'Stats list + Resources',
    note: '"03 Factories / 05 Warehouses / 1,00,000+ Outlets / 3,00,000 sq feet" list is horizontally cramped, with label very close to number. Below it the Resources blog grid breaks to 2+1 layout — third card looks orphaned.' },
  { file: 'tablet-05.png', label: 'Red CTA + footer top',
    note: 'CTA model heart image is huge vs the headline + button on the left. Footer below uses 3 columns but contact column is too wide vs the others.' },
  { file: 'tablet-06.png', label: 'Footer bottom',
    note: 'Footer copyright + Privacy Policy / Terms Condition links are pushed to the bottom edge with the WhatsApp FAB sitting on top of "Terms Condit…" — FAB clips the link.' },
];

const mobile = [
  { file: 'mobile-00.png', label: 'HOME PAGE BLANK — major bug',
    note: 'On mobile the entire home page hero is BLANK. No background image, no video, no headline — just a white area below the header. The user lands on the site and sees nothing. This is the most critical issue.' },
  { file: 'mobile-01.png', label: '"Since 1971" with hob',
    note: 'Section finally loads. Heading "Since 1971" and paragraph read fine, but the gas hob image below is too dark — looks like a flat photo, not the lifestyle vibe the section needs.' },
  { file: 'mobile-02.png', label: 'KNOW MORE + stats',
    note: '"KNOW MORE" black pill button is good. Stats 50+ / 1991+ / 996+ / 10Cr+ are clear too. BUT the red wavy line that ends the section is touching the next red block — no breathing room, the two reds blend together.' },
  { file: 'mobile-03.png', label: 'Brands accordion',
    note: 'On mobile only Crystalina / SparkMate / ValMate names are visible — the active "Crystal" item is hidden behind the sticky header. Default-open item should be the one visible, not above the fold.' },
  { file: 'mobile-04.png', label: 'Trusted Partners 2-col',
    note: 'Logo grid drops to 2 columns. Logos are uneven — Smart Bazaar is a red box, Metro has a coloured background, others are transparent. Visually inconsistent.' },
  { file: 'mobile-05.png', label: 'India map + stats',
    note: 'Map is fine but the stat list below ("03 Offices / 03 Factories / 05 Warehouses / 1,00,000+ Outlets / 3,00,000 sq feet Factory Size") has the label hugging the right edge — too far from the number, hard to scan.' },
  { file: 'mobile-06.png', label: 'Resources blog cards',
    note: 'Cards stack vertically. Card image heights are inconsistent (first card image taller, second slightly shorter). Date "8th December, 2025" and "Know More" arrow are on the same row — works but tight.' },
  { file: 'mobile-07.png', label: '"No. 1 Brand" red CTA',
    note: '"The no. 1 Brand for your home" heading + GET IN TOUCH button look good. Heart-shape model image is well placed. But the section just ends abruptly — no visual transition into footer below.' },
  { file: 'mobile-08.png', label: 'Footer',
    note: 'Footer logo + tagline + social icons OK. Brands (Crystal / Crystalina / Valmate / Sparkmate) + Quick Link (About Us / Catalogue / Career) + Contact Us layout is clean. Note: "Valmate" and "Sparkmate" are written lowercase here but capitalised elsewhere — inconsistent.' },
  { file: 'mobile-09.png', label: 'Footer bottom',
    note: 'Footer "© 2026 Crystal" + Privacy Policy + Terms Conditi… — last link is CLIPPED by the WhatsApp floating button. WhatsApp FAB sits on top of the footer link, blocks the click.' },
];

// ----------- doc -----------

function deviceBlock(label, viewport, intro, shots, maxPx) {
  const blocks = [];
  blocks.push(H(label + ' View – ' + viewport, HeadingLevel.HEADING_1));
  blocks.push(txt(intro, { after: 200 }));
  shots.forEach((s, i) => {
    blocks.push(imageBlock(path.join(OUT_DIR, s.file), maxPx));
    blocks.push(captionPara(`${label} ${i + 1}: ${s.label}`, s.note));
  });
  blocks.push(new Paragraph({ children: [new PageBreak()] }));
  return blocks;
}

const doc = new Document({
  creator: 'QA / UI review',
  title: 'Crystal Cook N Serve – UI Audit',
  styles: {
    paragraphStyles: [
      { id: 'Heading1', name: 'Heading 1', basedOn: 'Normal', next: 'Normal',
        run: { size: 32, bold: true, color: '1F2A44' },
        paragraph: { spacing: { before: 240, after: 120 } } },
      { id: 'Heading2', name: 'Heading 2', basedOn: 'Normal', next: 'Normal',
        run: { size: 26, bold: true, color: '2A3550' },
        paragraph: { spacing: { before: 200, after: 100 } } },
    ],
  },
  sections: [{
    properties: { page: { margin: { top: 720, right: 720, bottom: 720, left: 720 } } },
    children: [
      // cover page
      new Paragraph({
        alignment: AlignmentType.LEFT,
        spacing: { after: 80 },
        children: [new TextRun({ text: 'UI Audit', bold: true, size: 44, color: 'C00000' })],
      }),
      new Paragraph({
        alignment: AlignmentType.LEFT,
        spacing: { after: 60 },
        children: [new TextRun({ text: 'Crystal Cook N Serve Products (project preview)', bold: true, size: 26 })],
      }),
      new Paragraph({
        alignment: AlignmentType.LEFT,
        spacing: { after: 60 },
        children: [new TextRun({ text: URL, italics: true, color: '0563C1', size: 20 })],
      }),
      new Paragraph({
        alignment: AlignmentType.LEFT,
        spacing: { after: 240 },
        children: [new TextRun({ text: 'Reviewed on ' + new Date().toISOString().slice(0,10) + ' • Browser: Chrome (latest) • Network: stable', size: 18, color: '555555' })],
      }),

      H('What I checked', HeadingLevel.HEADING_2),
      txt('Opened the URL on three viewport sizes — desktop (1440 × 900), tablet (820 × 1180) and mobile (390 × 844). Scrolled top to bottom on each, captured screenshots at every scroll step and noted everything that looked off — layout, animations, spacing, content cuts, broken states.'),
      txt('Each screenshot below has the exact issue I saw, written right under the image. The most critical finding is at the top of the mobile section.'),

      H('Top blockers (please look first)', HeadingLevel.HEADING_2),
      bullet('Mobile home page is BLANK on first load. Hero video / image is not rendering at all on the 390px viewport. User sees only the header and a white screen.'),
      bullet('On desktop and tablet a pinned headline ("century of trust, lifetime of pride") overflows the viewport — first letters are clipped on the left.'),
      bullet('On desktop the "Available In Multiple Locations" card is clipped on the right edge — "Locations" word is fully outside the view.'),
      bullet('Scroll-triggered text reveal stutters on every viewport — words show half-visible / partial state for too long during normal scroll.'),
      bullet('Promo bar background flips between red and black during scroll on desktop — looks unintended.'),
      bullet('WhatsApp floating button overlaps footer links (Terms Condition is partially hidden) on tablet and mobile.'),
      new Paragraph({ children: [new PageBreak()] }),

      // device sections
      ...deviceBlock('Desktop', '1440 × 900',
        'Browsed the full page on Chrome at 1440 × 900. Screenshots are in scroll order. Each shot has the issue noted directly under it.',
        desktop, 560),

      ...deviceBlock('Tablet', '820 × 1180',
        'Resized to 820 × 1180. Most of the desktop layout is reused at this width — no real tablet design. Below: each shot + the issue I noted.',
        tablet, 440),

      ...deviceBlock('Mobile', '390 × 844',
        'Tested at 390 × 844 (iPhone size). The biggest problem is right at the top — the home page hero does not show anything. Other issues are listed under each screenshot.',
        mobile, 260),

      // closing
      H('Quick fix priority', HeadingLevel.HEADING_1),
      txt('P1 — must fix before share / launch:', { bold: true }),
      bullet('Fix the blank mobile home page — hero video / image not loading at 390px.'),
      bullet('Constrain the pinned headline section so text does not overflow the viewport (desktop + tablet + mobile).'),
      bullet('Constrain the "Available In Multiple Locations" card inside its column on desktop.'),
      bullet('Stabilise the scroll-driven text reveal so words do not stay half-visible during normal scroll.'),
      txt('P2 — should fix:', { bold: true }),
      bullet('Lock the promo bar background to one colour (red) — do not flip on scroll.'),
      bullet('Reposition WhatsApp floating button so it does not overlap footer links / content (16px gap + safe-area on mobile).'),
      bullet('Add a proper tablet breakpoint (768–1024) — current build inherits desktop grid.'),
      bullet('Use proper ellipsis / line-clamp on blog card titles so they do not cut mid-word.'),
      bullet('Normalise Trusted Partners logo sizes (uniform height, transparent background, padding).'),
      txt('P3 — polish:', { bold: true }),
      bullet('Hover / focus states on all nav links + "Know More" arrows.'),
      bullet('Tighten vertical spacing on desktop (big empty band between sections).'),
      bullet('Make accordion collapsed items clearly clickable (visible chevron, spacing).'),
      bullet('Capitalisation consistency for brand names (Valmate vs ValMate, Sparkmate vs SparkMate).'),
      bullet('Add left arrow / dots to brand carousel.'),
      bullet('Mobile typography pass: min 14px body, 44px tap targets for social + footer links.'),
    ],
  }],
});

Packer.toBuffer(doc).then(buf => {
  const out = path.join(__dirname, 'Crystal-UI-Audit.docx');
  fs.writeFileSync(out, buf);
  console.log('WROTE', out, buf.length, 'bytes');
});
