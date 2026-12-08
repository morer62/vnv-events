const { chromium } = require('playwright');
const { spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const crypto = require('crypto');

const root = path.resolve(__dirname, '..');
const baseURL = 'http://localhost:8099';
const dbPath = path.join(os.tmpdir(), `mochi-e2e-${crypto.randomUUID()}.sqlite`);
const output = path.join(root, 'artifacts', 'mochi');
fs.mkdirSync(output, { recursive: true });
const server = spawn('php', ['-S', 'localhost:8099', '-t', 'public', 'tests/mochi_local_router.php'], {
  cwd: root,
  env: { ...process.env, MOCHI_LOCAL_E2E: '1', MOCHI_TEST_DB_PATH: dbPath, VNV_TEST_VENDOR_DIR: 'C:/xampp/htdocs/vnv-events/vendor' },
  stdio: ['ignore', 'pipe', 'pipe'],
});
let serverErrors = '';
server.stderr.on('data', chunk => { serverErrors += chunk.toString(); });

async function ready() {
  for (let i = 0; i < 40; i++) {
    try { const response = await fetch(baseURL + '/mochi-play?remote=1'); if (response.ok && (await response.text()).includes('Connect your remote')) return; }
    catch (_) { /* waiting for local server */ }
    await new Promise(resolve => setTimeout(resolve, 250));
  }
  throw new Error('Local Mochi server did not start: ' + serverErrors.slice(-1500));
}

(async () => {
  await ready();
  const browser = await chromium.launch({ headless: true });
  try {
    const screen = await browser.newContext({ viewport: { width: 1280, height: 800 }, baseURL });
    const remote = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, baseURL });
    const tv = await screen.newPage();
    const phone = await remote.newPage();
    await tv.goto('/mochi-play');
    await tv.locator('#profile-name').fill('Test Child');
    await tv.locator('#profile-form button').click();
    await tv.waitForFunction(() => document.querySelector('#profile option') !== null);
    await tv.locator('#start-form button').click();
    await tv.waitForFunction(() => /^\d{5}$/.test(document.querySelector('#screen-code')?.textContent || ''));
    const code = await tv.locator('#screen-code').textContent();
    if (!/^\d{5}$/.test(code)) throw new Error('No five-digit pairing code');
    await phone.goto('/mochi-play?remote=1');
    await phone.locator('#pair-code').fill(code);
    await phone.locator('#join-form button').click();
    await phone.locator('#connected:not(.hidden)').waitFor();
    await tv.locator('#playing:not(.hidden)').waitFor({ timeout: 7000 });
    await tv.locator('#sound-toggle').click();
    if (await tv.locator('#sound-toggle').getAttribute('aria-pressed') !== 'true') throw new Error('Voice toggle did not enable');
    const voiceResponse = await tv.request.get('/mochi/audio/welcome.mp3');
    if (!voiceResponse.ok() || Number(voiceResponse.headers()['content-length'] || 0) < 1000) throw new Error('Static voice clip unavailable');
    await tv.waitForFunction(() => [...document.querySelectorAll('#game-grid img')].length === 4 && [...document.querySelectorAll('#game-grid img')].every(image => image.complete && image.naturalWidth > 0));
    await tv.screenshot({ path: path.join(output, 'home-desktop.png'), fullPage: true });
    await phone.screenshot({ path: path.join(output, 'remote-mobile.png'), fullPage: true });
    await phone.locator('#remote-controls button.green').click();
    await tv.locator('#game-view:not(.hidden)').waitFor({ timeout: 7000 });
    await new Promise(resolve => setTimeout(resolve, 1100));
    await phone.locator('#remote-controls button.green').click();
    await tv.getByText('1 aciertos').waitFor({ timeout: 7000 });
    await tv.screenshot({ path: path.join(output, 'game-desktop.png'), fullPage: true });
    await phone.screenshot({ path: path.join(output, 'game-remote-mobile.png'), fullPage: true });
    const parent = await screen.newPage();
    await parent.goto('/panel/mochi');
    await parent.getByText('Test Child').first().waitFor();
    await parent.screenshot({ path: path.join(output, 'parent-desktop.png'), fullPage: true });
    await parent.setViewportSize({ width: 390, height: 844 });
    await parent.screenshot({ path: path.join(output, 'parent-mobile.png'), fullPage: true });
    await parent.getByRole('button', { name: 'Pause' }).click();
    await phone.getByText('Paused by Dad.').waitFor({ timeout: 7000 });
    await parent.getByRole('button', { name: 'Resume' }).click();
    await phone.getByText('Presiona el verde', { exact: false }).waitFor({ timeout: 7000 });
    console.log('PASS Mochi local browser pairing, remote, game, parent pause/resume');
    console.log('Screenshots:', output);
    console.log('Disposable test DB:', dbPath);
  } finally { await browser.close(); }
})().catch(error => { console.error(error); console.error(serverErrors.slice(-1500)); process.exitCode = 1; }).finally(() => server.kill());
