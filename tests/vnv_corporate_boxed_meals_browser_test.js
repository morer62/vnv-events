const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require(path.resolve(__dirname, '../../vnv-events/node_modules/playwright'));

(async () => {
  const browser = await chromium.launch({ headless: true });
  const output = path.resolve(__dirname, '../artifacts/corporate-boxed-meals');
  fs.mkdirSync(output, { recursive: true });
  try {
    for (const width of [390, 1440]) {
      const page = await browser.newPage({ viewport: { width, height: width === 390 ? 844 : 900 }, deviceScaleFactor: 1 });
      const response = await page.goto('https://vnvevents.com/corporate-boxed-meals-south-florida/?qa=8a4a2129', { waitUntil: 'domcontentloaded' });
      assert.equal(response.status(), 200);
      assert.equal(await page.locator('h1').count(), 1);
      const cards = page.locator('.vnv-offer__concepts .vnv-catalog-card');
      assert.equal(await cards.count(), 3);
      for (let i = 0; i < 3; i++) {
        await cards.nth(i).scrollIntoViewIfNeeded();
        assert((await cards.nth(i).locator('strong').innerText()).includes('$'));
        assert((await cards.nth(i).locator('a').getAttribute('href')).includes('/product/'));
      }
      assert.equal(await page.locator('a[href*="vnv-events-entree-sides-from-18-00-per-guest-min-25"]').count(), 0);
      const metrics = await page.evaluate(() => ({ documentWidth: document.documentElement.scrollWidth, viewportWidth: window.innerWidth }));
      assert(metrics.documentWidth <= metrics.viewportWidth + 1, `horizontal overflow at ${width}: ${JSON.stringify(metrics)}`);
      await page.locator('.vnv-offer__concepts').first().screenshot({ path: path.join(output, `menu-${width}.png`) });
      await page.close();
      console.log(`PASS Corporate Boxed Meals ${width}px`);
    }
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
