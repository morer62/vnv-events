const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const base = process.env.VNV_IMMERSIVE_QA_BASE || 'https://vnvevents.com';
const route = '/immersive-event-experiences/';

(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    for (const width of [390, 1440]) {
      const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      const response = await page.goto(base + route, { waitUntil: 'networkidle' });
      assert.equal(response.status(), 200);
      assert.equal(await page.locator('main h1').count(), 1);
      assert.equal(await page.locator('main h1').innerText(), 'Immersive Event Experiences');
      assert.equal(await page.locator('link[rel="canonical"]').getAttribute('href'), base + route);
      assert.match(await page.locator('.vnv-division-hero').innerText(), /Photo rooms from \$1,000\./);
      assert.doesNotMatch(await page.locator('.vnv-division-hero').innerText(), /Concept image/i);
      const titles = await page.locator('.vnv-division-card h3').allInnerTexts();
      assert.deepEqual(titles, ['Mirror Room', 'Magazine Cover Set', 'Tropical Garden Room', 'Brand Lounge']);
      const cards = page.locator('.vnv-division-card');
      for (const card of await cards.all()) {
        assert.equal(new URL(await card.getAttribute('href'), base).pathname, '/product/immersive-photo-rooms');
        assert.doesNotMatch(await card.innerText(), /Concept image/i);
        await card.scrollIntoViewIfNeeded();
        assert(await card.locator('img').evaluate(async img => { await img.decode(); return img.naturalWidth === 1600; }));
        if (width === 390) assert((await card.boundingBox()).height <= 220, 'Mobile card exceeds 220px');
      }
      assert(await page.locator('.vnv-division-hero__image').evaluate(async img => { await img.decode(); return img.naturalWidth === 1600; }));
      const faq = page.locator('.vnv-offer__faq details');
      assert.equal(await faq.count(), 5);
      await faq.first().locator('summary').click();
      assert.equal(await faq.first().getAttribute('open'), '');
      const schemas = (await page.locator('script[type="application/ld+json"]').allTextContents()).map(JSON.parse);
      assert(schemas.flatMap(item => item['@graph'] || [item]).some(item => item['@type'] === 'FAQPage' && item.mainEntity.length === 5));
      await page.locator('.vnv-division-hero [data-vnv-open-request]').click();
      assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false');
      assert(await page.locator('#vnvRequestModal [data-service-key="immersive-experiences"]').getAttribute('aria-pressed') === 'true');
      const metrics = await page.evaluate(() => ({ width: innerWidth, documentWidth: document.documentElement.scrollWidth }));
      assert(metrics.documentWidth <= metrics.width + 1, `Horizontal overflow: ${JSON.stringify(metrics)}`);
      assert.deepEqual(errors, []);
      await page.close();
      console.log(`PASS Immersive Event Experiences ${width}px`);
    }
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
