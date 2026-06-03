const puppeteer = require('puppeteer');
const path = require('path');
const fs = require('fs');

const URL = 'https://proj.leo9studio.in/projects/crystal-wp/';
const OUT = path.join(__dirname, 'audit_shots');
if (!fs.existsSync(OUT)) fs.mkdirSync(OUT, { recursive: true });

const viewports = [
  { name: 'desktop', width: 1440, height: 900 },
  { name: 'tablet',  width: 820,  height: 1180 },
  { name: 'mobile',  width: 390,  height: 844 },
];

const sleep = ms => new Promise(r => setTimeout(r, ms));

async function captureViewport(browser, v) {
  const page = await browser.newPage();
  await page.setViewport({ width: v.width, height: v.height, deviceScaleFactor: 1 });
  await page.goto(URL, { waitUntil: 'networkidle2', timeout: 90000 });
  await sleep(3000);

  const totalHeight = await page.evaluate(() => document.documentElement.scrollHeight);
  console.log(v.name, 'page height', totalHeight);

  // Step through page in viewport-sized chunks; let animations settle each step.
  const step = Math.round(v.height * 0.9);
  let y = 0, idx = 0;
  while (y < totalHeight) {
    await page.evaluate((yy) => window.scrollTo(0, yy), y);
    await sleep(1400);
    const file = path.join(OUT, `${v.name}-${String(idx).padStart(2,'0')}.png`);
    await page.screenshot({ path: file, fullPage: false });
    console.log('saved', file);
    y += step; idx += 1;
    if (idx > 25) break;
  }
  await page.close();
}

(async () => {
  const browser = await puppeteer.launch({
    headless: 'new',
    args: ['--no-sandbox', '--disable-setuid-sandbox'],
  });
  for (const v of viewports) {
    console.log('--- Capturing', v.name);
    await captureViewport(browser, v);
  }
  await browser.close();
  console.log('DONE');
})().catch(e => { console.error(e); process.exit(1); });
