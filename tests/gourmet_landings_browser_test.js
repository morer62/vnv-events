const { chromium } = require('playwright');
const assert = require('node:assert/strict');

const base = process.env.GOURMET_QA_BASE || 'http://localhost:8765/index.php?url=';
const services = {
  'corporate-catering-south-florida': ['corporate-catering', 'Corporate Catering'],
  'pasta-station-catering-south-florida': ['pasta-station', 'Pasta Station'],
  'appetizer-catering-south-florida': ['appetizers', 'Appetizers'],
  'crepes-catering-south-florida': ['crepes-station', 'Crepes Station'],
  'taco-station-catering-south-florida': ['taco-station', 'Taco Station'],
  'pizza-station-catering-south-florida': ['pizza-station', 'Pizza Station'],
  'paella-catering-south-florida': ['paella-station', 'Paella Station'],
  'shawarma-station-catering-south-florida': ['shawarma-station', 'Shawarma Station'],
  'artisan-burger-station-south-florida': ['artisan-burger-station', 'Artisan Burger Station'],
};
const modes = {
  organic: {},
  paid: { gclid: 'QA-GOOGLE-CLICK' },
};

function pageUrl(route, params = {}) {
  const url = new URL(base);
  if (url.searchParams.has('url') || base.endsWith('url=')) {
    url.searchParams.set('url', route);
  } else {
    url.pathname = `${url.pathname.replace(/\/?$/, '/')}${route}/`;
  }
  for (const [key, value] of Object.entries(params)) url.searchParams.set(key, value);
  return url.toString();
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  let checked = 0;
  try {
    for (const [route, [serviceKey, serviceName]] of Object.entries(services)) {
      for (const [mode, params] of Object.entries(modes)) {
        for (const viewport of [{ width: 390, height: 844 }, { width: 1440, height: 900 }]) {
          const context = await browser.newContext({ viewport });
          const page = await context.newPage();
          const response = await page.goto(pageUrl(route, params), { waitUntil: 'domcontentloaded' });
          const label = `${route} / ${mode} / ${viewport.width}`;
          assert.equal(response.status(), 200, `${label}: HTTP status`);
          assert.equal(await page.locator('h1').count(), 1, `${label}: one H1`);
          assert.equal(await page.locator('form[data-cl-form], form[data-cs-form]').count(), 0, `${label}: retired form remains`);
          assert.equal(await page.locator('#vnvRequestModal').count(), 1, `${label}: New Request modal missing`);
          assert.equal(await page.locator('.cl-hero [data-vnv-open-request]').getAttribute('data-vnv-request-service'), serviceKey, `${label}: wrong service key`);
          assert.equal(await page.locator('link[rel="canonical"]').getAttribute('href'), `https://vnvevents.com/${route}/`, `${label}: canonical mismatch`);
          assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), true, `${label}: horizontal overflow`);
          assert.equal(await page.locator('.vnvx-header').count(), mode === 'paid' ? 0 : 1, `${label}: Ads navigation visibility mismatch`);
          assert(await page.locator('a[href="tel:+13052045427"]').count(), `${label}: phone CTA missing`);
          assert(await page.locator('a[data-cl-whatsapp]').count(), `${label}: WhatsApp CTA missing`);
          await page.locator('.cl-hero [data-vnv-open-request]').click();
          assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false', `${label}: modal did not open`);
          assert((await page.locator('#vnvSelectedServicesInput').inputValue()).includes(serviceName), `${label}: service not preselected`);
          assert.equal(await page.locator(`#vnvRequestModal [data-service-key="${serviceKey}"]`).getAttribute('aria-pressed'), 'true', `${label}: selected service not highlighted`);
          assert.equal(await page.locator('#vnvRequestForm').evaluate(form => new FormData(form).get('gourmet_campaign[gclid]')), params.gclid || null, `${label}: missing or stale click`);
          await page.keyboard.press('Escape');
          assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'true', `${label}: modal did not close`);
          if (mode === 'paid') {
            const cookie = (await context.cookies()).find(item => item.name === 'vnv_gclid');
            assert.equal(cookie?.value, 'QA-GOOGLE-CLICK', `${label}: click attribution cookie missing`);
          }
          checked++;
          await context.close();
        }
      }
    }

    for (const mode of Object.keys(modes)) {
      const context = await browser.newContext({ viewport: { width: 390, height: 844 } });
      const page = await context.newPage();
      const route = 'catering-stations-south-florida';
      const response = await page.goto(pageUrl(route, modes[mode]), { waitUntil: 'domcontentloaded' });
      assert.equal(response.status(), 200, `${route} / ${mode}: HTTP status`);
      assert.equal(await page.locator('form[data-cs-form]').count(), 0, `${route} / ${mode}: retired form remains`);
      assert.equal(await page.locator('#vnvRequestModal').count(), 1, `${route} / ${mode}: New Request modal missing`);
      await page.locator('[data-vnv-open-request]:visible').first().click();
      assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false', `${route} / ${mode}: modal did not open`);
      assert(await page.locator('a[href="tel:+13052045427"]').count(), `${route} / ${mode}: phone CTA missing`);
      assert.equal(await page.locator('#vnvRequestForm').evaluate(form => new FormData(form).get('gourmet_campaign[gclid]')), modes[mode].gclid || null, `${route}: wrong click`);
      if (mode === 'paid') {
        assert(await page.locator('a[data-cs-whatsapp]').count(), `${route} / ${mode}: WhatsApp CTA missing`);
        await page.goto(pageUrl('corporate-catering-south-florida', { wbraid: 'QA-SECOND' }), { waitUntil: 'domcontentloaded' });
        const clickFields = () => page.locator('#vnvRequestForm').evaluate(form =>
          Array.from(new FormData(form)).filter(([key]) => key.startsWith('gourmet_campaign[')));
        assert.deepEqual(await clickFields(), [['gourmet_campaign[wbraid]', 'QA-SECOND']]);
        await page.goto(pageUrl(route), { waitUntil: 'domcontentloaded' });
        assert.deepEqual(await clickFields(), [['gourmet_campaign[wbraid]', 'QA-SECOND']]);
        await page.goto(pageUrl(route, { vnv_test: '1', gclid: 'QA-IGNORED' }), { waitUntil: 'domcontentloaded' });
        assert.deepEqual(await clickFields(), [['gourmet_campaign[vnv_test]', '1']]);
        await page.goto(pageUrl(route, { utm_source: 'instagram' }), { waitUntil: 'domcontentloaded' });
        assert.deepEqual(await clickFields(), [['gourmet_campaign[utm_source]', 'instagram']]);
      }
      checked++;
      await context.close();
    }
    for (const params of Object.values(modes)) {
      for (const width of [360, 1440]) {
        const ctx = await browser.newContext({ viewport: { width, height: 860 } });
        const page = await ctx.newPage();
        const route = 'large-event-catering-south-florida';
        const response = await page.goto(pageUrl(route, params), { waitUntil: 'domcontentloaded' });
        assert.equal(response.status(), 200);
        assert.equal(await page.locator('link[rel="canonical"]').getAttribute('href'), 'https://vnvevents.com/' + route + '/');
        assert.equal(await page.locator('h1').count(), 1);
        assert.equal(await page.locator('#vnvRequestForm [name=form_source]').inputValue(), 'gourmet_large_events');
        assert.equal(await page.locator('#vnv_guest_count').inputValue(), '');
        assert.equal(await page.locator('.le-picks button').count(), 4);
        for (const name of ['Brunches', 'Galas & fundraisers', 'Weddings & social events', 'Corporate events']) {
          const choice = page.getByRole('button', { name, exact: true });
          await choice.click();
          assert.equal(await choice.getAttribute('aria-pressed'), 'true');
          assert.equal(await page.locator('.le-format:visible').count(), 1);
          assert.equal(await page.locator('.le-format:visible').getAttribute('id'), await choice.getAttribute('aria-controls'));
        }
        await page.locator('.le-format:visible [data-le-format]').click();
        assert.equal(await page.locator('#vnv_details').inputValue(), 'Event format: Corporate event');
        await page.keyboard.press('Escape');
        if (await page.locator('.le-more').count()) {
          const cards = page.locator('#le-menu [data-station-card]');
          assert.equal(await page.locator('#le-menu [data-station-card]:visible').count(), 3);
          await page.locator('.le-more').click();
          assert.equal(await page.locator('#le-menu [data-station-card]:visible').count(), await cards.count());
          await page.locator('.le-more').click();
        }
        await page.locator('[data-guests="300"]').click();
        await page.locator('#cs-window').selectOption('60');
        assert.equal(await page.locator('#cs-rate').textContent(), '5 guests per minute');
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1));
        await page.locator('#cs-plan-quote').click();
        assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false');
        assert.equal(await page.locator('#vnv_guest_count').inputValue(), '300');
        assert((await page.locator('#vnvSelectedServicesInput').inputValue()).includes('Catering'));
        assert((await page.locator('#vnv_details').inputValue()).includes('60 minutes'));
        assert((await page.locator('#vnv_details').inputValue()).includes('Event format: Corporate event'));
        assert.equal(await page.locator('#vnvRequestForm').evaluate(f => new FormData(f).get('gourmet_campaign[gclid]')), params.gclid || null);
        await ctx.close();
        checked++;
      }
    }
  } finally {
    await browser.close();
  }
  console.log(`Gourmet New Request QA OK: ${checked} landing/mode/viewport checks`);
})().catch(error => {
  console.error(error);
  process.exitCode = 1;
});
