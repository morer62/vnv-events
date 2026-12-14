import assert from 'node:assert/strict';
import { spawn, execFileSync } from 'node:child_process';
import { mkdtemp } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { createServer } from 'node:net';
import { chromium } from 'playwright';

const socket = createServer();
await new Promise(resolve => socket.listen(0, '127.0.0.1', resolve));
const port = socket.address().port;
await new Promise(resolve => socket.close(resolve));
const origin = `http://127.0.0.1:${port}`;
const dir = await mkdtemp(join(tmpdir(), 'waterfront-interest-'));
const env = {...process.env, WATERFRONT_ENV:'local', WATERFRONT_URL:origin+'/club', WATERFRONT_DSN:'sqlite:'+join(dir,'club.sqlite')};
const php = (args) => execFileSync('php', args, {env, encoding:'utf8', windowsHide:true}).trim();
php(['bin/club.php','migrate']);
const server = spawn('php',['-S',`127.0.0.1:${port}`,'-t','../public/waterfront','tests/website-interest-router.php'],{env, windowsHide:true, stdio:'inherit'});
let browser;
try {
    let response;
    for (let attempt = 0; attempt < 20 && !response; attempt++) {
        try { response = await fetch(origin); } catch { await new Promise(resolve => setTimeout(resolve,100)); }
    }
    assert.equal(response?.status,200);
    const home = await response.text();
    assert.match(home, /id="wfInterestWizard"/);
    assert.match(home, /<div class="hero-scene">\s*<img[^>]+\/media\/mimosa-cruise\.webp/);
    assert.match(home, /<source[^>]+\/media\/club-film\.mp4/);
    assert.equal((home.match(/<source[^>]+\/media\/[\w-]+\.mp4/g) || []).length,7,
        'the home includes the original club film and all six experience videos');
    assert.doesNotMatch(home,/wf-founding-price|Standard annual membership:|\$\d/);
    browser = await chromium.launch({executablePath:process.env.WATERFRONT_QA_CHROME || undefined});
    for (const [width,height,city,county] of [
        [320,740,'Fort Lauderdale','Broward'],
        [390,844,'Miami','Miami-Dade'],
        [1440,900,'West Palm Beach','Palm Beach'],
    ]) {
        const context = await browser.newContext({viewport:{width,height}});
        await context.route('https://www.google.com/recaptcha/api.js?**', route => route.fulfill({
            contentType:'application/javascript',
            body:"window.grecaptcha={ready:fn=>fn(),execute:()=>Promise.resolve('local-fixture-token')};",
        }));
        await context.route('https://www.openstreetmap.org/**', route => route.fulfill({contentType:'text/html',body:'<!doctype html>Map fixture'}));
        await context.route('https://**', route => route.request().url().includes('recaptcha/api.js?') || route.request().url().includes('openstreetmap.org/') ? route.fallback() : route.abort());
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(origin,{waitUntil:'domcontentloaded'});
        assert.equal(await page.locator('form#waterfront-form').count(),0);
        const launch = page.locator('.hero').getByRole('link',{name:/Open interest form/});
        const headerLaunch = page.locator('.mast').getByRole('link',{name:'Request to join'});
        const invitation = page.getByRole('dialog',{name:'Would you like to join the club?'});
        await invitation.waitFor();
        if (width === 320) {
            await invitation.getByRole('button',{name:'Maybe later'}).click();
            await page.reload({waitUntil:'domcontentloaded'});
            assert.ok(!(await invitation.isVisible()),'not prompted again in the same tab');
            await launch.click();
        } else {
            await invitation.getByRole('button',{name:/Yes, I’m interested/}).click();
        }
        const heroBounds = await launch.boundingBox();
        assert.ok(heroBounds && heroBounds.y + heroBounds.height <= height,'hero interest link is above the fold');
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        const dialog = page.locator('#wfInterestWizard');
        await dialog.getByRole('heading',{name:'Where are you based?'}).waitFor();
        assert.ok(await dialog.locator('iframe').isVisible());
        assert.ok(await dialog.getByRole('button',{name:/Continue/}).isDisabled());
        await page.keyboard.press('Escape');
        await page.waitForFunction(() => document.activeElement?.matches('.hero [data-wf-interest-open]'));
        await launch.click();
        // The public endpoint rejects a forged CSRF token and never accepts county claims from the browser.
        assert.equal((await page.request.post(origin+'/?action=apply',{form:{action:'verify_location',_token:'forged',location:city,county:'Palm Beach'}})).status(),422);
        const address = dialog.getByRole('combobox',{name:'Address, city or ZIP code'});
        await address.fill('! Invalid input');
        await dialog.getByRole('button',{name:'Check my area'}).click();
        await dialog.getByText(/Enter a South Florida address/).waitFor();
        if (width === 320) {
            await address.fill('100 N And');
            await dialog.getByRole('option',{name:/100 N Andrews Ave/}).waitFor();
            assert.ok(!(await dialog.locator('iframe').isVisible()),'map does not cover address suggestions');
            await address.press('ArrowDown');
            await address.press('Enter');
        } else {
            await address.fill(city);
            await dialog.getByRole('button',{name:'Check my area'}).click();
        }
        await dialog.getByText(city+' · '+county+' County',{exact:true}).waitFor();
        await dialog.getByRole('button',{name:/Continue/}).click();
        await dialog.getByRole('heading',{name:'What sounds like your kind of day?'}).waitFor();
        await page.screenshot({path:join(dir,`interests-${width}.png`)});
        assert.ok(await dialog.evaluate(el => el.scrollWidth <= el.clientWidth + 1));
        if (width === 320) {
            await dialog.getByRole('button',{name:/Skip for now/}).click();
        } else {
            for (const choice of await dialog.getByRole('checkbox').all()) await choice.check();
            assert.equal(await dialog.locator('input[name="interests[]"]:checked').count(),6);
            await dialog.getByRole('button',{name:/Continue/}).click();
        }
        await dialog.getByLabel('Full name').fill('Website QA '+width);
        await dialog.getByLabel('Email').fill(`waterfront-${width}@example.test`);
        await dialog.getByLabel('Phone').fill('(954) 555-0110');
        await dialog.getByRole('checkbox',{name:/Waterfront may contact me/}).check();
        if (width === 320) {
            await dialog.getByRole('button',{name:/Send my interest/}).click();
            await dialog.getByRole('heading',{name:'We received your request.'}).waitFor();
            assert.equal(await dialog.getByRole('link',{name:/Create an account/}).getAttribute('href'),'/club/index.php?view=signup');
            assert.equal(await dialog.getByRole('link',{name:'Sign in'}).getAttribute('href'),'/club/index.php?view=login');
            await dialog.getByRole('button',{name:/wait to be contacted/}).click();
            assert.ok(!(await dialog.isVisible()));
        } else {
            await dialog.getByRole('button',{name:width === 390 ? 'Send & sign up' : 'Send & sign in'}).click();
            await page.waitForURL(url=>url.pathname==='/club/index.php' && url.searchParams.get('view')===(width===390?'signup':'login'));
            await page.getByRole('heading',{name:width===390?'Create your free account':'Sign in'}).waitFor();
        }
        await page.goto(origin+'/?join=1#interest',{waitUntil:'domcontentloaded'});
        await dialog.getByRole('heading',{name:'Where are you based?'}).waitFor();
        assert.equal(new URL(page.url()).searchParams.has('join'),false);
        assert.deepEqual(errors,[]);
        await context.close();
    }
    const rows = JSON.parse(php(['-r','require "src/bootstrap.php"; echo json_encode(connectClub()->query("SELECT county,phone,interests,status FROM club_website_requests ORDER BY name")->fetchAll());']));
    assert.deepEqual(rows.map(row => row.county),['Palm Beach','Broward','Miami-Dade']);
    assert.ok(rows.every(row => row.status==='new' && row.phone==='+1 (954) 555-0110'));
    assert.deepEqual(JSON.parse(rows[1].interests),[]);
    assert.deepEqual(JSON.parse(rows[0].interests),['waterfront-brunch','move-together','fresh-air','with-the-kids','time-for-me','night-out']);
    assert.equal(php(['-r','require "src/bootstrap.php"; echo connectClub()->query("SELECT COUNT(*) FROM club_users")->fetchColumn();']),'0');
    console.log('Interest wizard → SQLite passed at 320, 390 and 1440px. Screenshots: '+dir);
} finally {
    await browser?.close();
    server.kill();
}
