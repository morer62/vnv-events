const { chromium } = require('playwright');
const assert = require('node:assert/strict');

const base = process.env.VNV_PRODUCTION_QA_BASE || 'http://127.0.0.1:8787';
const viewports = [320, 390, 768, 1024, 1440];

(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    for (const width of viewports) {
      const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
      const response = await page.goto(base + '/event-production', { waitUntil: 'networkidle' });
      assert.equal(response.status(), 200, `${width}px: production page status`);
      assert.equal(await page.locator('.vp-ladder__card').count(), 4, `${width}px: four ladder steps`);
      assert.equal(await page.locator('.vp-price-table tbody tr').count(), 4, `${width}px: four price tiers`);
      assert.equal(await page.locator('.vp-format-grid article').count(), 4, `${width}px: four production formats`);
      assert.equal(await page.locator('.vp-format-grid article a').count(), 4, `${width}px: four format buttons`);
      if (width === 390) {
        const destinations = ['/corporate-events', '/nonprofit-partnerships', '/sponsor-activation-production', '/event-planners'];
        const links = await page.locator('.vp-format-grid article a').evaluateAll(elements => elements.map(link => new URL(link.href).pathname.replace(/\/$/, '')));
        assert.deepEqual(links, destinations, 'format buttons preserve destinations');
        const images = page.locator('.vp-format-grid article img');
        for (let index = 0; index < await images.count(); index++) {
          await images.nth(index).scrollIntoViewIfNeeded();
          await images.nth(index).evaluate(image => image.decode());
        }
        assert.deepEqual(await images.evaluateAll(elements => elements.filter(image => !image.naturalWidth).map(image => image.src)), [], 'format images load');
      }

      const layout = await page.evaluate(() => ({
        documentWidth: document.documentElement.scrollWidth,
        viewportWidth: innerWidth,
        steps: [...document.querySelectorAll('.vp-ladder__card')].map(card => card.getBoundingClientRect().top),
        guestHeaderWidth: document.querySelector('.vp-price-table tbody th').getBoundingClientRect().width,
        priceRowWidth: document.querySelector('.vp-price-table tbody tr').getBoundingClientRect().width,
        formatButtons: [...document.querySelectorAll('.vp-format-grid article a')].map(button => button.getBoundingClientRect().top),
      }));
      assert(layout.documentWidth <= layout.viewportWidth + 1, `${width}px: horizontal overflow`);
      if (width < 1100) {
        assert(layout.steps.every((top, index) => index === 0 || top > layout.steps[index - 1]), `${width}px: mobile ladder order`);
      } else {
        assert(layout.steps.every((top, index) => index === 0 || top < layout.steps[index - 1]), `${width}px: desktop rising staircase`);
      }
      if (width <= 900) {
        assert(layout.guestHeaderWidth >= layout.priceRowWidth - 4, `${width}px: guest tier header fills card`);
      }
      if (width >= 1100) {
        assert(layout.formatButtons.every(top => Math.abs(top - layout.formatButtons[0]) < 2), `${width}px: format buttons align`);
      }

      const notes = page.locator('.vp-pricing-notes');
      assert.equal(await notes.count(), 1, `${width}px: pricing notes available`);
      assert.equal(await notes.getAttribute('open'), null, `${width}px: pricing notes initially collapsed`);
      await notes.locator('summary').click();
      assert.notEqual(await notes.getAttribute('open'), null, `${width}px: pricing notes expand`);

      if (width === 390 || width === 1440) {
        await page.locator('.vp-ladder__card--featured [data-vnv-open-request]').click();
        assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false', `${width}px: request modal opens`);
      }
      console.log(`${width}px: ladder, prices, notes and layout passed`);
      await page.close();
    }

    const planner = await browser.newPage({ viewport: { width: 390, height: 844 } });
    const response = await planner.goto(base + '/event-planners', { waitUntil: 'networkidle' });
    assert.equal(response.status(), 200, 'shared planner page status');
    assert.equal(await planner.locator('.vp-price-table tbody tr').count(), 4, 'shared planner price tiers');
    assert(await planner.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'shared planner mobile overflow');
    await planner.close();
    console.log('Shared planner table passed');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
