const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');

const base = process.env.VNV_DIVISION_QA_BASE || 'https://vnvevents.com';
const canonicalBase = process.env.VNV_DIVISION_QA_CANONICAL_BASE || 'https://vnvevents.com';
const routes = [
  ['gourmet', '/services/gourmet-hospitality/', 6],
  ['visual', '/services/visual-experiences/', 4],
  ['media', '/services/entertainment-media/', 7],
  ['planning', '/services/planning-coordination/', 4],
];
const cardTargets = {
  visual: {
    'Décor & Floral Design': '/vnv-deco-flowers/',
    'Set & Space Design': '/product-category/backdrops-scenic-design/',
    'Event Branding & Printing': '/product-category/event-branding-printing/',
  },
  media: {
    'Photo Booth Experiences': '/photo-booth-rental-video-photography-services-in-south-florida/',
    Photography: '/photo-booth-rental-video-photography-services-in-south-florida/',
    Videography: '/photo-booth-rental-video-photography-services-in-south-florida/',
  },
  planning: {
    'Logistics & Infrastructure': '/party-tents-and-event-rental-services-in-south-florida/',
  },
};
const viewports = [
  ['mobile-360', 360, 740],
  ['mobile-390', 390, 844],
  ['desktop', 1440, 900],
];
const subpillars = [
  ['/vnv-deco-flowers/', '/assets/images/deco1.jpg'],
  ['/photo-booth-rental-video-photography-services-in-south-florida/', '/assets/images/media1.jpg'],
  ['/party-tents-and-event-rental-services-in-south-florida/', '/assets/images/rentals1.jpg'],
];

(async () => {
  const browser = await chromium.launch({ headless: true });
  const captures = process.env.VNV_DIVISION_QA_OUTPUT || path.join(os.tmpdir(), 'vnv-division-qa-20261206');
  fs.mkdirSync(captures, { recursive: true });
  for (const [viewport, width, height] of viewports) {
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
    for (const [name, route, count] of routes) {
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      const response = await page.goto(base + route, { waitUntil: 'networkidle' });
      assert.equal(response.status(), 200, `${name} ${viewport}: HTTP status`);
      assert.equal(await page.locator('main h1').count(), 1, `${name} ${viewport}: H1 count`);
      assert.equal(await page.locator('.vnv-division-services .vnv-division-card').count(), count, `${name} ${viewport}: service count`);
      if (name === 'visual') {
        assert.equal(await page.title(), 'Visual Experiences for South Florida Events | VNV Events', `${name} ${viewport}: title changed`);
        assert((await page.locator('main h1').textContent()).includes('visual experiences'), `${name} ${viewport}: H1 changed`);
        assert.deepEqual(await page.locator('.vnv-division-services .vnv-division-card h3').allTextContents(), [
          'Décor & Floral Design', 'Immersive Experiences', 'Set & Space Design', 'Event Branding & Printing',
        ], `${name} ${viewport}: card order`);
        const columnCount = await page.locator('.vnv-division-services .vnv-division-grid').evaluate(grid => getComputedStyle(grid).gridTemplateColumns.split(' ').length);
        assert.equal(columnCount, width <= 600 ? 1 : 2, `${name} ${viewport}: grid columns`);
        const wizardSections = await page.locator('#vnvRequestModal [data-vnv-subdivision] summary').allTextContents();
        for (const hidden of ['Custom Photo Sets', 'LED & Digital Experiences', 'Lighting & Special Effects', 'Staging & Dance Floors']) {
          assert(!wizardSections.includes(hidden), `${name} ${viewport}: ${hidden} remains in New Request`);
        }
      }
      assert.equal(await page.locator('main [data-vnv-open-request]').count(), 2, `${name} ${viewport}: CTA count`);
      assert.equal(await page.locator('.vnv-division-card__price').count(), 0, `${name} ${viewport}: prices`);
      assert.equal(await page.locator('link[rel="canonical"]').getAttribute('href'), canonicalBase + route, `${name} ${viewport}: canonical`);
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
      if (viewport === 'mobile-390') {
        if (name === 'visual') {
          for (const category of ['led-digital-experiences', 'lighting-special-effects', 'staging-dance-floors']) {
            const redirect = await context.request.get(`${base}/product-category/${category}/`, { maxRedirects: 0 });
            assert.equal(redirect.status(), 301, `${name}: ${category} must redirect permanently`);
            assert.equal(redirect.headers().location, '/services/visual-experiences/', `${name}: ${category} redirect target`);
          }
        }
        for (const [cardName, target] of Object.entries(cardTargets[name] || {})) {
          const card = page.locator('.vnv-division-services .vnv-division-card').filter({ has: page.locator('h3', { hasText: cardName }) });
          assert.equal(await card.getAttribute('href'), base + target, `${name}: ${cardName} target`);
          assert.equal((await context.request.get(base + target)).status(), 200, `${name}: ${cardName} destination`);
        }
        if (name === 'media') assert.equal(await page.getByRole('heading', { name: 'Podcast Production' }).count(), 0);
      }
      await page.locator('.vnv-division-hero [data-vnv-open-request]').click();
      await assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false', `${name} ${viewport}: request modal opens`);
      await page.locator('#vnvRequestModal .vnv-request-modal__close').click();
      if (viewport === 'mobile-390' || viewport === 'desktop') {
        const cardImages = page.locator('.vnv-division-services .vnv-division-card > img');
        for (let index = 0; index < await cardImages.count(); index++) {
          const cardImage = cardImages.nth(index);
          await cardImage.scrollIntoViewIfNeeded();
          await cardImage.evaluate(image => image.decode());
        }
        assert.deepEqual(await cardImages.evaluateAll(images => images.filter(image => image.naturalWidth === 0).map(image => image.src)), [], `${name} ${viewport}: card image loads after scrolling`);
        await page.evaluate(() => window.scrollTo(0, 0));
        await page.waitForTimeout(350);
        await page.screenshot({ path: path.join(captures, `${name}-${viewport}.png`), fullPage: false });
        await page.locator('#division-services').screenshot({ path: path.join(captures, `${name}-${viewport}-cards.png`) });
      }
      console.log(`${name} ${viewport}: hero ${Math.round(layout.heroHeight)}px, services y=${Math.round(layout.servicesTop)}px, no overflow`);
      await page.close();
    }
    await context.close();
  }
  const assetContext = await browser.newContext();
  for (const [route, imagePath] of subpillars) {
    const page = await assetContext.newPage();
    assert.equal((await page.goto(base + route, { waitUntil: 'domcontentloaded' })).status(), 200, `${route}: HTTP status`);
    const ogImage = await page.locator('meta[property="og:image"]').getAttribute('content');
    assert(ogImage.includes(imagePath), `${route}: social image matches hero`);
    assert.equal((await assetContext.request.get(base + imagePath)).status(), 200, `${route}: social image loads`);
    await page.close();
  }
  await assetContext.close();
  await browser.close();
  if (base.startsWith('http://127.0.0.1:')) {
    const response = await fetch(base + '/__vnv_nonexistent_qa_20261207/');
    assert.equal(response.status, 404, 'unknown public URL returns HTTP 404');
  }
  console.log(`Screenshots: ${captures}`);
})().catch(error => { console.error(error); process.exitCode = 1; });
