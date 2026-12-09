const assert = require('node:assert/strict');
const fs = require('node:fs');
const http = require('node:http');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const { chromium } = require(process.env.VNV_PLAYWRIGHT || 'C:/xampp/htdocs/vnv-events/node_modules/playwright');

const root = path.resolve(__dirname, '..');
const publicRoot = path.join(root, 'public');
const render = spawnSync('php', [path.join(__dirname, 'vnv_podcast_landing_render.php')], {
    cwd: root,
    encoding: 'utf8',
    env: { ...process.env, VNV_VENDOR_AUTOLOAD: process.env.VNV_VENDOR_AUTOLOAD || 'C:/xampp/htdocs/vnv-events/vendor/autoload.php' },
});
assert.equal(render.status, 0, render.stderr);
assert.match(render.stdout, /<main class="vnv-division-page vnv-podcast-page">/);

const types = { '.css': 'text/css', '.js': 'application/javascript', '.webp': 'image/webp', '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg', '.png': 'image/png', '.svg': 'image/svg+xml', '.woff2': 'font/woff2' };
const server = http.createServer((request, response) => {
    const pathname = new URL(request.url, 'http://localhost').pathname;
    if (pathname === '/podcast-live-streaming-south-florida/') {
        response.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
        response.end(render.stdout.replaceAll('http://localhost/vnv-events', `http://127.0.0.1:${server.address().port}`));
        return;
    }
    const file = path.resolve(publicRoot, '.' + decodeURIComponent(pathname));
    if (!file.startsWith(publicRoot + path.sep) || !fs.existsSync(file) || !fs.statSync(file).isFile()) {
        response.writeHead(404); response.end(); return;
    }
    response.writeHead(200, { 'Content-Type': types[path.extname(file)] || 'application/octet-stream' });
    fs.createReadStream(file).pipe(response);
});

(async () => {
    await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
    const browser = await chromium.launch({ headless: true });
    try {
        for (const viewport of [{ name: 'mobile', width: 390, height: 844 }, { name: 'tablet', width: 768, height: 1024 }, { name: 'desktop', width: 1440, height: 900 }]) {
            const context = await browser.newContext({ viewport });
            await context.route('**/*', (route) => new URL(route.request().url()).hostname === '127.0.0.1' ? route.continue() : route.abort());
            const page = await context.newPage();
            const url = `http://127.0.0.1:${server.address().port}/podcast-live-streaming-south-florida/`;
            const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
            assert.equal(response.status(), 200);
            assert.equal(await page.locator('h1').count(), 1);
            assert.equal(await page.locator('.vnv-podcast-package').count(), 3);
            assert.deepEqual(await page.locator('.vnv-podcast-package__price strong').allTextContents(), ['$650', '$950', '$1,450']);
            assert.equal(await page.locator('.vnv-podcast-package__features li').count(), 12);
            assert.equal(await page.locator('.vnv-podcast-facts--three li').count(), 3);
            assert.equal(await page.locator('.vnv-podcast-facts--four li').count(), 4);
            assert.equal(await page.locator('#faq details').count(), 6);
            assert.equal(await page.locator('.vnv-podcast-catalog').count(), 1);
            const overflow = await page.evaluate(() => ({ width: document.documentElement.scrollWidth, viewport: innerWidth, elements: [...document.querySelectorAll('*')].filter((node) => node.getBoundingClientRect().right > innerWidth + 2).slice(0, 8).map((node) => `${node.tagName}.${node.className}`) }));
            assert.ok(overflow.width <= overflow.viewport + 1, `${viewport.name}: horizontal overflow ${JSON.stringify(overflow)}`);
            const card = await page.locator('.vnv-podcast-package').first().boundingBox();
            assert.ok(card && card.height < 390, `${viewport.name}: package card is too tall (${card?.height})`);
            const cardBackground = await page.locator('.vnv-podcast-package').first().evaluate((node) => getComputedStyle(node).backgroundColor);
            assert.notEqual(cardBackground, 'rgba(0, 0, 0, 0)', `${viewport.name}: package CSS did not load`);
            await page.locator('#faq details').first().locator('summary').click();
            assert.equal(await page.locator('#faq details').first().getAttribute('open'), '');
            await page.locator('.vnv-division-hero [data-vnv-open-request]').click();
            assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'false', `${viewport.name}: New Request did not open`);
            await page.keyboard.press('Escape');
            assert.equal(await page.locator('#vnvRequestModal').getAttribute('aria-hidden'), 'true', `${viewport.name}: New Request did not close`);
            if (viewport.name !== 'tablet') {
                const screenshot = path.join(os.tmpdir(), `vnv-podcast-${viewport.name}.png`);
                await page.screenshot({ path: screenshot, fullPage: true });
                console.log(`${viewport.name} screenshot: ${screenshot}`);
            }
            await context.close();
        }
        console.log('VNV Podcast landing browser QA passed (mobile, tablet, desktop).');
    } finally {
        await browser.close();
        await new Promise((resolve) => server.close(resolve));
    }
})().catch((error) => { console.error(error); server.close(); process.exitCode = 1; });
