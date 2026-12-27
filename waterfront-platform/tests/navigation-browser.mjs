import assert from 'node:assert/strict';
import { mkdtemp } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { chromium } from 'playwright';

const base = process.env.WATERFRONT_QA_BASE;
const email = process.env.WATERFRONT_QA_EMAIL;
const password = process.env.WATERFRONT_QA_PASSWORD;
const role = process.env.WATERFRONT_QA_ROLE || 'admin';
if (!base || !email || !password) throw new Error('Set WATERFRONT_QA_BASE, WATERFRONT_QA_EMAIL and WATERFRONT_QA_PASSWORD for a disposable local account.');
if (!['admin', 'staff', 'member'].includes(role)) throw new Error('WATERFRONT_QA_ROLE must be admin, staff or member.');

const screenshots = await mkdtemp(join(tmpdir(), 'waterfront-nav-screens-'));
const browser = await chromium.launch({
  headless: true,
  executablePath: process.env.WATERFRONT_QA_CHROME || undefined,
});
try {
  const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto(base + '/?view=login');
  await page.locator('input[name="email"]').fill(email);
  await page.locator('input[name="password"]').fill(password);
  await page.locator('form').getByRole('button', { name: 'Sign in' }).click();
  await page.getByRole('heading', { name: role === 'member' ? /^Welcome,/ : 'Overview' }).waitFor();

  const sidebar = page.locator('#wf-sidebar');
  const navigationLabels = role === 'admin' ? ['Users', 'Experiences', 'Reservations & Check-in']
    : role === 'staff' ? ['Assigned Experiences', 'Check-in'] : ['Discover', 'My Events', 'My Profile', 'My Membership', 'Payment History', 'Settings'];
  for (const label of navigationLabels) assert.equal(await sidebar.getByRole('link', { name: label, exact: true }).count(), 1);
  if (role !== 'admin') assert.equal(await sidebar.getByRole('link', { name: 'Users' }).count(), 0);
  const toggle = page.getByRole('button', { name: 'Toggle navigation' });
  assert.equal(await sidebar.isVisible(), true, 'desktop sidebar should be visible');
  await page.screenshot({ path: join(screenshots, `desktop-${role}.png`), fullPage: true });
  await toggle.click();
  assert.equal(await sidebar.isVisible(), false, 'desktop collapse should hide sidebar');
  await toggle.click();
  assert.equal(await sidebar.isVisible(), true, 'desktop expand should restore sidebar');

  await page.setViewportSize({ width: 820, height: 1180 });
  assert.equal(await sidebar.isVisible(), false, 'tablet should use off-canvas sidebar');
  await toggle.click();
  assert.equal(await sidebar.isVisible(), true, 'tablet menu should open');
  await page.keyboard.press('Escape');
  assert.equal(await sidebar.isVisible(), false, 'Escape should close tablet menu');

  await page.setViewportSize({ width: 390, height: 844 });
  await page.screenshot({ path: join(screenshots, `mobile-${role}.png`), fullPage: true });
  await toggle.click();
  assert.equal(await sidebar.isVisible(), true, 'mobile menu should open');
  await page.screenshot({ path: join(screenshots, `mobile-${role}-menu.png`) });
  const menuBounds = await sidebar.boundingBox();
  assert.ok(menuBounds && menuBounds.x >= 0 && menuBounds.x < 390, 'mobile menu should be inside the viewport');
  await page.locator('.wf-sidebar-close').click();
  assert.equal(await sidebar.isVisible(), false, 'mobile close button should close menu');
  assert.deepEqual(errors, [], 'no browser page errors');
  console.log('Navigation browser QA passed. Screenshots: ' + screenshots);
} finally {
  await browser.close();
}
