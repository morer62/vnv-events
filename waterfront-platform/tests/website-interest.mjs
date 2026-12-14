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
    assert.match(await response.text(), /id="wfInterestWizard"/);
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
        assert.ok(await headerLaunch.isVisible());
        const heroBounds = await launch.boundingBox();
        assert.ok(heroBounds && heroBounds.y + heroBounds.height <= height,'hero interest link is above the fold');
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        await launch.click();
        const dialog = page.getByRole('dialog');
        await dialog.getByRole('heading',{name:'Where are you based?'}).waitFor();
        assert.ok(await dialog.locator('iframe').isVisible());
        assert.ok(await dialog.getByRole('button',{name:/Continue/}).isDisabled());
        await page.keyboard.press('Escape');
        assert.ok(await launch.evaluate(el => el === document.activeElement));
        await launch.click();
        // The public endpoint rejects a forged CSRF token and never accepts county claims from the browser.
        assert.equal((await page.request.post(origin+'/?action=apply',{form:{action:'verify_location',_token:'forged',location:city,county:'Palm Beach'}})).status(),422);
        await dialog.getByLabel('City or ZIP code').fill('55 Unneeded Street');
        await dialog.getByRole('button',{name:'Check my area'}).click();
        await dialog.getByText(/not a street address/).waitFor();
        await dialog.getByLabel('City or ZIP code').fill(city);
        await dialog.getByRole('button',{name:'Check my area'}).click();
        await dialog.getByText(city+' · '+county+' County',{exact:true}).waitFor();
        await dialog.getByRole('button',{name:/Continue/}).click();
        await dialog.getByRole('heading',{name:'What sounds like your kind of day?'}).waitFor();
        await page.screenshot({path:join(dir,`interests-${width}.png`)});
        assert.ok(await dialog.evaluate(el => el.scrollWidth <= el.clientWidth + 1));
        if (width === 320) {
            await dialog.getByRole('button',{name:/Skip for now/}).click();
        } else {
            for (const name of [/Brunch on the water/,/Move together/,/With the kids/]) await dialog.getByRole('checkbox',{name}).check();
            assert.ok(await dialog.getByRole('checkbox',{name:/A night out/}).isDisabled());
            await dialog.getByRole('button',{name:/Continue/}).click();
        }
        await dialog.getByLabel('Full name').fill('Website QA '+width);
        await dialog.getByLabel('Email').fill(`waterfront-${width}@example.test`);
        await dialog.getByLabel('Phone').fill('(954) 555-0110');
        await dialog.getByRole('checkbox',{name:/Waterfront may contact me/}).check();
        await dialog.getByRole('button',{name:/Send my interest/}).click();
        await dialog.getByRole('heading',{name:'We received your request.'}).waitFor();
        assert.equal(await dialog.getByRole('link',{name:/Create an account/}).getAttribute('href'),'/club/index.php?view=signup');
        await dialog.getByRole('button',{name:/wait to be contacted/}).click();
        assert.ok(!(await dialog.isVisible()));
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
    assert.deepEqual(JSON.parse(rows[0].interests),['waterfront-brunch','move-together','with-the-kids']);
    assert.equal(php(['-r','require "src/bootstrap.php"; echo connectClub()->query("SELECT COUNT(*) FROM club_users")->fetchColumn();']),'0');
    console.log('Interest wizard → SQLite passed at 320, 390 and 1440px. Screenshots: '+dir);
} finally {
    await browser?.close();
    server.kill();
}
