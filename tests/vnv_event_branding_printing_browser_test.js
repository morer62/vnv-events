const assert = require('node:assert/strict');
const path = require('node:path');
const os = require('node:os');
const { chromium } = require('playwright');

const base = process.env.VNV_BRANDING_QA_BASE || 'https://vnvevents.com';
const route = '/event-branding-printing-south-florida/';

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
      assert.equal(await page.locator('main h1').innerText(), 'Event Branding & Printing');
      assert.equal(await page.locator('link[rel="canonical"]').getAttribute('href'), base + route);
      assert.match(await page.locator('.vnv-division-hero__image').getAttribute('src'), /printed-photo-op-concept-v2\.webp/);
      assert.match(await page.locator('meta[property="og:image"]').getAttribute('content'), /printed-photo-op-concept-v2\.webp/);
      assert.deepEqual(await page.locator('.vnv-division-card h3').allInnerTexts(), [
        'Printed Photo Ops', 'Custom Neon Signs', 'Welcome Boards & Seating Charts', 'Dance Floor Wraps',
      ]);
      const cards = page.locator('.vnv-division-card');
      for (const card of await cards.all()) {
        await card.scrollIntoViewIfNeeded();
        assert(await card.locator('img').evaluate(async img => { await img.decode(); return img.naturalWidth > 0; }));
        if (width === 390) assert((await card.boundingBox()).height <= 220, 'Mobile card exceeds 220px');
      }
      assert.match(await cards.nth(0).innerText(), /From \$450/);
      assert.match(await cards.nth(0).locator('img').getAttribute('src'), /printed-photo-op-concept-v2\.webp/);
      assert.match(await cards.nth(1).innerText(), /Small \$250, Medium \$450, Large \$750/);
      assert.match(await cards.nth(2).innerText(), /From \$120/);
      assert.match(await cards.nth(3).innerText(), /8x8 \$600, 10x10 \$800/);
      assert.equal(new URL(await cards.nth(0).getAttribute('href'), base).pathname, '/product/printed-photo-op-backdrop-floor-graphic');
      const faq = page.locator('.vnv-offer__faq details');
      assert.equal(await faq.count(), 8);
      await faq.nth(6).locator('summary').click();
      assert.match(await faq.nth(6).locator('p').innerText(), /confirm scope and any fee/);
      const printer = faq.filter({ has: page.getByText('Who prints your pieces?', { exact: true }) });
      await printer.locator('summary').click();
      const printerAnswer = 'Our partner Signs Almonte in Sunrise, FL. We design and install; they produce.';
      assert.equal(await printer.locator('p').innerText(), printerAnswer);
      const schemas = (await page.locator('script[type="application/ld+json"]').allTextContents()).map(JSON.parse);
      const graph = schemas.flatMap(item => item['@graph'] || [item]);
      assert(graph.some(item => item['@type'] === 'Service' && item.name === 'Event Branding & Printing'));
      const faqSchema = graph.find(item => item['@type'] === 'FAQPage');
      assert.equal(faqSchema.mainEntity.length, 8);
      assert.equal(faqSchema.mainEntity.find(item => item.name === 'Who prints your pieces?').acceptedAnswer.text, printerAnswer);
      assert.equal(await page.locator('meta[property="og:image:alt"]').getAttribute('content'), 'Concept image of a custom printed backdrop, fabric drape and floor graphic at a South Florida event');
      await page.locator('.vnv-division-hero [data-vnv-open-request]').click();
      assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false');
      await page.locator('#vnvRequestModal .vnv-request-modal__close').click();
      const metrics = await page.evaluate(() => ({ width: innerWidth, documentWidth: document.documentElement.scrollWidth }));
      assert(metrics.documentWidth <= metrics.width + 1, `Horizontal overflow: ${JSON.stringify(metrics)}`);
      assert.deepEqual(errors, []);
      await page.screenshot({ path: path.join(os.tmpdir(), `vnv-event-branding-${width}.png`), fullPage: true });
      await page.close();
      console.log(`PASS Event Branding & Printing ${width}px`);
    }
    const page = await browser.newPage();
    for (const productRoute of ['/product/printed-photo-op-backdrop-floor-graphic', '/product-category/event-branding-printing/', '/store-categories/']) {
      const productResponse = await page.goto(base + productRoute, { waitUntil: 'domcontentloaded' });
      assert.equal(productResponse.status(), 200, `${productRoute} should be public`);
      assert.match(await page.locator('body').innerText(), /Printed Photo Op/, `${productRoute} should show the new product`);
    }
    await page.goto(base + '/services/visual-experiences/', { waitUntil: 'domcontentloaded' });
    const card = page.locator('.vnv-division-services .vnv-division-card').filter({ has: page.locator('h3', { hasText: 'Event Branding & Printing' }) });
    assert.equal(new URL(await card.getAttribute('href'), base).pathname, route);
    await page.close();
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
