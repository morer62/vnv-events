const assert = require('node:assert/strict');
const path = require('node:path');
const os = require('node:os');
const { chromium } = require('playwright');

const base = process.env.VNV_SET_SPACE_QA_BASE || 'https://vnvevents.com';
const route = '/set-space-design-south-florida/';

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
      assert.equal(await page.locator('main h1').innerText(), 'Set & Space Design');
      assert.equal(await page.locator('link[rel="canonical"]').getAttribute('href'), base + route);
      assert.deepEqual(await page.locator('.vnv-division-grid--visual .vnv-division-card h3').allInnerTexts(), [
        'Custom Photo Sets', 'Luxury Walls', 'Printed Backdrops', 'Drapes & Ceiling Draping',
      ]);
      const cards = page.locator('.vnv-division-grid--visual .vnv-division-card');
      assert.match(await cards.nth(2).locator('img').getAttribute('src'), /printed-backdrop-natural\.webp$/);
      assert.match(await cards.nth(3).locator('img').getAttribute('src'), /ceiling-draping-natural\.webp$/);
      assert.match(await cards.nth(2).innerText(), /Quoted per project/);
      assert.doesNotMatch(await cards.nth(2).innerText(), /\$\d/);
      assert.equal(await cards.nth(2).locator('small').innerText(), 'Concept image');
      assert.equal(await cards.nth(3).locator('small').innerText(), 'Concept image');
      for (const card of await cards.all()) {
        await card.scrollIntoViewIfNeeded();
        assert(await card.locator('img').evaluate(async img => { await img.decode(); return img.naturalWidth > 0; }));
        if (width === 390) assert((await card.boundingBox()).height <= 220, 'Mobile card exceeds 220px');
      }
      const knowCards = page.locator('.vnv-set-space-know__card');
      assert.equal(await knowCards.count(), 4);
      assert.deepEqual(await knowCards.locator('.vnv-set-space-know__number').allInnerTexts(), ['01', '02', '03', '04']);
      assert.match(await knowCards.nth(0).innerText(), /7 days before the event/);
      assert.match(await knowCards.nth(1).innerText(), /2 hours before guests arrive/);
      assert.equal(new URL(await knowCards.nth(3).locator('a').getAttribute('href'), base).pathname, '/product-category/event-branding-printing/');
      const columns = await page.locator('.vnv-set-space-know__grid').evaluate(node => getComputedStyle(node).gridTemplateColumns.split(' ').length);
      assert.equal(columns, width === 390 ? 1 : 4);
      const whyBottom = (await page.locator('.vnv-division-pillars').boundingBox()).y + (await page.locator('.vnv-division-pillars').boundingBox()).height;
      const knowTop = (await page.locator('#set-know-heading').boundingBox()).y;
      assert(knowTop - whyBottom < 125, 'Excessive gap before booking notes');
      const faq = page.locator('.vnv-offer__faq details');
      assert.equal(await faq.count(), 5);
      await faq.nth(3).locator('summary').click();
      assert.match(await faq.nth(3).locator('p').innerText(), /Not always/);
      const schemas = (await page.locator('script[type="application/ld+json"]').allTextContents()).map(JSON.parse);
      const graph = schemas.flatMap(item => item['@graph'] || [item]);
      assert(graph.some(item => item['@type'] === 'Service' && item.name === 'Set & Space Design'));
      assert(graph.some(item => item['@type'] === 'FAQPage' && item.mainEntity.length === 5));
      assert((await page.locator('main [data-vnv-open-request]').count()) >= 1);
      await page.locator('.vnv-division-hero [data-vnv-open-request]').click();
      assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false');
      await page.locator('#vnvRequestModal .vnv-request-modal__close').click();
      await page.screenshot({ path: path.join(os.tmpdir(), `vnv-set-space-${width}.png`), fullPage: true });
      const metrics = await page.evaluate(() => ({ width: innerWidth, documentWidth: document.documentElement.scrollWidth }));
      assert(metrics.documentWidth <= metrics.width + 1, `Horizontal overflow: ${JSON.stringify(metrics)}`);
      assert.deepEqual(errors, []);
      await page.close();
      console.log(`PASS Set & Space Design ${width}px`);
    }
    const page = await browser.newPage();
    await page.goto(base + '/services/visual-experiences/', { waitUntil: 'domcontentloaded' });
    const card = page.locator('.vnv-division-services .vnv-division-card').filter({ has: page.locator('h3', { hasText: 'Set & Space Design' }) });
    assert.equal(new URL(await card.getAttribute('href'), base).pathname, route);
    await page.close();
    for (const [slug, image] of [
      ['custom-foam-board-or-fabric-backdrops', 'printed-backdrop-natural.webp'],
      ['fabric-ceiling-draping-price-per-linear-foot', 'ceiling-draping-natural.webp'],
    ]) {
      const productPage = await browser.newPage();
      const response = await productPage.goto(`${base}/product/${slug}`, { waitUntil: 'domcontentloaded' });
      assert.equal(response.status(), 200);
      const productImage = productPage.locator('#pp-main-image');
      assert.match(await productImage.getAttribute('src'), new RegExp(`${image.replace('.', '\\.')}($|\\?)`));
      assert(await productImage.evaluate(async img => { await img.decode(); return img.naturalWidth > 0; }));
      if (slug === 'custom-foam-board-or-fabric-backdrops') {
        assert.equal(await productPage.locator('#product-price-display').innerText(), 'Quoted per project');
        const options = productPage.locator('[data-vnv-product-options]');
        assert.doesNotMatch(await options.innerText(), /\$\d/);
        assert(await options.getByRole('link', { name: 'Request a Quote' }).isVisible());
        const schemas = (await productPage.locator('script[type="application/ld+json"]').allTextContents()).map(JSON.parse);
        const product = schemas.flatMap(item => item['@graph'] || [item]).find(item => item['@type'] === 'Product');
        assert(product && !Object.hasOwn(product, 'offers'));
      }
      await productPage.close();
      console.log(`PASS product image ${slug}`);
    }
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
