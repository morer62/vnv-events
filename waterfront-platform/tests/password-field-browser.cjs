const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const base = process.env.WATERFRONT_QA_BASE;
if (!base) throw new Error('Set WATERFRONT_QA_BASE to a local Waterfront URL.');

(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    for (const width of [1440, 390]) {
      const page = await browser.newPage({ viewport: { width, height: 900 } });
      await page.goto(process.env.WATERFRONT_QA_LOGIN_URL || `${base}/index.php?view=login`);
      const input = page.locator('input[name="password"]');
      const toggle = page.locator('[data-password-toggle]');
      await toggle.waitFor({ state: 'visible' });
      const geometry = await input.evaluate(element => {
        const field = element.getBoundingClientRect();
        const button = element.nextElementSibling.getBoundingClientRect();
        return { fieldWidth: field.width, buttonWidth: button.width, buttonLeft: button.left, fieldLeft: field.left };
      });
      assert.ok(geometry.buttonWidth <= 48, `Password toggle covered the field at ${width}px: ${JSON.stringify(geometry)}`);
      await input.click({ position: { x: 12, y: 20 } });
      await input.fill('TemporaryQA123');
      assert.equal(await input.inputValue(), 'TemporaryQA123');
      await toggle.click();
      assert.equal(await input.getAttribute('type'), 'text');
      assert.equal(await input.inputValue(), 'TemporaryQA123');
      await toggle.click();
      assert.equal(await input.getAttribute('type'), 'password');
      await page.close();
    }
    console.log('PASS Waterfront password input and visibility toggle on desktop and mobile');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
