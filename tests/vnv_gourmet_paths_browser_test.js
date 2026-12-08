const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');

const base = process.env.VNV_GOURMET_QA_BASE || 'https://vnvevents.com';
const output = process.env.VNV_GOURMET_QA_OUTPUT || path.join(os.tmpdir(), 'vnv-gourmet-paths-qa');
const expected = [
  '/vnv-gourmet/#menu-services',
  '/catering-stations-south-florida/',
  '/corporate-boxed-meals-south-florida/',
  '/gourmet-to-go',
  '/bar-bartending-services-south-florida/',
  '/event-staffing/',
];

(async () => {
  fs.mkdirSync(output, { recursive: true });
  const browser = await chromium.launch({ headless: true });
  try {
    for (const [name, width, height] of [['iphone-390', 390, 844], ['desktop-1440', 1440, 900]]) {
      const page = await browser.newPage({ viewport: { width, height }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
      const response = await page.goto(base + '/vnv-gourmet/', { waitUntil: 'networkidle' });
      assert.equal(response.status(), 200);
      const cards = page.locator('.gourmet-path-grid .gourmet-path');
      assert.equal(await cards.count(), 6, `${name}: card count`);
      for (let i = 0; i < expected.length; i += 1) {
        const card = cards.nth(i);
        const target = new URL(await card.getAttribute('href'), base + '/vnv-gourmet/');
        assert.equal(target.pathname + target.hash, expected[i], `${name}: destination ${i}`);
        assert((await card.locator('h3').innerText()).trim(), `${name}: card title ${i}`);
        assert((await card.locator('p').innerText()).trim(), `${name}: card copy ${i}`);
        await card.scrollIntoViewIfNeeded();
        assert.equal(await card.locator('img').evaluate(img => img.complete && img.naturalWidth > 0), true, `${name}: image ${i}`);
        if (width === 390) {
          assert((await card.boundingBox()).height <= 220, `${name}: card too tall ${i}`);
        }
      }
      const widthInfo = await page.evaluate(() => [document.documentElement.scrollWidth, innerWidth]);
      if (widthInfo[0] > widthInfo[1] + 1) {
        const offenders = await page.evaluate(() => [...document.querySelectorAll('body *')]
          .filter(el => el.getBoundingClientRect().right > innerWidth + 1 && getComputedStyle(el).position !== 'fixed')
          .slice(0, 10)
          .map(el => `${el.tagName.toLowerCase()}.${String(el.className).replace(/\s+/g, '.')}`));
        const rootMetrics = await page.evaluate(() => Object.fromEntries(['html', 'body', 'main'].map(selector => {
          const el = document.querySelector(selector);
          const rect = el.getBoundingClientRect();
          return [selector, { left: rect.left, right: rect.right, width: rect.width, clientWidth: el.clientWidth, scrollWidth: el.scrollWidth, padding: getComputedStyle(el).padding }];
        })));
        throw new Error(`${name}: horizontal overflow ${widthInfo}; ${JSON.stringify(rootMetrics)}; ${offenders.join(', ')}`);
      }
      await page.waitForTimeout(250);
      await page.locator('.gourmet-paths').screenshot({ path: path.join(output, `gourmet-paths-${name}.png`) });
      await page.close();
      console.log(`${name}: six linked cards, images, copy and layout verified`);
    }
    for (const route of ['/services/gourmet-hospitality/', '/services/visual-experiences/', '/services/entertainment-media/', '/services/planning-coordination/']) {
      const response = await browser.newPage().then(async page => {
        const result = await page.goto(base + route, { waitUntil: 'domcontentloaded' });
        assert.equal(await page.getByText('From our recent events').count(), 0, `${route}: obsolete proof strip`);
        await page.close();
        return result;
      });
      assert.equal(response.status(), 200, `${route}: HTTP status`);
    }
  } finally {
    await browser.close();
  }
})().catch(error => {
  console.error(error);
  process.exitCode = 1;
});
