const puppeteer = require('puppeteer');
(async () => {
  const browser = await puppeteer.launch({ headless: 'new', args: ['--no-sandbox'] });
  const page = await browser.newPage();
  await page.goto('https://proj.leo9studio.in/projects/crystal-wp/', { waitUntil: 'networkidle2', timeout: 90000 });
  const links = await page.evaluate(() => {
    return Array.from(document.querySelectorAll('a')).map(a => ({
      href: a.href, text: (a.innerText || '').trim().replace(/\s+/g, ' ').slice(0, 40)
    })).filter(l => l.href.includes('crystal-wp') && !l.href.includes('#'));
  });
  const uniq = [...new Map(links.map(l => [l.href, l])).values()];
  console.log(JSON.stringify(uniq, null, 2));
  await browser.close();
})();
