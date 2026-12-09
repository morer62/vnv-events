const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const base = process.env.VNV_IMMERSIVE_QA_BASE || 'https://vnvevents.com';
const oldPath = '/immersive-event-experiences';
const target = '/event-branding-printing-south-florida/';

(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage();
    for (const path of [oldPath, oldPath + '/', '/product-category/immersive-experiences/']) {
      const response = await page.request.get(base + path, { maxRedirects: 0 });
      assert.equal(response.status(), 301, path);
      assert.equal(new URL(response.headers().location, base).pathname, target);
      assert.doesNotMatch(await response.text(), /Mirror Room|Tropical Garden Room/);
    }

    const destination = await page.request.get(base + oldPath + '/');
    assert.equal(destination.status(), 200);
    assert.equal(new URL(destination.url()).pathname, target);
    assert.match(await destination.text(), /<h1>Event Branding &amp; Printing<\/h1>/);

    const sitemap = await page.request.get(base + '/sitemap-pages.xml');
    assert.equal(sitemap.status(), 200);
    const xml = await sitemap.text();
    assert(!xml.includes(oldPath));
    assert(xml.includes(target));
    await page.close();
    console.log('PASS Immersive Event Experiences redirects to Event Branding & Printing.');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
