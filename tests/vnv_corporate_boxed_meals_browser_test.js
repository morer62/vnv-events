const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const base = process.env.VNV_BOXED_QA_BASE || 'https://vnvevents.com';
const output = process.env.VNV_BOXED_QA_OUTPUT || path.resolve(__dirname, '../artifacts/corporate-boxed-meals');
const expectedFaq = [
  ['What comes in each box?', 'A full meal for one person. We build the menu with you.'],
  ['Can I mix vegan, vegetarian and meat options?', 'Yes. Tell us how many of each and we label every box.'],
  ['How far ahead should I order?', '10 days for individual boxes. 24 hours for shared boxes.'],
  ['Do the meals arrive hot?', "Some dishes need reheating. Add a warming setup if there's no oven."],
  ['Can you cover a full company event?', 'Yes. Pair boxes with live food stations and staff.'],
  ['Which areas do you serve?', 'Broward, Miami-Dade and Palm Beach.'],
];
const expectedKnow = [
  "Some dishes are best served hot. We'll tell you which when we confirm your menu.",
  'Reheat in a preheated oven for 5–10 minutes. Never in the microwave.',
  'No oven? Add a warming setup: chafing dishes and fuel, set up by our team. $120 per order.',
  'Need someone to serve? Add a server for $45 per hour.',
  'Best eaten within 4 hours of delivery.',
  'Delivery across Broward, Miami-Dade and Palm Beach. Free pickup in Sunrise.',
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
      assert.equal(await page.locator('#boxed-ways-heading').innerText(), 'Choose your boxes');
      assert.equal(await ways.count(), 2);
      assert.equal(await ways.nth(0).locator('h3').innerText(), 'One box per person');
      assert.match(await ways.nth(0).innerText(), /From \$13\.50 per person\. A full meal for each guest/);
      assert.match(await ways.nth(0).innerText(), /Order at least 10 days ahead\.\s*Request a custom menu/);
      assert.match(await ways.nth(0).locator('strong').innerText(), /Request a custom menu/);
      assert.equal(await ways.nth(0).getAttribute('data-vnv-open-request'), '');
      assert.match(await ways.nth(0).locator('img').getAttribute('src'), /commercial-2027\/boxed-lunches\.jpg/);
      assert.equal(await ways.nth(1).locator('h3').innerText(), 'Shared boxes for the table');
      assert.match(await ways.nth(1).innerText(), /Appetizer boxes from \$79 \(serves 6\) and dessert boxes from \$49 \(serves 8–12\)\. Order at least 24 hours ahead\.\s*See Gourmet To Go/);
      assert.match(await ways.nth(1).locator('strong').innerText(), /See Gourmet To Go/);
      assert.equal(new URL(await ways.nth(1).getAttribute('href'), base).pathname.replace(/\/$/, ''), '/gourmet-to-go');
      assert.match(await ways.nth(1).locator('img').getAttribute('src'), /gourmet-to-go\/gtg-box-hero\.webp/);
      assert.equal(await page.locator('#boxed-table-heading').count(), 0);
      const know = page.locator('[aria-labelledby="boxed-know-heading"]');
      assert.deepEqual(await know.locator('li p').allInnerTexts(), expectedKnow);
      assert.equal(await know.locator('li').count(), 6);
      assert.equal(await know.locator('li').first().locator('.vnv-boxed-know__number').innerText(), '01');
      const columns = await know.locator('ol').evaluate(el => getComputedStyle(el).gridTemplateColumns.split(' ').length);
      assert.equal(columns, width <= 390 ? 1 : 3, 'good-to-know cards should reflow without empty columns');
      const lastCard = await know.locator('li').last().boundingBox();
      const relatedLink = await page.locator('.vnv-boxed-related a').first().boundingBox();
      assert(relatedLink.y - (lastCard.y + lastCard.height) < 64, 'related services should follow the cards without a large blank gap');
      const faq = page.locator('.vnv-offer__faq details');
      assert.deepEqual(await faq.locator('summary').allInnerTexts(), expectedFaq.map(item => item[0]));
      assert.equal(await faq.nth(0).getAttribute('open'), null);
      await faq.nth(0).locator('summary').click();
      assert.notEqual(await faq.nth(0).getAttribute('open'), null, 'FAQ opens');
      assert.equal(await faq.nth(0).locator('p').innerText(), expectedFaq[0][1]);
      await faq.nth(0).locator('summary').click();
      assert.equal(await faq.nth(0).getAttribute('open'), null, 'FAQ closes');
      const faqFont = await faq.nth(0).locator('summary').evaluate(el => ({ family: getComputedStyle(el).fontFamily, weight: getComputedStyle(el).fontWeight, icon: getComputedStyle(el, '::after').content }));
      assert.match(faqFont.family, /Plus Jakarta Sans/);
      assert.equal(faqFont.weight, '500');
      assert.equal(faqFont.icon, '"+"');
      const schema = await page.locator('script[type="application/ld+json"]').allTextContents();
      const faqSchema = schema.map(value => JSON.parse(value)).find(value => value['@type'] === 'FAQPage');
      assert(faqSchema, 'FAQ JSON-LD missing');
      assert.deepEqual(faqSchema.mainEntity.map(item => [item.name, item.acceptedAnswer.text]), expectedFaq);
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
      await know.screenshot({ path: path.join(output, `know-${width}.png`) });
      await page.locator('.vnv-offer__faq').screenshot({ path: path.join(output, `faq-${width}.png`) });
      await page.close();
      console.log(`PASS Corporate Boxed Meals ${width}px`);
    }
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
