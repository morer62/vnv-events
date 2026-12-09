const assert = require('node:assert/strict');
const path = require('node:path');
const os = require('node:os');
const { chromium } = require('playwright');

const base = process.env.VNV_DIVISION_QA_BASE || 'https://vnvevents.com';
const photo = '/assets/images/case-studies/victoria-venezuela-2026-P4049.webp';

(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    for (const width of [390, 1440]) {
      const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      const response = await page.goto(base + '/services/entertainment-media/', { waitUntil: 'networkidle' });
      assert.equal(response.status(), 200);
      const hero = page.locator('.vnv-division-hero__image');
      assert.equal(new URL(await hero.getAttribute('src'), base).pathname, photo);
      assert.equal(await hero.getAttribute('alt'), 'VNV Events DJ mixing music at the Victoria Venezuela Foundation golf tournament');
      assert(await hero.evaluate(async img => { await img.decode(); return img.naturalWidth === 1600; }));
      assert((await page.locator('meta[property="og:image"]').getAttribute('content')).endsWith(photo));
      const widthCheck = await page.evaluate(() => [document.documentElement.scrollWidth, innerWidth]);
      assert(widthCheck[0] <= widthCheck[1] + 1, `Horizontal overflow at ${width}px`);
      await page.screenshot({ path: path.join(os.tmpdir(), `vnv-entertainment-dj-${width}.png`), fullPage: false });
      await page.close();
      console.log(`PASS Entertainment DJ hero ${width}px`);
    }
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
