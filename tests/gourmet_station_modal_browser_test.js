const { chromium } = require('playwright');
const assert = require('node:assert/strict');

const base = process.env.GOURMET_QA_BASE || 'https://vnvevents.com/';
const services = {
  'appetizer-catering-south-florida': ['appetizers', 'Appetizers'],
  'crepes-catering-south-florida': ['crepes-station', 'Crepes Station'],
  'taco-station-catering-south-florida': ['taco-station', 'Taco Station'],
  'pasta-station-catering-south-florida': ['pasta-station', 'Pasta Station'],
  'paella-catering-south-florida': ['paella-station', 'Paella Station'],
  'shawarma-station-catering-south-florida': ['shawarma-station', 'Shawarma Station'],
};

function url(slug, paid) {
  const result = new URL(`${slug}/`, base);
  if (paid) result.searchParams.set('utm_source', 'google');
  result.searchParams.set('qa_cache', Date.now().toString());
  return result.toString();
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  let checked = 0;
  try {
    for (const [slug, [serviceKey, serviceName]] of Object.entries(services)) {
      for (const paid of [false, true]) {
        for (const viewport of [{ width: 390, height: 844 }, { width: 1440, height: 900 }]) {
          const context = await browser.newContext({ viewport });
          const page = await context.newPage();
          const response = await page.goto(url(slug, paid), { waitUntil: 'domcontentloaded' });
          const label = `${slug} / ${paid ? 'ads' : 'organic'} / ${viewport.width}`;
          assert.equal(response.status(), 200, `${label}: HTTP status`);
          assert.equal(await page.locator('.cl-quote, form[data-cl-form]').count(), 0, `${label}: obsolete bottom form remains`);
          assert.equal(await page.getByText('Check availability in one step').count(), 0, `${label}: obsolete heading remains`);
          assert.equal(await page.locator('.cl-hero [data-vnv-open-request], .cl-cta [data-vnv-open-request]').count(), 2, `${label}: quote buttons missing`);
          assert.equal(await page.locator('#vnvRequestModal').count(), 1, `${label}: New Request modal missing`);
          assert.equal(await page.locator('.cl-hero [data-vnv-open-request]').getAttribute('data-vnv-request-service'), serviceKey, `${label}: wrong service key`);
          assert.equal(await page.locator('link[rel="canonical"]').getAttribute('href'), `https://vnvevents.com/${slug}/`, `${label}: canonical changed`);
          await page.locator('.cl-hero [data-vnv-open-request]').click();
          assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false', `${label}: quote button did not open New Request`);
          assert((await page.locator('#vnvSelectedServicesInput').inputValue()).includes(serviceName), `${label}: service not preselected`);
          await page.keyboard.press('Escape');
          assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'true', `${label}: modal did not close`);
          if (slug === 'shawarma-station-catering-south-florida') {
            assert((await page.locator('.cl-hero').evaluate((el) => getComputedStyle(el).backgroundImage)).includes('shawarma-station-daylight-v2.webp'), `${label}: old hero image remains`);
            assert((await page.locator('.cl-media img').getAttribute('src')).includes('shawarma-station-daylight-v2.webp'), `${label}: old supporting image remains`);
          }
          checked++;
          await context.close();
        }
      }
    }
  } finally {
    await browser.close();
  }
  console.log(`Gourmet station modal QA OK: ${checked} page/mode/viewport checks`);
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
