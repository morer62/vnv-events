const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');

const base = process.env.VNV_DIVISION_QA_BASE || 'https://vnvevents.com';
const routes = [
  ['gourmet', '/services/gourmet-hospitality/', 6],
  ['visual', '/services/visual-experiences/', 8],
  ['media', '/services/entertainment-media/', 7],
  ['planning', '/services/planning-coordination/', 4],
];
const viewports = [
  ['mobile-360', 360, 740],
  ['mobile-390', 390, 844],
  ['desktop', 1440, 900],
];

(async () => {
  const browser = await chromium.launch({ headless: true });
  const captures = path.join(os.tmpdir(), 'vnv-division-qa-20261206');
  fs.mkdirSync(captures, { recursive: true });
  for (const [viewport, width, height] of viewports) {
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: 1 });
    for (const [name, route, count] of routes) {
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      const response = await page.goto(base + route, { waitUntil: 'networkidle' });
      assert.equal(response.status(), 200, `${name} ${viewport}: HTTP status`);
      assert.equal(await page.locator('main h1').count(), 1, `${name} ${viewport}: H1 count`);
      assert.equal(await page.locator('.vnv-division-services .vnv-division-card').count(), count, `${name} ${viewport}: service count`);
      assert.equal(await page.locator('main [data-vnv-open-request]').count(), 2, `${name} ${viewport}: CTA count`);
      assert.equal(await page.locator('.vnv-division-card__price').count(), 0, `${name} ${viewport}: prices`);
      assert.equal(await page.locator('link[rel="canonical"]').getAttribute('href'), base + route, `${name} ${viewport}: canonical`);
      assert((await page.locator('meta[name="description"]').getAttribute('content') || '').length > 50, `${name} ${viewport}: meta description`);
      assert((await page.locator('meta[property="og:image"]').getAttribute('content') || '').includes('/assets/images/'), `${name} ${viewport}: social image`);
      const layout = await page.evaluate(() => ({
        documentWidth: document.documentElement.scrollWidth,
        viewportWidth: innerWidth,
        heroHeight: document.querySelector('.vnv-division-hero').getBoundingClientRect().height,
        servicesTop: document.querySelector('#division-services').getBoundingClientRect().top,
        brokenImages: [...document.querySelectorAll('main img')].filter(img => !img.complete || img.naturalWidth === 0).map(img => img.src),
      }));
      assert(layout.documentWidth <= layout.viewportWidth + 1, `${name} ${viewport}: horizontal overflow ${JSON.stringify(layout)}`);
      assert.deepEqual(layout.brokenImages, [], `${name} ${viewport}: broken images`);
      assert.deepEqual(errors, [], `${name} ${viewport}: browser errors`);
      await page.locator('.vnv-division-hero [data-vnv-open-request]').click();
      await assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false', `${name} ${viewport}: request modal opens`);
      await page.locator('#vnvRequestModal .vnv-request-modal__close').click();
      if (name === 'gourmet' || viewport === 'mobile-390') {
        await page.screenshot({ path: path.join(captures, `${name}-${viewport}.png`), fullPage: false });
      }
      console.log(`${name} ${viewport}: hero ${Math.round(layout.heroHeight)}px, services y=${Math.round(layout.servicesTop)}px, no overflow`);
      await page.close();
    }
    await context.close();
  }
  await browser.close();
  console.log(`Screenshots: ${captures}`);
})().catch(error => { console.error(error); process.exitCode = 1; });
