const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');

const base = process.env.VNV_RICH_QA_BASE || 'http://127.0.0.1:8787';
const output = process.env.VNV_RICH_QA_OUTPUT || path.join(os.tmpdir(), 'vnv-block-a-qa-20261207');
const routes = [
  ['brunch', '/brunch-stations-south-florida/'],
  ['dessert', '/dessert-station-catering-south-florida/'],
];

(async () => {
  fs.mkdirSync(output, { recursive: true });
  const browser = await chromium.launch({ headless: true });
  try {
    for (const [size, width, height] of [['mobile', 390, 844], ['desktop', 1440, 900]]) {
      const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
      const reference = await context.newPage();
      const referenceResponse = await reference.goto(base + '/pasta-station-catering-south-florida/', { waitUntil: 'networkidle' });
      assert.equal(referenceResponse.status(), 200, `Pasta ${size}: reference HTTP status`);
      await reference.screenshot({ path: path.join(output, `pasta-reference-${size}.png`), fullPage: true });
      await reference.close();
      for (const [name, route] of routes) {
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const response = await page.goto(base + route, { waitUntil: 'networkidle' });
        assert.equal(response.status(), 200, `${name} ${size}: HTTP status`);
        assert.equal(await page.locator('main h1').count(), 1, `${name} ${size}: H1`);
        assert.equal(await page.locator('main .vnv-service-card--link').count(), 3, `${name} ${size}: related links`);
        assert.equal(await page.locator('main .vnv-service-faq article').count(), 3, `${name} ${size}: FAQs`);
        assert.equal(await page.locator('script[type="application/ld+json"]').count() > 0, true, `${name} ${size}: schema`);
        assert((await page.locator('link[rel="canonical"]').getAttribute('href')).endsWith(route), `${name} ${size}: canonical path`);
        const layout = await page.evaluate(() => ({
          width: document.documentElement.scrollWidth,
          viewport: innerWidth,
          hero: document.querySelector('.vnv-service-hero').getBoundingClientRect().height,
          brokenImages: [...document.querySelectorAll('main img')].filter(img => !img.complete || img.naturalWidth === 0).map(img => img.src),
        }));
        assert(layout.width <= layout.viewport + 1, `${name} ${size}: overflow ${JSON.stringify(layout)}`);
        assert.deepEqual(layout.brokenImages, [], `${name} ${size}: broken images`);
        if (size === 'mobile') assert(layout.hero <= height * .7 + 1, `${name}: mobile hero exceeds 70vh`);
        assert.deepEqual(errors, [], `${name} ${size}: browser errors`);
        await page.screenshot({ path: path.join(output, `${name}-${size}.png`), fullPage: true });
        await page.locator('main [data-vnv-open-request]').first().click();
        assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false', `${name} ${size}: request modal`);
        await page.close();
      }
      await context.close();
    }
  } finally {
    await browser.close();
  }
  console.log(`Block A rich landing browser QA passed. Screenshots: ${output}`);
})().catch(error => { console.error(error); process.exit(1); });
