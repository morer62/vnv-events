const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');

(async () => {
  const browser = await chromium.launch({ headless: true });
  const dir = path.join(os.tmpdir(), 'vnv-service-landing-qa');
  fs.mkdirSync(dir, { recursive: true });
  const coldPreview = 'file:///' + path.join(os.tmpdir(), 'vnv-cold-sparks-preview.html').replace(/\\/g, '/');
  const karaokePreview = 'file:///' + path.join(os.tmpdir(), 'vnv-karaoke-preview.html').replace(/\\/g, '/');
  const pages = [
    ['cold-sparks', coldPreview],
    ['karaoke', karaokePreview],
    ['pasta-reference', 'https://vnvevents.com/pasta-station-catering-south-florida/'],
  ];
  for (const [viewport, width, height] of [['mobile', 390, 844], ['desktop', 1440, 900]]) {
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: 1 });
    for (const [name, url] of pages) {
      const page = await context.newPage();
      await page.goto(url, { waitUntil: 'domcontentloaded' });
      await page.locator('main h1').waitFor();
      await page.evaluate(async () => { await Promise.all([...document.querySelectorAll('main img')].map(img => img.decode().catch(() => {}))); });
      await page.screenshot({ path: path.join(dir, `${name}-${viewport}.png`), fullPage: false });
      if (name !== 'pasta-reference') await page.screenshot({ path: path.join(dir, `${name}-${viewport}-full.png`), fullPage: true });
      assert.equal(await page.locator('main h1').count(), 1);
      const dimensions = await page.evaluate(() => ({ page: document.documentElement.scrollWidth, viewport: innerWidth }));
      assert(dimensions.page <= dimensions.viewport + 1, `${name} ${viewport}: horizontal overflow ${JSON.stringify(dimensions)}`);
      if (name !== 'pasta-reference') {
        const expectedSlug = name === 'karaoke' ? 'karaoke-party-rental-south-florida' : 'cold-spark-machine-rental-south-florida';
        assert.equal(await page.locator('link[rel="canonical"]').getAttribute('href'), `https://vnvevents.com/${expectedSlug}/`);
        assert.equal(await page.locator('main .vnv-service-hero img').evaluate(img => img.naturalWidth > 0), true, 'Hero image loads');
        assert.equal(await page.locator('main form').count(), 0, 'No embedded service form');
        assert.equal(await page.locator('main .vnv-service-faq details').count(), 3);
        if (name === 'karaoke') {
          assert.match(await page.locator('main .vnv-service-options h2').innerText(), /\$250 per hour/);
          assert.equal(await page.locator('main .vnv-service-included').count(), 0, 'No invented karaoke inclusions');
        }
        await page.locator('main .vnv-service-hero [data-vnv-open-request]').click();
        assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false', 'Existing request modal opens');
        const serviceKey = name === 'karaoke' ? 'dj-and-karaoke-services' : 'cold-sparks-co-confetti-cannons';
        assert.equal(await page.locator(`#vnvRequestModal [data-service-key="${serviceKey}"]`).first().getAttribute('aria-pressed'), 'true', `${name} option is preselected`);
      }
      console.log(`${name} ${viewport}: screenshot saved; no overflow`);
      await page.close();
    }
    await context.close();
  }
  for (const [viewport, cardWidth] of [['mobile', 390], ['desktop', 720]]) {
    for (const service of ['cold-sparks', 'karaoke']) {
      const comparison = await browser.newPage({ viewport: { width: cardWidth * 2 + 48, height: viewport === 'mobile' ? 910 : 510 } });
      const cards = [service, 'pasta-reference'].map((name) => {
        const data = fs.readFileSync(path.join(dir, `${name}-${viewport}.png`)).toString('base64');
        const label = name === 'pasta-reference' ? 'Pasta Station — live reference' : `${name} — draft`;
        return `<section><h2>${label}</h2><img src="data:image/png;base64,${data}" alt="${label}"></section>`;
      }).join('');
      await comparison.setContent(`<html><style>body{margin:0;padding:16px;background:#e9ece8;font:700 18px Arial}main{display:grid;grid-template-columns:repeat(2,${cardWidth}px);gap:16px}section{min-width:0}h2{font-size:18px;margin:0 0 8px}img{display:block;width:100%;height:auto;border:1px solid #b8c2bb}</style><main>${cards}</main></html>`);
      await comparison.screenshot({ path: path.join(dir, `comparison-${service}-${viewport}.png`), fullPage: true });
      await comparison.close();
    }
  }
  await browser.close();
  console.log(`Screenshots: ${dir}`);
})().catch(error => { console.error(error); process.exitCode = 1; });
