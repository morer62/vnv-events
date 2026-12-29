const { chromium } = require('playwright');
const { spawn, execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { randomUUID } = require('node:crypto');
const { games, model, move, tick } = require('../public/mochi/arcade.js');

// Fast-forward independent of browser timing, including well beyond the
// difficulty ceiling. Missing a target never ends the run or costs points.
for (const key of Object.keys(games)) {
  const state = model(key);
  const speeds = [];
  for (let frame = 0; frame < 600 * 30; frame++) {
    if (key === 'flight' && state.y > 245 && state.velocity > 0) move(state, 'fly');
    if (key === 'stars' && frame % 10 === 0) move(state, 'fire');
    if (key === 'cars' && frame % 120 === 0) move(state, 'right');
    const previous = state.score, distance = state.travel;
    tick(state, 1 / 30);
    if (frame % 900 === 0) speeds.push(state.travel - distance);
    assert.ok(state.score >= previous && state.things.length > 0 && state.things.length <= 6);
    assert.ok(state.shots.length <= 5 && state.sparks.length <= 6);
    assert.ok(state.y >= 30 && state.y <= 370);
  }
  assert.ok(state.score > 0 && speeds[1] > speeds[0]);
  assert.ok(Math.abs(speeds.at(-1) - speeds.at(-2)) < .00001);
}

const root = path.resolve(__dirname, '..');
const origin = 'http://localhost:8122';
const db = path.join(os.tmpdir(), 'mochi-arcade-' + randomUUID() + '.sqlite');
const vendor = process.env.VNV_TEST_VENDOR_DIR || path.join(root, 'vendor');
assert.ok(fs.existsSync(path.join(vendor, 'autoload.php')), 'Set VNV_TEST_VENDOR_DIR to the local PHP vendor folder.');
const server = spawn('php', ['-S', 'localhost:8122', '-t', 'public', 'tests/mochi_local_router.php'], {
  cwd: root, stdio: 'ignore',
  env: {
    PATH: process.env.PATH, SystemRoot: process.env.SystemRoot, TEMP: os.tmpdir(),
    MOCHI_LOCAL_E2E: '1', MOCHI_TEST_DB_PATH: db, VNV_TEST_VENDOR_DIR: vendor,
  },
});
const click = (page, name) => page.getByRole('button', { name, exact: true }).click();
const size = page => page.locator('body').evaluate(el => el.scrollWidth <= el.clientWidth);
const score = async page => Number((await page.locator('.arcade-score').innerText()).split(': ')[1]);
const preview = page => page.locator('.arcade canvas').evaluate(canvas => canvas.toDataURL());

async function test(browser, mobile) {
  const ctx = await browser.newContext({
    baseURL: origin, isMobile: mobile, hasTouch: mobile,
    viewport: mobile ? { width: 360, height: 740 } : { width: 1280, height: 800 },
  });
  const page = await ctx.newPage();
  page.setDefaultTimeout(6000);
  const errors = [], posts = [];
  page.on('pageerror', error => errors.push(error.message));
  page.on('request', request => {
    if (request.method() === 'POST') posts.push(new URLSearchParams(request.postData()).get('key'));
    if (!request.url().startsWith(origin + '/')) errors.push('Unexpected external request');
  });
  const es = mobile;
  const t = (a, b) => es ? a : b;
  await page.goto('/mochi-play?solo=1');
  if (!es) await click(page, 'Cambiar a inglés');
  await click(page, t('Dos opciones', 'Four choices'));
  await click(page, t('Jugar libremente', 'Free play'));
  assert.equal(await page.locator('.game-card').count(), 7);
  assert.equal(await page.locator('.game-card canvas').count(), 3);
  assert.ok(await size(page));
  const initial = posts.length;
  const home = t('Inicio', 'Home');
  const pause = t('Pausa', 'Pause');
  const resume = t('Seguir', 'Resume');
  for (const game of [t('Vuelo de nube', 'Cloud flight'), t('Carritos', 'Little cars'), t('Patrulla estelar', 'Star patrol')]) {
    await click(page, game);
    const canvas = page.locator('.arcade canvas');
    await canvas.waitFor();
    assert.ok(await size(page));
    assert.equal(await page.locator('a:visible, form, input').count(), 0);
    assert.ok(await page.locator('.arcade-controls button').evaluateAll(nodes =>
      nodes.every(node => node.clientHeight >= 44 && node.clientWidth >= 44)));
    assert.equal(await score(page), 0);
    const initialFrame = await preview(page);
    if (mobile) {
      const bounds = await canvas.boundingBox();
      const x = bounds.x + (game === 'Carritos' ? .25 : .5) * bounds.width;
      await page.touchscreen.tap(x, bounds.y + bounds.height / 2);
    } else {
      await page.keyboard.press(game === 'Little cars' ? 'ArrowRight' : 'Space');
    }
    await page.waitForTimeout(130);
    assert.notEqual(await preview(page), initialFrame);
    if (game === 'Patrulla estelar' || game === 'Star patrol') {
      await page.waitForFunction(() => Number(document.querySelector('.arcade-score').textContent.split(': ')[1]) > 0);
    }
    if (mobile) await click(page, pause);
    else await page.keyboard.press('p');
    await page.getByRole('button', { name: resume }).waitFor();
    const frozen = await preview(page);
    const points = await score(page);
    await page.waitForTimeout(175);
    assert.equal(await preview(page), frozen);
    assert.equal(await score(page), points);
    assert.ok(await page.locator('.arcade-controls button').evaluateAll(nodes => nodes.every(item => item.disabled)));
    if (game === 'Carritos') {
      // Deliver the refresh only after the user has resumed. Touch must still work.
      let release;
      const held = new Promise(resolve => { release = resolve; });
      await page.route('**/api/mochi/play?role=solo', async route => {
        await held;
        await route.continue();
      }, { times: 1 });
      const read = page.waitForRequest(req => req.url().endsWith('?role=solo'));
      await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
      await read;
      try {
        await click(page, resume);
        await page.getByRole('button', {name:pause, exact:true}).waitFor({timeout:1000});
      } finally { release(); }
    } else await click(page, resume);
    await page.waitForTimeout(140);
    assert.notEqual(await preview(page), frozen);
    assert.ok(await score(page) >= points);
    if (mobile) {
      await page.setViewportSize({ width: 740, height: 360 });
      assert.ok(await size(page));
      assert.ok(await page.locator('.arcade-controls').evaluate(el => el.getBoundingClientRect().bottom <= innerHeight));
      await page.setViewportSize({ width: 360, height: 740 });
    }
    await click(page, home);
    assert.equal(await page.locator('.game-card').count(), 7);
  }
  assert.equal(posts.length, initial, 'No arcade action should reach the server.');
  await click(page, t('Pelota saltarina', 'Bouncing ball'));
  await page.locator('.game .grid button').first().waitFor();
  assert.equal(posts.at(-1), 'bouncing-ball');
  await click(page, home);
  await click(page, t('Empezar el cuento', 'Start the story'));
  await page.locator('.lesson').waitFor();
  assert.deepEqual(errors, []);
  await ctx.close();
}

(async () => {
  try {
    for (let i = 0; i < 45 && !fs.existsSync(db); i++) {
      try { await fetch(origin + '/mochi-play?solo=1'); } catch {}
      await new Promise(resolve => setTimeout(resolve, 150));
    }
    assert.ok(fs.existsSync(db), 'Local router unavailable');
    const browser = await chromium.launch({ headless: true });
    try {
      await Promise.all([test(browser, true), test(browser, false)]);
      const counts = execFileSync('php', ['-r', '$db=new PDO("sqlite:".$argv[1]); foreach (["mochi_play_events","mochi_play_sessions"] as $table) echo $db->query("SELECT count(*) FROM ".$table)->fetchColumn();', db], { encoding: 'utf8' });
      assert.equal(counts, '00');
      console.log('PASS: seven games, Spanish touch + English keyboard, pause/resume, no arcade POST or database activity, original game and story.');
    } finally { await browser.close(); }
  } finally {
    server.kill();
    if (fs.existsSync(db)) fs.unlinkSync(db);
  }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
