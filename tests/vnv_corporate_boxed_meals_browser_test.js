const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const base = process.env.VNV_BOXED_QA_BASE || 'https://vnvevents.com';
const output = process.env.VNV_BOXED_QA_OUTPUT || path.resolve(__dirname, '../artifacts/corporate-boxed-meals');
const expectedFaq = [
  "What's in each box?",
  'Can you handle vegetarian, vegan or seafood?',
  'How far ahead should I order?',
  'Do the meals arrive hot?',
  'Can you serve a full company event?',
  'Which areas do you serve?',
];
const expectedProducts = [
  ['Breakfast & Brunch Box', 'From $79, serves 6.', '/product/appetizer-box-breakfast-brunch'],
  ['Meeting Bites', 'From $79, serves 6.', '/product/appetizer-box'],
  ['Dessert Box', 'From $49, serves 8–12.', '/product/dessert-box'],
];

(async () => {
  fs.mkdirSync(output, { recursive: true });
  const browser = await chromium.launch({ headless: true });
  try {
    for (const width of [320, 390, 1440]) {
      const page = await browser.newPage({ viewport: { width, height: width === 390 ? 844 : 900 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
      const response = await page.goto(base + '/corporate-boxed-meals-south-florida/', { waitUntil: 'networkidle' });
      assert.equal(response.status(), 200);
      assert.equal(await page.title(), 'Corporate Boxed Meals in South Florida | VNV Gourmet');
      assert.equal(await page.locator('main h1').innerText(), 'Lunch for the whole team, one box each');
      assert.equal(await page.locator('.vnv-division-hero__subtitle').innerText(), 'Individually packed meals for meetings, trainings and office events across South Florida. Choose from our ready menu or get one built around your team.');
      assert.equal(await page.locator('[aria-label="Why boxed meals work for teams"] .vnv-division-card').count(), 3);
      const request = page.locator('.vnv-division-hero [data-vnv-open-request]');
      assert.equal(await request.innerText(), 'Request a custom menu');
      assert.equal(await page.locator('.vnv-division-hero a[href^="https://wa.me/"]').count(), 1);
      await request.click();
      assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false', 'existing New Request modal opens');
      await page.locator('#vnvRequestModal .vnv-request-modal__close').click();
      assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'true', 'existing New Request modal closes');
      const ways = page.locator('[aria-labelledby="boxed-ways-heading"] .vnv-division-card');
      assert.equal(await ways.count(), 2);
      assert.match(await ways.nth(0).innerText(), /From \$13\.50 per person\. Pick from our Gourmet To Go menu\./);
      assert.equal(new URL(await ways.nth(0).getAttribute('href'), base).pathname.replace(/\/$/, ''), '/gourmet-to-go');
      assert.match(await ways.nth(1).innerText(), /Order at least 10 days ahead\. Priced per person with your quote\./);
      assert.equal(await ways.nth(1).getAttribute('data-vnv-open-request'), '');
      const table = page.locator('[aria-labelledby="boxed-table-heading"] .vnv-division-card');
      assert.equal(await table.count(), 3);
      for (let i = 0; i < expectedProducts.length; i += 1) {
        assert.equal(await table.nth(i).locator('h3').innerText(), expectedProducts[i][0]);
        assert.equal(await table.nth(i).locator('.vnv-division-card__body > span:not(.vnv-division-card__arrow)').innerText(), expectedProducts[i][1]);
        assert.equal(new URL(await table.nth(i).getAttribute('href'), base).pathname, expectedProducts[i][2]);
      }
      assert.equal(await page.locator('[aria-labelledby="boxed-know-heading"] li').count(), 6);
      const faq = page.locator('.vnv-offer__faq details');
      assert.deepEqual(await faq.locator('summary').allInnerTexts(), expectedFaq);
      const schema = await page.locator('script[type="application/ld+json"]').allTextContents();
      const faqSchema = schema.map(value => JSON.parse(value)).find(value => value['@type'] === 'FAQPage');
      assert(faqSchema, 'FAQ JSON-LD missing');
      assert.deepEqual(faqSchema.mainEntity.map(item => item.name), expectedFaq);
      for (let i = 0; i < expectedFaq.length; i += 1) {
        assert.equal(faqSchema.mainEntity[i].acceptedAnswer.text, await faq.nth(i).locator('p').textContent());
      }
      for (const tag of ['h1', 'h2']) {
        const font = await page.locator(`main ${tag}`).first().evaluate(el => ({ family: getComputedStyle(el).fontFamily, weight: getComputedStyle(el).fontWeight }));
        assert.match(font.family, /Playfair Display/);
        assert.equal(font.weight, '500');
      }
      for (const card of await page.locator('.vnv-division-card').all()) {
        const font = await card.locator('h3').evaluate(el => ({ family: getComputedStyle(el).fontFamily, weight: getComputedStyle(el).fontWeight, decoration: getComputedStyle(el).textDecorationLine }));
        assert.match(font.family, /Plus Jakarta Sans/);
        assert.equal(font.weight, '500');
        assert.equal(font.decoration, 'none');
        if (width <= 390) assert((await card.boundingBox()).height <= 220, `mobile card exceeds 220px at ${width}`);
        await card.scrollIntoViewIfNeeded();
        assert(await card.locator('img').evaluate(async image => {
          await image.decode();
          return image.naturalWidth > 0;
        }), `card image failed to load at ${width}`);
      }
      const metrics = await page.evaluate(() => ({ documentWidth: document.documentElement.scrollWidth, viewportWidth: innerWidth }));
      assert(metrics.documentWidth <= metrics.viewportWidth + 1, `horizontal overflow at ${width}: ${JSON.stringify(metrics)}`);
      await page.locator('[aria-labelledby="boxed-ways-heading"]').screenshot({ path: path.join(output, `ways-${width}.png`) });
      await page.close();
      console.log(`PASS Corporate Boxed Meals ${width}px`);
    }
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
