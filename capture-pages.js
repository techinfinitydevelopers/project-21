const puppeteer = require('puppeteer');
const path = require('path');
const fs = require('fs');

const BASE = 'https://proj.leo9studio.in/projects/crystal-wp';

const pages = [
  { key: 'about',    url: BASE + '/about/'   },
  { key: 'contact',  url: BASE + '/contact/' },
  { key: 'archive',  url: BASE + '/product-category/non-stick/' },
  { key: 'product',  url: null }, // discovered from archive
];

const viewports = [
  { name: 'desktop', width: 1440, height: 900 },
  { name: 'tablet',  width: 820,  height: 1180 },
  { name: 'mobile',  width: 390,  height: 844 },
];

const OUT = path.join(__dirname, 'audit_pages');
if (!fs.existsSync(OUT)) fs.mkdirSync(OUT, { recursive: true });

const sleep = ms => new Promise(r => setTimeout(r, ms));

async function capturePage(browser, pageDef, v) {
  const page = await browser.newPage();
  await page.setViewport({ width: v.width, height: v.height, deviceScaleFactor: 1 });
  await page.goto(pageDef.url, { waitUntil: 'networkidle2', timeout: 90000 });
  await sleep(3000);
  const total = await page.evaluate(() => document.documentElement.scrollHeight);
  console.log(pageDef.key, v.name, 'h=', total);
  const step = Math.round(v.height * 0.9);
  let y = 0, idx = 0;
  while (y < total) {
    await page.evaluate(yy => window.scrollTo(0, yy), y);
    await sleep(1200);
    const file = path.join(OUT, `${pageDef.key}-${v.name}-${String(idx).padStart(2,'0')}.png`);
    await page.screenshot({ path: file, fullPage: false });
    y += step; idx += 1;
    if (idx > 22) break;
  }
  await page.close();
}

async function discoverProduct(browser) {
  const p = await browser.newPage();
  await p.setViewport({ width: 1440, height: 900 });
  await p.goto(BASE + '/product-category/non-stick/', { waitUntil: 'networkidle2', timeout: 90000 });
  await sleep(2500);
  const link = await p.evaluate(() => {
    const anchors = Array.from(document.querySelectorAll('a')).filter(a =>
      a.href && a.href.includes('/product/') && a.href.startsWith('https://proj.leo9studio.in')
    );
    return anchors[0]?.href || null;
  });
  await p.close();
  return link;
}

(async () => {
  const browser = await puppeteer.launch({ headless: 'new', args: ['--no-sandbox'] });

  const prod = await discoverProduct(browser);
  if (!prod) {
    console.error('Could not discover product link, will try fallback search');
  }
  const productUrl = prod || (BASE + '/product/');
  pages.find(p => p.key === 'product').url = productUrl;
  console.log('Product URL:', productUrl);

  for (const pageDef of pages) {
    for (const v of viewports) {
      console.log('--- Capturing', pageDef.key, v.name);
      try { await capturePage(browser, pageDef, v); }
      catch (e) { console.error('FAILED', pageDef.key, v.name, e.message); }
    }
  }
  await browser.close();
  fs.writeFileSync(path.join(OUT, 'urls.json'), JSON.stringify(
    Object.fromEntries(pages.map(p => [p.key, p.url])), null, 2));
  console.log('DONE');
})().catch(e => { console.error(e); process.exit(1); });
