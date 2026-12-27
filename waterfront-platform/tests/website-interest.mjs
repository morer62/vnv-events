import assert from 'node:assert/strict';
import { spawn, execFileSync } from 'node:child_process';
import { mkdtemp, readFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { createServer } from 'node:net';
import { randomBytes } from 'node:crypto';
import { chromium } from 'playwright';

const socket = createServer();
await new Promise(resolve => socket.listen(0, '127.0.0.1', resolve));
const port = socket.address().port;
await new Promise(resolve => socket.close(resolve));
const origin = `http://127.0.0.1:${port}`;
const dir = await mkdtemp(join(tmpdir(), 'waterfront-interest-'));
const env = {...process.env, WATERFRONT_ENV:'local', WATERFRONT_URL:origin+'/club', WATERFRONT_DSN:'sqlite:'+join(dir,'club.sqlite'),
    WATERFRONT_CAPTURE_DIR:dir, WATERFRONT_TEST_CHECKOUT_ENABLED:'1', WATERFRONT_LIVE_CHECKOUT_ENABLED:'0',
    WATERFRONT_PAYMENT_SETTINGS_KEY:randomBytes(32).toString('base64')};
const php = (args) => execFileSync('php', args, {env, encoding:'utf8', windowsHide:true}).trim();
php(['bin/club.php','migrate']);
php(['-r',`require 'src/bootstrap.php'; $db=connectClub(); $club=new Club($db,sendClubLink(...));
    $club->signup(['email'=>'onboarding-admin@example.test','name'=>'Onboarding QA','password'=>'Disposable-QA-323','adult_terms'=>true]);
    $db->exec("UPDATE club_users SET role='admin',status='active',verified_at=1 WHERE email='onboarding-admin@example.test'");
    $db->exec("UPDATE club_membership_billing SET sponsor_cents=40000,payments_enabled=1,opens_at=2051875800 WHERE id=1");`]);
const server = spawn('php',['-S',`127.0.0.1:${port}`,'-t','../public/waterfront','tests/website-interest-router.php'],{env, windowsHide:true, stdio:['ignore','ignore','pipe']});
const serverErrors=[];
server.stderr.setEncoding('utf8').on('data', chunk=>{
    serverErrors.push(...chunk.split(/\r?\n/).filter(line=>/fatal|warning|failed|unavailable|error/i.test(line)));
});
let browser;
const profiles = [];
try {
    let response;
    for (let attempt = 0; attempt < 20 && !response; attempt++) {
        try { response = await fetch(origin); } catch { await new Promise(resolve => setTimeout(resolve,100)); }
    }
    assert.equal(response?.status,200);
    const home = await response.text();
    assert.match(home, /id="wfInterestWizard"/);
    assert.match(home, /<video class="wf-hero-preview" muted loop playsinline[^>]+\/media\/club-preview\.webp/);
    assert.match(home, /<source[^>]+\/media\/club-preview\.mp4/);
    assert.match(home, /<source[^>]+\/media\/club-film\.mp4/);
    assert.equal((home.match(/<source[^>]+\/media\/[\w-]+\.mp4/g) || []).length,8,
        'the home includes the preview, the club film and all six experience videos');
    assert.doesNotMatch(home,/wf-founding-price|Standard annual membership:|\$\d/);
    browser = await chromium.launch({executablePath:process.env.WATERFRONT_QA_CHROME || undefined});
    for (const [width,height,city,county,program] of [
        [320,740,'Fort Lauderdale','Broward'],
        [390,844,'Miami','Miami-Dade','member'],
        [412,850,'West Palm Beach','Palm Beach','sponsor'],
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
        page.setDefaultTimeout(10000);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(origin,{waitUntil:'domcontentloaded'});
        assert.equal(await page.locator('form#waterfront-form').count(),0);
        const launch = page.locator('.hero').getByRole('link',{name:/Open interest form/});
        const headerLaunch = page.locator('.mast').getByRole('link',{name:'Request to join'});
        const invitation = page.getByRole('dialog',{name:/Come for brunch.*Stay for the friends/});
        await invitation.waitFor();
        assert.equal(await invitation.getByRole('listitem').count(),3);
        await page.waitForFunction(()=>document.querySelector('#wfInterestInvitation img')?.naturalWidth>0);
        assert.ok(await invitation.evaluate(el=>el.getBoundingClientRect().width<=720 && el.scrollWidth<=el.clientWidth+1
            && el.getBoundingClientRect().height<=el.querySelector('.wf-invitation-layout').getBoundingClientRect().height+3),
        'The invitation must fit its content without a blank lower area');
        if ([390,1440].includes(width)) await page.screenshot({path:join(dir,`invitation-${width}.png`),animations:'disabled'});
        if (width === 320) {
            await invitation.getByRole('button',{name:'Not now'}).click();
            await page.reload({waitUntil:'domcontentloaded'});
            assert.ok(!(await invitation.isVisible()),'not prompted again in the same tab');
            await launch.click();
        } else {
            await invitation.getByRole('button',{name:/Save my seat/}).click();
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
        const menuToggle = page.getByRole('button',{name:'Menu',exact:true});
        const menu = page.getByRole('navigation',{name:'Main',exact:true});
        if (width <= 960) {
            assert.ok(await menuToggle.isVisible());
            assert.ok(!await menu.isVisible());
            await menuToggle.focus();
            await page.keyboard.press('Enter');
            assert.equal(await menuToggle.getAttribute('aria-expanded'),'true');
            assert.deepEqual(await menu.getByRole('link').allTextContents(),
                ['The experiences','The club','For partners','Member sign-in','Request to join']);
            await page.keyboard.press('Tab');
            await page.waitForFunction(() => document.activeElement?.getAttribute('href') === '#experiences');
            if (width === 390) await page.screenshot({path:join(dir,'mobile-menu.png'),animations:'disabled'});
            await page.keyboard.press('Escape');
            assert.ok(!await menu.isVisible());
            assert.equal(await menuToggle.getAttribute('aria-expanded'),'false');
            await menuToggle.click();
        } else {
            assert.ok(await menu.isVisible());
            assert.ok(!await menuToggle.isVisible());
            assert.ok(await menu.evaluate(el => Math.min(...[...el.querySelectorAll('a')].map(a => parseFloat(getComputedStyle(a).fontSize))) >= 15));
        }
        await headerLaunch.click();
        await dialog.getByRole('heading',{name:'Where are you based?'}).waitFor();
        await page.keyboard.press('Escape');
        await page.waitForFunction(mobile => document.activeElement?.matches(
            mobile ? '[data-wf-menu-toggle]' : '.mast [data-wf-interest-open]'), width <= 960);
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
        const memberPhone=dialog.getByLabel('Phone');
        assert.notEqual(await memberPhone.getAttribute('required'),null);
        assert.ok(!(await memberPhone.evaluate(input=>input.checkValidity())));
        if (width===320) {
            const form=dialog.locator('form');
            const incomplete=await form.evaluate(form=>Object.fromEntries(new FormData(form)));
            const blank=await page.request.post(origin+'/?action=apply',{
                form:{...incomplete,consent:'1',recaptcha_token:'local-fixture-token'},maxRedirects:0,
            });
            assert.equal(blank.status(),303);
            assert.equal(blank.headers().location,'/#interest');
            assert.equal(php(['-r','require "src/bootstrap.php"; echo connectClub()->query("SELECT COUNT(*) FROM club_website_requests")->fetchColumn();']),'0');
        }
        if (width===390) {
            await memberPhone.pressSequentially('9545550110');
            assert.equal(await memberPhone.inputValue(),'(954) 555-01 10');
            await memberPhone.press('Backspace');
            assert.equal(await memberPhone.inputValue(),'(954) 555-01 1');
            assert.ok(!(await memberPhone.evaluate(input=>input.checkValidity())));
            await memberPhone.pressSequentially('0');
            assert.equal(await memberPhone.inputValue(),'(954) 555-01 10');
        } else {
            await memberPhone.fill('+1 (954) 555-0110');
            assert.equal(await memberPhone.inputValue(),'(954) 555-01 10');
        }
        await dialog.getByRole('checkbox',{name:/Waterfront may contact me/}).check();
        if (width === 320) {
            await dialog.getByRole('button',{name:/Send my interest/}).click();
            await dialog.getByRole('heading',{name:'We received your request.'}).waitFor();
            assert.equal(await dialog.getByRole('link',{name:/Create an account/}).getAttribute('href'),'/club/index.php?view=signup');
            assert.equal(await dialog.getByRole('link',{name:'Sign in'}).getAttribute('href'),'/club/index.php?view=login');
            await dialog.getByRole('button',{name:/wait to be contacted/}).click();
            assert.ok(!(await dialog.isVisible()));
        } else {
            await dialog.getByRole('button',{name:program ? 'Send & sign up' : 'Send & sign in'}).click();
            await page.waitForURL(url=>url.pathname==='/club/index.php' && url.searchParams.get('view')===(program?'signup':'login'));
            await page.getByRole('heading',{name:program?'Create your free account':'Sign in'}).waitFor();
        }
        if (program) {
            const email = `waterfront-${width}@example.test`;
            assert.equal(await page.getByLabel('Your name').inputValue(),'Website QA '+width);
            assert.equal(await page.getByLabel('Email address').inputValue(),email);
            assert.equal(await page.getByLabel('County').inputValue(),county);
            assert.ok(!page.url().includes(email));
            const saved=page.locator('.wf-signup-prefill');
            await saved.getByText('Your phone number is already with your request.',{exact:true}).waitFor();
            assert.ok(await saved.getByLabel('Your name').isHidden());
            assert.equal(await page.locator('input[name=phone]').count(),0);
            assert.ok(await page.locator('input[name=program][value=member]').isChecked());
            if (width===390) {
                await saved.getByText('Edit contact details',{exact:true}).click();
                await saved.getByLabel('Your name').waitFor();
                await saved.getByText('Edit contact details',{exact:true}).click();
            }
            await page.locator(`input[name=program][value=${program}]`).check();
            await page.getByLabel(/Password \(at least/).fill('Disposable-QA-323');
            await page.getByRole('checkbox',{name:/I am 18 or older/}).check();
            await page.getByRole('button',{name:'Create your free account'}).click();
            await page.getByRole('heading',{name:'Check your email'}).waitFor();
            await page.getByRole('link',{name:'Sign in',exact:true}).last().click();
            await page.getByLabel('Email address').fill(email);
            await page.getByLabel('Password',{exact:true}).fill('Disposable-QA-323');
            await page.getByRole('button',{name:'Sign in'}).click();
            await page.getByText('Verify your email before signing in.').waitFor();
            const captured = (await readFile(join(dir,'mail.jsonl'),'utf8')).trim().split(/\r?\n/).map(JSON.parse).find(mail=>mail.to===email);
            assert.ok(captured,'Signup generated a verification email to the fixture inbox');
            await page.goto(captured.url);
            await page.getByRole('button',{name:'Verify your email'}).click();
            await page.getByText('Email verified. You can now sign in.').waitFor();
            await page.getByLabel('Email address').fill(email);
            await page.getByLabel('Password',{exact:true}).fill('Disposable-QA-323');
            await page.getByRole('button',{name:'Sign in'}).click();
            await page.getByRole('heading',{name:'Welcome, Website',exact:true}).waitFor();
            const invite = page.locator('[data-wf-application-invite]');
            await invite.getByRole('link',{name:'Continue my application'}).waitFor();
            await page.screenshot({path:join(dir,program+'-invite.png'),animations:'disabled'});
            await invite.getByRole('button',{name:'Maybe later'}).click();
            await page.reload();
            assert.equal(await invite.isVisible(),false,'Dismissing the invitation lasts for the session');
            const signedInSignup=await page.request.get(origin+'/club/index.php?view=signup',{maxRedirects:0});
            assert.equal(signedInSignup.status(),303);
            assert.equal(signedInSignup.headers().location,'index.php?view=dashboard');
            assert.equal(await page.locator('.wf-onboarding-home time').count(),0,'Drafts do not show the payment schedule');
            const toggle = page.getByRole('button',{name:'Toggle navigation'});
            await toggle.click();
            await page.waitForFunction(() => {
                const drawer = document.getElementById('wf-sidebar');
                return drawer && Math.abs(drawer.getBoundingClientRect().left) < 1 && drawer.closest('.sidebar-open');
            },undefined,{timeout:4000});
            await page.screenshot({path:join(dir,`${program}-navigation-mobile.png`),animations:'disabled'});
            await page.locator('#wf-sidebar').getByRole('link',{name:'Settings',exact:true}).click({timeout:5000});
            await page.getByRole('heading',{name:'Settings',exact:true}).waitFor();
            await page.locator('.wf-account-settings').getByRole('link',{name:'My Profile'}).click({timeout:5000});
            await page.locator('[data-panel-shell][data-nav-ready]').waitFor();
            const annual = page.locator('#membership-billing');
            const startApplication = annual.getByRole('button',{name:'Continue my application'});
            await startApplication.click();
            const wizard = annual.getByRole('dialog');
            await wizard.getByText('Step 2 of 4').waitFor();
            const bounds = await wizard.boundingBox();
            assert.ok(bounds && bounds.width === width && bounds.x === 0);
            await page.keyboard.press('Escape');
            assert.equal(await wizard.isVisible(),false);
            assert.equal(await startApplication.evaluate(button=>document.activeElement===button),true);
            await startApplication.click();
            assert.equal(await page.getByRole('button',{name:/Pay annual|Pay monthly/}).count(),0);
            if (program === 'member') {
                assert.equal(await annual.getByRole('button',{name:'Send application for review'}).count(),0);
                assert.match(await annual.getByLabel('Phone number').inputValue(),/954.*555.*0110/);
                await annual.getByLabel('Introduce yourself').fill('A fictional member for the browser test.');
                await annual.getByLabel('Profile photo (required)').setInputFiles({name:'qa-photo.png',mimeType:'image/png',
                    buffer:execFileSync('php',['-r','imagepng(imagecreatetruecolor(20,20));'],{env,windowsHide:true})});
                await wizard.locator('[data-wf-photo-preview]').evaluate(img=>img.decode());
                await annual.getByRole('button',{name:'Save and continue'}).click();
                await wizard.getByText('Step 3 of 4').waitFor();
                await wizard.getByLabel('My interests').fill('pil');
                await wizard.getByRole('button',{name:'Pilates',exact:true}).click();
                await wizard.getByLabel('My interests').fill('Cuban cooking');
                await wizard.getByLabel('My interests').press('Enter');
                await wizard.getByRole('button',{name:'Remove Cuban cooking'}).click();
                await wizard.getByLabel('My interests').fill('Sunset sketching');
                await wizard.getByLabel('My interests').press('Enter');
                for (const name of ['Sailing','Kayaking','Yoga','Brunch','Tennis','Baking']) {
                    await wizard.getByLabel('My interests').fill(name);
                    await wizard.getByLabel('My interests').press('Enter');
                }
                assert.equal(await wizard.getByText('8 / 8',{exact:true}).isVisible(),true);
                assert.equal(await wizard.getByLabel('My interests').isVisible(),false);
                for (const name of ['Sailing','Kayaking','Yoga','Brunch','Tennis','Baking']) {
                    await wizard.getByRole('button',{name:'Remove '+name,exact:true}).click();
                }
                assert.equal(await wizard.getByLabel('My interests').isVisible(),true);
                await wizard.getByText('With my daughter',{exact:true}).click();
                await wizard.getByText('Date night with my partner',{exact:true}).click();
                const socialInput = wizard.getByLabel('Social profiles');
                await socialInput.fill('https://x.com/qa_waterfront');
                await wizard.getByRole('button',{name:'Add link'}).click();
                const supported = 'Instagram, Facebook, LinkedIn or TikTok';
                assert.ok((await socialInput.evaluate(input => input.validationMessage)).includes(supported));
                assert.ok((await wizard.locator('#wf-social-networks').innerText()).includes(supported));
                await socialInput.fill('https://www.instagram.com/qa.waterfront/');
                await wizard.getByRole('button',{name:'Add link'}).click();
                await socialInput.fill('https://www.linkedin.com/in/waterfront-qa');
                await wizard.getByRole('button',{name:'Add link'}).click();
                await wizard.getByRole('button',{name:'Remove LinkedIn'}).click();
                await socialInput.fill('https://www.linkedin.com/in/waterfront-qa');
                await socialInput.press('Enter');
                await socialInput.fill('https://www.facebook.com/qa.waterfront');
                await wizard.getByRole('button',{name:'Add link'}).click();
                await socialInput.fill('https://www.tiktok.com/@qa.waterfront');
                await page.screenshot({path:join(dir,'member-preferences-mobile.png'),animations:'disabled'});
                await wizard.getByRole('button',{name:'Save and review'}).click();
                await wizard.getByText('Step 4 of 4').waitFor();
                await wizard.getByRole('button',{name:'Edit preferences'}).click();
                await wizard.getByText('Step 3 of 4').waitFor();
                await wizard.getByRole('button',{name:'Remove Sunset sketching'}).waitFor();
                await wizard.getByRole('button',{name:'Save and review'}).click();
                await wizard.getByText('Step 4 of 4').waitFor();
                await wizard.locator('.wf-profile-bio').getByText('A fictional member for the browser test.',{exact:true}).waitFor();
                await wizard.locator('.wf-application-answer').getByText('Sunset sketching',{exact:true}).waitFor();
                await wizard.locator('.wf-application-answer').getByText('With my daughter',{exact:true}).waitFor();
                assert.equal(await wizard.getByRole('link',{name:/Instagram/}).getAttribute('href'),'https://www.instagram.com/qa.waterfront/');
                assert.equal(await wizard.getByRole('link',{name:/Facebook/}).getAttribute('href'),'https://www.facebook.com/qa.waterfront');
                assert.equal(await wizard.getByRole('link',{name:/LinkedIn/}).getAttribute('href'),'https://www.linkedin.com/in/waterfront-qa');
                assert.equal(await wizard.getByRole('link',{name:/TikTok/}).getAttribute('href'),'https://www.tiktok.com/@qa.waterfront');
                await page.reload();
                await startApplication.click();
                await wizard.getByText('Step 4 of 4').waitFor();
                assert.equal(await annual.getByLabel('Organization').count(),0);
            } else {
                await annual.getByLabel('Organization').fill('QA Waterfront Vendor');
                const description = wizard.getByLabel('About your business');
                const editor = wizard.locator('[data-wf-editor]');
                const count = editor.locator('[data-wf-count]');
                assert.equal(await description.getAttribute('maxlength'),'2000');
                await description.fill('Studio');
                await description.selectText();
                await editor.getByRole('button',{name:'Bold'}).click();
                assert.equal(await description.inputValue(),'**Studio**');
                assert.equal(await count.innerText(),'10 / 2,000 · 1,990 left');
                await description.fill('x'.repeat(2001));
                assert.equal(await description.inputValue().then(value=>value.length),2000);
                assert.equal(await count.innerText(),'2,000 / 2,000 · 0 left');
                await description.fill('**Studio**\n- *Workshops*\n- <img src=x>');
                await editor.getByRole('button',{name:'Preview'}).click();
                assert.equal(await editor.locator('.wf-rich-preview li em').innerText(),'Workshops');
                assert.equal(await editor.locator('.wf-rich-preview img').count(),0);
                await editor.getByRole('button',{name:'Preview'}).click();
                assert.equal(await wizard.locator('input[name=vendor]').count(),0);
                for (const viewport of [{width:320,height:740},{width,height},{width:1440,height:900}]) {
                    await page.setViewportSize(viewport);
                    assert.ok(await wizard.evaluate(el=>el.scrollWidth<=el.clientWidth+1),'Sponsor application fits its dialog');
                }
                await page.setViewportSize({width,height});
                assert.equal(await annual.getByLabel('Preferred pricing for members').count(),0);
                await wizard.getByLabel('Profile photo (required)').setInputFiles({name:'qa-business.png',mimeType:'image/png',
                    buffer:execFileSync('php',['-r','imagepng(imagecreatetruecolor(20,20));'],{env,windowsHide:true})});
                await wizard.locator('[data-wf-photo-preview]').evaluate(img=>img.decode());
                await wizard.getByLabel('Phone number').fill('9545550123');
                await wizard.getByRole('combobox',{name:/Business address/}).fill('100 N Andrews Ave, Fort Lauderdale, FL');
                await wizard.getByLabel(/Let approved members call/).check();
                await wizard.getByLabel(/Show this photo/).check();
                await editor.scrollIntoViewIfNeeded();
                await page.screenshot({path:join(dir,'vendor-application-mobile.png'),animations:'disabled'});
                await wizard.getByRole('button',{name:'Save and continue'}).click();
                await wizard.getByText('Step 3 of 4').waitFor();
                await wizard.getByText('Dining & Social',{exact:true}).click();
                await wizard.getByText('Fitness & Lifestyle',{exact:true}).click();
                await wizard.locator('#wf-social-input').fill('https://www.instagram.com/qa.business/');
                await wizard.getByRole('button',{name:'Add link'}).click();
                await page.screenshot({path:join(dir,'sponsor-categories-mobile.png'),animations:'disabled'});
                await wizard.getByRole('button',{name:'Save and review'}).click();
                await wizard.getByText('Step 4 of 4').waitFor();
                await wizard.getByText('QA Waterfront Vendor',{exact:true}).waitFor();
                assert.equal(await wizard.locator('.wf-profile-bio strong').innerText(),'Studio');
                assert.equal(await wizard.locator('.wf-profile-bio li').count(),2);
                assert.equal(await wizard.getByRole('link',{name:/Instagram/}).getAttribute('href'),'https://www.instagram.com/qa.business/');
                assert.equal(await wizard.getByRole('link',{name:/954/}).getAttribute('href'),'tel:+19545550123');
                await wizard.locator('.wf-review-member img').evaluate(img=>img.decode());
            }
            await page.screenshot({path:join(dir,`${program}-profile-mobile.png`),animations:'disabled'});
            await page.setViewportSize({width:1440,height:900});
            const desktopDialog=await wizard.boundingBox();
            assert.ok(desktopDialog && desktopDialog.width < 800 && desktopDialog.x > 0);
            await page.screenshot({path:join(dir,`${program}-profile-desktop.png`),animations:'disabled'});
            if (program==='sponsor') {
                assert.ok(await wizard.getByRole('button',{name:'Send application for review'}).isVisible());
                await wizard.getByRole('link',{name:'Add first experience'}).click();
                await page.locator('[data-panel-shell][data-nav-ready]').waitFor();
                const experience=page.locator('#new-host-experience');
                await experience.getByLabel('Title',{exact:true}).fill('QA January brunch');
                await experience.getByLabel('Venue name').fill('QA test venue');
                await experience.getByLabel('Capacity').fill('15');
                const venue='Tao Sawgrass, North Flamingo Road, Sunrise, FL';
                await page.route('**/index.php?view=address-suggestions',route=>route.fulfill({json:{suggestions:[{value:venue}]}}));
                await experience.getByLabel('Venue address').fill('Tao Sawgrass');
                await experience.getByRole('option',{name:venue}).click();
                assert.equal(await experience.getByLabel('Venue address').inputValue(),venue);
                await experience.getByLabel('Description',{exact:true}).fill('A fictional monthly waterfront group brunch.');
                await experience.getByLabel('Cover photo').setInputFiles('public/member-home-terrace-v1.webp');
                const memberPrice=experience.getByLabel('Preferred pricing for members');
                await memberPrice.pressSequentially('23');
                assert.equal(await memberPrice.inputValue(),'$23.00');
                await memberPrice.pressSequentially('45.67');
                assert.equal(await memberPrice.inputValue(),'$2,345.67');
                assert.equal(await experience.locator('[name=monthly_commitment]').count(),0);
                await experience.getByLabel('Event date').fill('2030-01-10');
                await experience.getByLabel('Start time').fill('10:00');
                await experience.getByLabel('Duration').selectOption('120');
                await experience.getByLabel('External booking link').fill('https://tickets.example.org/brunch');
                assert.equal(await experience.locator('input[name=deadline]').count(),0);
                await experience.getByRole('button',{name:'Save experience and send application'}).click();
                await page.waitForURL(/view=hosted-experiences&saved=/);
                const savedRow=page.locator('#hosted-table article').filter({hasText:'QA January brunch'});
                await savedRow.getByText('Saved',{exact:true}).waitFor();
                assert.equal(await experience.evaluate(el=>el.open),false);
                await savedRow.getByRole('link',{name:'Edit',exact:true}).click();
                assert.equal(await page.locator('.wf-list-detail').getByLabel('Venue address').inputValue(),venue);
                assert.equal(await page.getByRole('button',{name:'Send for Waterfront review'}).count(),0);
                await page.goto(origin+'/club/index.php?view=profile');
            } else await annual.getByRole('button',{name:'Send application for review'}).click();
            await annual.getByText('In review',{exact:true}).waitFor();
            assert.equal(await annual.locator('.wf-onboarding-status').count(),1);
            assert.equal(await annual.getByRole('button',{name:/Send application|Pay annual|Pay monthly/}).count(),0);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            await page.setViewportSize({width,height});
            const edit = annual.getByRole('button',{name:'Edit application',exact:true});
            await edit.click();
            if (program === 'member') {
                await wizard.getByRole('button',{name:'Edit profile'}).click();
                assert.equal(await wizard.getByRole('combobox',{name:'County'}).inputValue(),county);
                assert.equal(await wizard.getByLabel(/City, neighborhood/).inputValue(),city);
                assert.equal(await wizard.getByLabel('Show my county on my profile').isChecked(),false);
                await wizard.getByRole('combobox',{name:'County'}).selectOption('Broward');
                const addressInput=wizard.getByRole('combobox',{name:/City, neighborhood/});
                const suggestion=wizard.getByRole('option',{name:'100 N Andrews Ave, Fort Lauderdale, FL'});
                await addressInput.fill('100 N And');
                await suggestion.waitFor();
                await wizard.getByText('Google Maps',{exact:true}).waitFor();
                await addressInput.press('Escape');
                assert.ok(await wizard.isVisible());
                assert.equal(await addressInput.getAttribute('aria-expanded'),'false');
                await addressInput.fill('100 N Andr');
                await suggestion.waitFor();
                await addressInput.press('ArrowDown');
                await addressInput.press('Enter');
                assert.equal(await addressInput.inputValue(),'100 N Andrews Ave, Fort Lauderdale, FL');
                await addressInput.fill('100 N Andrews');
                await suggestion.click();
                assert.equal(await addressInput.inputValue(),'100 N Andrews Ave, Fort Lauderdale, FL');
                assert.ok(await wizard.evaluate(el=>el.scrollWidth<=el.clientWidth+1));
                await wizard.getByLabel('Contact email').fill('new-contact@example.test');
                await wizard.getByLabel('Phone number').fill('9545550119');
                await wizard.getByLabel('Show my county on my profile').check();
                await page.screenshot({path:join(dir,'application-edit-mobile.png'),animations:'disabled'});
                await wizard.getByRole('button',{name:'Save changes',exact:true}).click();
                await wizard.getByText('Step 4 of 4').waitFor();
                await wizard.getByRole('button',{name:'Edit preferences'}).click();
                await wizard.getByText('Step 3 of 4').waitFor();
                await wizard.getByLabel('My interests').fill('Sailing');
                await wizard.getByRole('button',{name:'Save and review'}).click();
                await wizard.getByText('Step 4 of 4').waitFor();
                await wizard.locator('.wf-application-answer').getByText('Sailing',{exact:true}).waitFor();
                await wizard.getByRole('button',{name:'Done'}).click();
                const heading=page.locator('.wf-portrait-heading');
                await heading.getByText('Broward County').waitFor();
                assert.doesNotMatch(await heading.innerText(),/100 N Andrews/);
                await edit.click();
                await wizard.getByRole('button',{name:'Edit profile'}).click();
                assert.equal(await addressInput.inputValue(),'100 N Andrews Ave, Fort Lauderdale, FL');
                await wizard.getByLabel('Show my county on my profile').uncheck();
                await wizard.getByRole('button',{name:'Save changes',exact:true}).click();
                await wizard.getByText('Step 4 of 4').waitFor();
                await page.keyboard.press('Escape');
                assert.doesNotMatch(await heading.innerText(),/County|100 N Andrews/);
            } else {
                await wizard.getByRole('button',{name:'Edit organization'}).click();
                assert.equal(await wizard.getByLabel('About your business').inputValue(),'**Studio**\n- *Workshops*\n- <img src=x>');
                await wizard.getByRole('button',{name:'Save and continue'}).click();
                await wizard.getByRole('button',{name:'Save and review'}).click();
                await wizard.getByRole('link',{name:'Edit first experience'}).click();
                const draft=page.locator('.wf-list-detail');
                assert.equal(await draft.getByLabel('Title',{exact:true}).inputValue(),'QA January brunch');
                await draft.getByLabel('Description',{exact:true}).fill('Updated monthly waterfront brunch.');
                await draft.getByRole('button',{name:'Save changes',exact:true}).click();
                await page.waitForURL(/view=hosted-experiences&saved=/);
                await page.goto(origin+'/club/index.php?view=profile');
                await annual.getByText('In review',{exact:true}).waitFor();
                const portfolio=page.locator('#sponsor-services');
                await portfolio.getByRole('link',{name:'Add service'}).click();
                await page.locator('[data-panel-shell][data-nav-ready]').waitFor();
                await portfolio.getByLabel('Service title').fill('QA Private brunch');
                await portfolio.getByLabel('Service description').fill('**Includes**\n- Catering\n- Music');
                assert.match(await portfolio.locator('[data-wf-count]').innerText(),/2,000/);
                await portfolio.getByLabel('From (USD)').fill('150');
                await portfolio.getByLabel('To (USD)').fill('1,450.50');
                assert.equal(await portfolio.getByLabel('From (USD)').inputValue(),'$150.00');
                assert.equal(await portfolio.getByLabel('To (USD)').inputValue(),'$1,450.50');
                await portfolio.getByLabel('Service photo').setInputFiles({name:'service.png',mimeType:'image/png',
                    buffer:execFileSync('php',['-r','imagepng(imagecreatetruecolor(40,30));'],{env,windowsHide:true})});
                await portfolio.getByRole('button',{name:'Save service'}).click();
                await page.locator('[data-panel-shell][data-nav-ready]').waitFor();
                const servicePhoto=portfolio.locator('.wf-service-card img');
                assert.equal(await servicePhoto.evaluate(img=>getComputedStyle(img).objectFit),'contain');
                assert.ok((await servicePhoto.boundingBox()).height<=200);
                await portfolio.getByRole('button',{name:/QA Private brunch/}).click();
                const popup=portfolio.getByRole('dialog');
                await popup.getByText('Click to contact').click();
                assert.equal(await popup.getByRole('link',{name:/Call/}).getAttribute('href'),'tel:+19545550123');
                await page.screenshot({path:join(dir,'sponsor-service-mobile.png'),animations:'disabled'});
                await popup.getByRole('button',{name:'Close service'}).click();
            }
            await page.setViewportSize({width:1440,height:900});
            await page.screenshot({path:join(dir,`${program}-review-desktop.png`),animations:'disabled'});
            profiles.push({context,page,email,program});
            assert.deepEqual(errors,[]);
            continue;
        }
        await page.goto(origin+'/?join=1#interest',{waitUntil:'domcontentloaded'});
        await dialog.getByRole('heading',{name:'Where are you based?'}).waitFor();
        assert.equal(new URL(page.url()).searchParams.has('join'),false);
        assert.deepEqual(errors,[]);
        await context.close();
    }
    const rows = JSON.parse(php(['-r','require "src/bootstrap.php"; echo json_encode(connectClub()->query("SELECT county,phone,interests,status FROM club_website_requests ORDER BY name")->fetchAll());']));
    assert.deepEqual(rows.map(row => row.county),['Palm Beach','Broward','Miami-Dade','Palm Beach']);
    assert.ok(rows.every(row => row.status==='new' && row.phone==='+1 (954) 555-0110'));
    assert.deepEqual(JSON.parse(rows[1].interests),[]);
    assert.deepEqual(JSON.parse(rows[0].interests),['waterfront-brunch','move-together','fresh-air','with-the-kids','time-for-me','night-out']);
    const partnerContext=await browser.newContext({viewport:{width:390,height:844}});
    await partnerContext.route('https://www.google.com/recaptcha/api.js?**',route=>route.fulfill({
        contentType:'application/javascript',
        body:"window.grecaptcha={ready:fn=>fn(),execute:()=>Promise.resolve('local-fixture-token')};",
    }));
    const partner=await partnerContext.newPage();
    await partnerContext.route('https://**', route => route.request().url().includes('recaptcha/api.js?') ? route.fallback() : route.abort());
    partner.setDefaultTimeout(10000);
    await partner.goto(origin+'/#experiences',{waitUntil:'domcontentloaded'});
    for (const slug of ['mimosa-cruise','mother-daughter-spa','mother-son-chefs-table','morning-terrace','valentine-supper','waterfront-gala']) {
        await partner.locator('.experience-image[data-experience="'+slug+'"]').click();
        const reel=partner.locator('dialog[data-slug="'+slug+'"] video');
        await reel.waitFor();
        await reel.evaluate(video=>video.load());
        await partner.waitForFunction(key=>document.querySelector('dialog[data-slug="'+key+'"] video').videoWidth===720,slug);
        assert.equal(await reel.evaluate(video=>new URL(video.currentSrc).pathname),'/media/'+slug+'.mp4');
        assert.equal(await reel.evaluate(video=>getComputedStyle(video).objectFit),'contain');
        await partner.keyboard.press('Escape');
        assert.ok(await reel.isHidden());
    }
    await partner.getByRole('link',{name:/Explore partnerships/}).click();
    await partner.waitForURL(/\/partners\/$/);
    assert.equal(await partner.locator('#wfInterestInvitation,#wfInterestWizard').count(),0);
    await partner.getByRole('heading',{name:/Host an experience/}).waitFor();
    assert.ok(await partner.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
    const partnerForm=partner.locator('#waterfront-partner-form');
    const sponsorSignup=await partner.getByRole('link',{name:/Join as a sponsor/}).getAttribute('href');
    await partner.goto(origin+sponsorSignup);
    assert.ok(await partner.locator('input[name=program][value=sponsor]').isChecked());
    await partner.goBack();
    const locationStep=partnerForm.locator('[data-vnv-step="1"]');
    const locationInput=locationStep.getByRole('combobox');
    const locationNext=locationStep.getByRole('button',{name:/Continue/});
    assert.ok(await locationNext.isDisabled());
    assert.ok(!(await partnerForm.getByLabel('Contact name').isVisible()));
    await locationInput.fill('Tampa');
    await locationStep.getByRole('button',{name:'Check location'}).click();
    await partnerForm.getByRole('alert').getByText(/Currently accepting locations in: Broward, Miami-Dade, Palm Beach/).waitFor();
    assert.ok(await locationNext.isDisabled());
    await locationInput.fill('Fort Lau');
    await locationStep.getByRole('option',{name:'Fort Lauderdale, Broward County'}).click();
    await locationStep.getByText('Fort Lauderdale · Broward County',{exact:true}).waitFor();
    await partner.screenshot({path:join(dir,'partners-mobile.png'),animations:'disabled',fullPage:true});
    await partner.setViewportSize({width:1440,height:900});
    await partner.screenshot({path:join(dir,'partners-desktop.png'),animations:'disabled',fullPage:true});
    await locationNext.click();
    const proposalStep=partnerForm.locator('[data-vnv-step="2"]');
    await proposalStep.getByRole('button',{name:/Continue/}).click();
    await partnerForm.getByRole('alert').getByText(/Choose at least one/).waitFor();
    await partnerForm.getByLabel('Wellness & movement').check();
    await partnerForm.getByLabel('Family experiences').check();
    await partnerForm.getByLabel('How would guests attend?').selectOption('paid');
    await partnerForm.getByRole('textbox',{name:'Your first experience',exact:true}).fill('A local QA workshop for moms and their kids.');
    assert.equal(await partnerForm.locator('[name=commitment]').count(),0);
    await proposalStep.getByRole('button',{name:/Continue/}).click();
    const contactStep=partnerForm.locator('[data-vnv-step="3"]');
    await contactStep.getByRole('button',{name:/Back/}).click();
    assert.ok(await partnerForm.getByLabel('Wellness & movement').isChecked());
    await proposalStep.getByRole('button',{name:/Continue/}).click();
    await partnerForm.getByLabel('Business or organization').fill('QA Wellness Studio');
    await partnerForm.getByLabel('Contact name').fill('Local Partner QA');
    await partnerForm.getByLabel('Email',{exact:true}).fill('partner-proposal@example.test');
    const partnerPhone=partnerForm.getByLabel('Phone');
    assert.ok(!(await partnerPhone.evaluate(input=>input.checkValidity())));
    await partnerPhone.fill('+1 954 555 0118');
    assert.equal(await partnerPhone.inputValue(),'(954) 555-01 18');
    assert.ok(await partnerPhone.evaluate(input=>input.checkValidity()));
    await partnerForm.getByLabel(/may contact me/).check();
    const partnerPayload=await partnerForm.evaluate(form=>Object.fromEntries(new FormData(form)));
    partnerPayload['partner_interests[]']=['wellness','family'];
    const currentTotal=()=>php(['-r','require "src/bootstrap.php"; echo connectClub()->query("SELECT COUNT(*) FROM club_website_requests")->fetchColumn();']);
    await partner.request.post(origin+'/partners/?action=apply',{form:{...partnerPayload,_token:'forged',recaptcha_token:'local-fixture-token'},maxRedirects:0});
    assert.equal(currentTotal(),'4','Wrong CSRF never writes a proposal');
    await partner.request.post(origin+'/partners/?action=apply',{form:{...partnerPayload,recaptcha_token:'invalid'},maxRedirects:0});
    assert.equal(currentTotal(),'4','Invalid CAPTCHA never writes a proposal');
    for (const phone of ['', '12345']) {
        await partner.request.post(origin+'/partners/?action=apply',{form:{...partnerPayload,phone,recaptcha_token:'local-fixture-token'},maxRedirects:0});
        assert.equal(currentTotal(),'4','A missing or invalid phone never writes a proposal');
    }
    await partner.request.post(origin+'/partners/?action=apply',{form:{...partnerPayload,location_proof:'forged',city:'Tampa',county:'Broward',recaptcha_token:'local-fixture-token'},maxRedirects:0});
    assert.equal(currentTotal(),'4','Unverified or client-asserted counties never create a proposal');
    assert.equal((await partner.request.post(origin+'/?action=apply',{form:{...partnerPayload,recaptcha_token:'local-fixture-token'},maxRedirects:0})).status(),404);
    await partnerForm.getByRole('button',{name:/Send my proposal/}).click();
    await partner.getByRole('heading',{name:'We received your proposal.'}).waitFor();
    await partner.request.post(origin+'/partners/?action=apply',{form:{...partnerPayload,recaptcha_token:'local-fixture-token'},maxRedirects:0});
    assert.equal(currentTotal(),'5','One public submission created one record; replay created none');
    await partner.getByRole('link',{name:/Create a Vendor \/ Sponsor account/}).click();
    await partner.getByRole('heading',{name:'Create your free account'}).waitFor();
    assert.equal(await partner.getByLabel('Your name').inputValue(),'Local Partner QA');
    assert.equal(await partner.getByLabel('Email address').inputValue(),'partner-proposal@example.test');
    await partner.getByText('Your phone number is already with your request.',{exact:true}).waitFor();
    assert.equal(await partner.locator('input[name=phone]').count(),0);
    assert.ok(await partner.locator('input[name=program][value=sponsor]').isChecked());
    await partnerContext.close();
    const adminContext = await browser.newContext();
    const admin = await adminContext.newPage();
    admin.setDefaultTimeout(10000);
    await admin.goto(origin+'/club/index.php?view=login');
    await admin.getByLabel('Email address').fill('onboarding-admin@example.test');
    await admin.getByLabel('Password',{exact:true}).fill('Disposable-QA-323');
    await admin.getByRole('button',{name:'Sign in'}).click();
    await admin.getByRole('heading',{name:'Your club, at a glance.'}).waitFor();
    const adminSignup=await admin.request.get(origin+'/club/index.php?view=signup',{maxRedirects:0});
    assert.equal(adminSignup.status(),303);
    assert.equal(adminSignup.headers().location,'index.php?view=dashboard');
    const csrf=await admin.locator('input[name=csrf]').first().inputValue();
    const blockedData={action:'signup',csrf,email:'blocked-signup@example.test',name:'Do not create',
        county:'Broward',program:'member',password:'Disposable-QA-323',adult_terms:'1'};
    const protectedRoute=await admin.request.post(origin+'/club/index.php?view=signup',{form:blockedData,maxRedirects:0});
    assert.equal(protectedRoute.status(),303);
    assert.equal(protectedRoute.headers().location,'index.php?view=dashboard');
    const otherRoute=await admin.request.post(origin+'/club/index.php?view=home',{form:blockedData,maxRedirects:0});
    assert.equal(otherRoute.status(),409);
    assert.doesNotMatch((await readFile(join(dir,'mail.jsonl'),'utf8')),/blocked-signup@example\.test/);
    const requestRow=admin.locator('.wf-request-row').filter({hasText:'QA Wellness Studio'});
    await requestRow.getByRole('button',{name:'View details'}).click();
    const requestDetails=requestRow.getByRole('dialog',{name:'QA Wellness Studio'});
    await requestDetails.getByText('A local QA workshop for moms and their kids.',{exact:true}).waitFor();
    await requestDetails.getByText('Wellness & movement · Family experiences',{exact:true}).waitFor();
    assert.equal(await requestDetails.getByRole('link',{name:'+1 (954) 555-0118'}).getAttribute('href'),'tel:+19545550118');
    await admin.keyboard.press('Escape');
    await admin.goto(origin+'/club/index.php?view=operations&section=service-area');
    await admin.getByRole('heading',{name:'Service Area',exact:true}).waitFor();
    assert.equal(await admin.getByRole('button',{name:/^Pause (Broward|Miami-Dade|Palm Beach)$/}).count(),3);
    await admin.getByLabel('Add a Florida county').selectOption('Hillsborough');
    await admin.getByRole('button',{name:'Add county',exact:true}).click();
    await admin.getByRole('button',{name:'Pause Hillsborough'}).waitFor();
    const areaContext=await browser.newContext();
    const areaPage=await areaContext.newPage();
    await areaPage.goto(origin+'/partners/');
    const areaForm=areaPage.locator('#waterfront-partner-form');
    const areaToken=await areaForm.locator('input[name=_token]').inputValue();
    const areaId=await areaForm.locator('input[name=request_id]').inputValue();
    const verifyArea=(path, token, location)=>areaPage.request.post(origin+path+'?action=apply',{form:{_token:token,action:'verify_location',location}});
    const verified=await verifyArea('/partners/',areaToken,'33602');
    assert.equal(verified.status(),200);
    const verifiedArea=await verified.json();
    assert.equal(verifiedArea.location.county,'Hillsborough');
    assert.equal(verifiedArea.location.lat,null);
    await areaPage.goto(origin+'/#interest');
    const homeToken=await areaPage.locator('#waterfront-interest-form input[name=_token]').inputValue();
    const verifiedMember=await verifyArea('/',homeToken,'Tampa');
    assert.equal(verifiedMember.status(),200);
    const memberProof=(await verifiedMember.json()).proof;
    await areaPage.request.post(origin+'/partners/?action=apply',{form:{...partnerPayload,_token:areaToken,request_id:areaId,
        location_proof:memberProof,recaptcha_token:'local-fixture-token'},maxRedirects:0});
    assert.equal(currentTotal(),'5','Member verification cannot be reused as partner verification');
    await admin.getByRole('button',{name:'Pause Hillsborough'}).click();
    await admin.getByRole('button',{name:'Enable Hillsborough'}).waitFor();
    await areaPage.request.post(origin+'/partners/?action=apply',{form:{...partnerPayload,_token:areaToken,request_id:areaId,
        location_proof:verifiedArea.proof,recaptcha_token:'local-fixture-token'},maxRedirects:0});
    assert.equal(currentTotal(),'5','Previously verified locations are rejected once the county is paused');
    assert.equal((await verifyArea('/partners/',areaToken,'Tampa')).status(),422);
    await areaContext.close();
    await admin.goto(origin+'/club/index.php?view=operations&section=sponsors');
    await admin.getByRole('row').filter({hasText:'QA Waterfront Vendor'}).getByRole('link',{name:'View profile'}).click();
    assert.equal(await admin.locator('#sponsor-about .wf-profile-bio strong').innerText(),'Studio');
    assert.equal(await admin.locator('#sponsor-experiences article').count(),0);
    assert.equal(await admin.locator('#membership-dossier .wf-sponsor-review-list li').count(),1);
    assert.ok((await admin.locator('#sponsor-services .wf-service-card img').boundingBox()).height<=170);
    assert.equal(await admin.locator('#membership-dossier .wf-service-dialog strong').last().innerText(),'Includes');
    assert.equal(await admin.locator('#membership-dossier .wf-profile-bio img').count(),0);
    assert.equal(await admin.locator('#membership-dossier').getByRole('link',{name:'Edit profile',exact:true}).count(),1);
    await admin.locator('#membership-dossier').getByText('Grant complimentary access',{exact:true}).first().waitFor();
    const approvedAmounts = new Map();
    for (const {page,email,program} of profiles) {
        await admin.goto(origin+'/club/index.php?view=operations&section=membership&q='+encodeURIComponent(email));
        assert.equal(await admin.locator('#membership-dossier').count(),0);
        await admin.setViewportSize({width:390,height:844});
        assert.ok(await admin.getByRole('region',{name:'Membership requests'}).evaluate(node=>node.scrollWidth>node.clientWidth && getComputedStyle(node).overflowX==='auto'));
        await admin.getByRole('link',{name:/View profile for Website QA/}).click();
        const review = admin.locator('#membership-dossier');
        await admin.setViewportSize({width:1440,height:900});
        if (program === 'sponsor') await review.getByRole('checkbox',{name:/First experience and preferred pricing verified/}).check();
        else {
            await review.getByText('A fictional member for the browser test.',{exact:true}).waitFor();
            await review.getByText('new-contact@example.test',{exact:true}).waitFor();
            await review.getByText('Sailing',{exact:true}).waitFor();
            assert.doesNotMatch(await review.innerText(),/100 N Andrews/);
            const photo=await review.getByRole('img',{name:/Application photo/}).getAttribute('src');
            await review.getByRole('img',{name:/Application photo/}).click();
            const viewer=admin.getByRole('dialog',{name:'Photo viewer'});
            await viewer.getByRole('button',{name:'Close photo'}).waitFor();
            assert.equal(await viewer.locator('img').getAttribute('src'),new URL(photo,admin.url()).href);
            await viewer.getByRole('button',{name:'Close photo'}).click();
            await viewer.waitFor({state:'hidden'});
            assert.match((await admin.request.get(origin+'/club/index.php'+photo)).headers()['content-type'],/^image\/jpeg/);
            const visitor = await browser.newContext();
            assert.equal((await visitor.request.get(origin+'/club/index.php'+photo)).status(),401);
            await visitor.close();
        }
        const action=program==='sponsor'?'sponsor-publication':'annual-membership-approve';
        await review.locator('form').filter({has:admin.locator('input[value='+action+']')}).getByRole('button').click();
        await admin.getByText(program==='sponsor'?'Profile published and payment authorized.':'Payment authorized in the applicant’s account. No charge was made.').waitFor();
        await page.setViewportSize({width:390,height:844});
        await page.goto(origin+'/club/index.php?view=dashboard');
        await page.getByRole('link',{name:'View payment status'}).click();
        const annual = page.locator('#membership-billing');
        assert.equal(await annual.getByRole('button',{name:'Edit application'}).count(),0);
        const paymentCard=annual.getByRole('region',{name:program==='sponsor'?/annual sponsor membership/:/annual membership/i});
        await paymentCard.getByText('Approved membership',{exact:true}).waitFor();
        approvedAmounts.set(program,await paymentCard.locator('.wf-billing-amount').innerText());
        await paymentCard.locator('[data-wf-payment-help]').waitFor();
        assert.equal(await annual.locator('time').count(),0);
        assert.equal(await annual.getByRole('button',{name:/Pay annual|Pay monthly/}).count(),0);
        assert.equal(await annual.getByRole('link',{name:'Payment History'}).count(),1);
        assert.doesNotMatch(await annual.innerText(),/Membership statements/);
        assert.ok(await annual.evaluate(node=>node.getBoundingClientRect().right<=innerWidth+1 && node.scrollWidth<=node.clientWidth+1),'the payment view fits without horizontal scrolling');
        await page.locator('[data-panel-shell][data-nav-ready]').waitFor();
        await page.locator('.wf-topbar .wf-avatar').waitFor();
        await page.getByLabel('Account menu').click();
        await page.locator('.wf-account-menu').getByRole('button',{name:'Sign out'}).waitFor();
        await page.keyboard.press('Escape');
        await page.screenshot({path:join(dir,`${program}-approved-mobile.png`),animations:'disabled'});
        await page.goto(origin+'/club/index.php?view=experiences');
        await page.waitForURL(/membership-access\.php$/);
        assert.equal(await page.getByRole('link',{name:'My Events'}).count(),0,'There is no private event access before activation');
    }
    // The provider verifier
    // and credentials are synthetic; no checkout is submitted and no Stripe API is called.
    php(['-r',`require 'src/bootstrap.php'; $db=connectClub();
        $club=new Club($db,sendClubLink(...));
        $operator=$db->query("SELECT * FROM club_users WHERE email='onboarding-admin@example.test'")->fetch();
        $providers=new PaymentProviders($db,$club,static fn()=>null);
        $provider=$providers->save($operator,['provider_type'=>'stripe','provider_name'=>'Local opening fixture',
            'environment'=>'sandbox','public_key'=>'pk_test_browseropening123','secret_key'=>'sk_test_browseropening123','webhook_secret'=>'whsec_browseropening123']);
        $providers->verify($operator,$provider); $providers->activate($operator,$provider);`]);
    for (const {page,program} of profiles) {
        await page.goto(origin+'/club/index.php?view=dashboard');
        const internalLabels=/\b(?:test payment|test mode|test card|sandbox|checkout closed|payments paused|payment unavailable|no real charge)\b/i;
        assert.doesNotMatch(await page.locator('main').innerText(),internalLabels);
        await page.getByRole('link',{name:'Pay membership',exact:true}).click();
        await page.waitForLoadState('load');
        const annual=page.locator('#membership-billing');
        const card=annual.locator('.wf-billing-card');
        const button=card.getByRole('button',{name:'Pay annual membership',exact:true});
        for (const viewport of [{width:320,height:740},{width:390,height:844},{width:1440,height:900}]) {
            await page.setViewportSize(viewport);
            await button.waitFor();
            await page.waitForFunction(()=>parseFloat(getComputedStyle(document.querySelector('#membership-billing .wf-billing-next button')).minHeight)>=44);
            assert.equal(await annual.getByRole('button',{name:'Pay annual membership',exact:true}).count(),1);
            assert.doesNotMatch(await annual.innerText(),internalLabels);
            assert.equal(await card.locator('input[name=action]').inputValue(),'annual-card-prepare');
            assert.equal(await card.locator('[data-wf-card]').getAttribute('data-provider'),'stripe');
            assert.equal(await card.locator('[data-wf-card]').getAttribute('data-environment'),'sandbox');
            assert.ok(await button.isEnabled());
            assert.match(await card.locator('input[name=offer]').inputValue(),/^[a-f0-9]{32}$/);
            assert.equal(await card.locator('.wf-billing-amount').innerText(),approvedAmounts.get(program),'opening checkout preserves the approved amount');
            assert.ok((await button.boundingBox()).height>=44);
            assert.equal(await button.evaluate(el=>getComputedStyle(el).color),'rgb(255, 255, 255)');
            assert.ok(await annual.evaluate(el=>el.scrollWidth<=el.clientWidth+1 && document.documentElement.scrollWidth<=innerWidth+1));
        }
        assert.equal(await annual.getByText('Scheduled opening',{exact:true}).count(),0);
        await page.setViewportSize({width:390,height:844});
        await page.screenshot({path:join(dir,`${program}-payment-ready-mobile.png`),animations:'disabled'});
        if (program==='sponsor') {
            await page.goto(origin+'/club/index.php?view=home');
            await page.getByRole('heading',{name:'Membership payment due'}).waitFor();
            assert.equal(await page.locator('#wf-sidebar').getByRole('link',{name:'Guest CRM'}).count(),0);
            assert.equal(await page.locator('.wf-lounge-shortcuts').getByRole('link',{name:'Payment History'}).count(),0);
            await page.getByRole('button',{name:'Toggle navigation'}).click();
            await page.locator('#wf-sidebar').getByRole('link',{name:'Payment History'}).click();
            await page.getByRole('heading',{name:'No payments recorded'}).waitFor();
            await page.goto(origin+'/club/index.php?view=hosted-experiences');
            const listing=page.locator('.wf-host-entry').filter({hasText:'QA January brunch'});
            await listing.locator('img').evaluate(el=>el.decode());
            await listing.click();
            await page.locator('[data-panel-shell][data-nav-ready]').waitFor();
            await page.locator('.wf-host-detail .wf-journal-cover img').evaluate(el=>el.decode());
            assert.equal(await page.locator('#hosted-table').count(),0);
            assert.equal(await page.locator('.wf-host-detail h1').innerText(),'QA January brunch');
            assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
            await page.screenshot({path:join(dir,'sponsor-experience-390.png'),animations:'disabled'});
        }
    }
    // A confirmed checkout must open discovery without granting a paid term or exposing private profiles.
    php(['-r',`require 'src/bootstrap.php'; $db=connectClub(); $now=time();
        $db->exec("INSERT INTO club_membership_sandbox_checkouts (offer_id,provider_account,provider_session,checkout_url,created_at,interval_unit)
            SELECT o.id,'embedded:fixture','pi_'||o.id,'',$now,'month' FROM club_membership_offers o");
        $db->exec("INSERT INTO club_membership_sandbox_payments (offer_id,provider_session,provider_payment,amount_cents,currency,verified_at)
            SELECT offer_id,provider_session,provider_session,2900,'USD',$now FROM club_membership_sandbox_checkouts");
        $db->exec("INSERT INTO club_experiences VALUES ('".Club::issueId()."','Waterfront walk','A morning walk.','solo','Park, Fort Lauderdale',".($now+86400).",".($now+90000).",".($now+85000).",20,'published','free')");`]);
    for (const {page,program,email} of profiles) {
        const login = await fetch(origin+'/club/api.php?action=login', {method:'POST',
            headers:{'Content-Type':'application/json'},body:JSON.stringify({email,password:'Disposable-QA-323'})});
        assert.equal(login.status,200);
        const {token} = await login.json();
        const app = await fetch(origin+'/club/index.php?view=home', {
            headers:{'X-Waterfront-Panel':'1',Authorization:'Bearer '+token}});
        assert.equal(app.status,200);
        const appHome = await app.text();
        assert.match(appHome,/data-mobile-tabs=/);
        assert.match(appHome,/id="community"/);
        assert.match(appHome,/id="my-calendar"/);
        assert.match(appHome,/href="\?view=connections"/);
        assert.match(appHome,/href="\?view=messages"/);
        assert.doesNotMatch(appHome,/Concept image|href="\?view=tickets"/);
        if (program==='sponsor') assert.match(appHome,/href="\?view=guest-crm"/);
        await page.goto(origin+'/club/index.php?view=home');
        await page.locator('#wf-sidebar').getByRole('link',{name:'Experience map',exact:true,includeHidden:true}).waitFor({state:'attached'});
        await page.locator('#wf-map.leaflet-container').waitFor();
        assert.equal(await page.locator('#community [data-kind=member]').count(),0);
        assert.equal(await page.locator('#community [data-share-city]').count(),0);
        for (const width of [390,1440]) {
            await page.setViewportSize({width,height:870});
            assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
            await page.screenshot({path:join(dir,`${program}-discovery-${width}.png`),animations:'disabled'});
        }
        if (program==='sponsor') {
            await page.locator('.wf-lounge-hero').getByRole('link',{name:'Guest CRM'}).click();
            await page.getByRole('heading',{name:'Guest CRM'}).waitFor();
            await page.getByRole('link',{name:'Add contact'}).click();
            await page.locator('#guest-contact input[name="name"]').fill('Private guest');
            await page.locator('#guest-contact button').click();
            await page.getByText('Private guest',{exact:true}).waitFor();
            await page.goto(origin+'/club/index.php?view=home');
            await page.locator('.wf-lounge-shortcuts').getByRole('link',{name:'Club events'}).click();
        } else await page.locator('.wf-lounge-hero').getByRole('link',{name:'Explore Experiences'}).click();
        await page.getByRole('link',{name:'View experience: Waterfront walk'}).click();
        await page.getByText('A morning walk.').waitFor();
        assert.equal(await page.getByRole('button',{name:'RSVP'}).count(),0);
        if (program==='member') {
            await page.getByRole('button',{name:'Add to my calendar'}).click();
            await page.getByRole('link',{name:'See in my calendar'}).click();
            const day=page.locator('.wf-week-item').filter({hasText:'Waterfront walk'});
            await day.getByText('My plans',{exact:true}).waitFor();
            await day.getByRole('link',{name:'View experience'}).click();
            await page.getByRole('button',{name:'Remove from my calendar'}).click();
            await page.getByRole('button',{name:'Add to my calendar'}).waitFor();
        }
        await page.goto(origin+'/club/membership-access.php?section=history');
        await page.locator('.wf-statement summary').getByText('$29.00 USD').waitFor();
        assert.equal(await page.locator('.wf-statement li').count(),1);
        assert.equal(await page.locator('input[name=payment_method]').count(),0);
        await page.goto(origin+'/club/membership-access.php');
        await page.locator('#membership-billing').getByRole('link',{name:program==='sponsor'?'Guest CRM':'Explore experiences',exact:true}).waitFor();
        assert.equal(await page.locator('#wf-payment-form').count(),0);
    }
    const visitor=profiles.find(p=>p.program==='member').page;
    const host=profiles.find(p=>p.program==='sponsor').page;
    const listingUrl=origin+'/club/index.php?view=experiences';
    await visitor.goto(origin+'/club/index.php?view=directory');
    await visitor.getByRole('button',{name:'List my profile'}).click();
    await visitor.getByRole('button',{name:'Hide my profile'}).waitFor();
    await host.goto(origin+'/club/index.php?view=directory&type=member');
    await host.locator('.wf-directory-card').getByText(/Website QA/).waitFor();
    await visitor.getByRole('button',{name:'Hide my profile'}).click();
    await visitor.getByRole('button',{name:'List my profile'}).waitFor();
    await host.reload();
    await host.getByText('No matching profiles.',{exact:false}).waitFor();
    for (const page of [visitor,host]) {
        await page.setViewportSize({width:390,height:844});
        await page.goto(origin+'/club/index.php?view=profile#private-connections');
        await page.getByRole('button',{name:'Allow private connections'}).click();
        await page.getByText('Turn off connections',{exact:true}).waitFor();
    }
    await visitor.goto(listingUrl);
    await visitor.getByRole('link',{name:'View experience: QA January brunch'}).click();
    const details=visitor.locator('#discover-details');
    await details.getByRole('button',{name:'Add to my calendar'}).click();
    await details.getByRole('link',{name:'See in my calendar'}).waitFor();
    await details.getByRole('button',{name:'Remove from my calendar'}).waitFor();
    await details.locator('.wf-journal-cover img').evaluate(img=>img.decode());
    await details.getByRole('link',{name:'View host profile'}).click();
    await visitor.getByRole('heading',{name:'QA Waterfront Vendor',exact:true}).waitFor();
    await visitor.goBack();
    await details.getByRole('link',{name:'Ask about this experience'}).click();
    await visitor.locator('[data-draft-reference]').getByRole('link',{name:'QA January brunch'}).waitFor();
    await visitor.locator('#wf-chat-message').fill('Where should I park?');
    await visitor.getByRole('button',{name:'Send',exact:true}).click();
    await visitor.locator('.chat-message-text').getByText(/Where should I park/).waitFor();
    assert.equal(await visitor.locator('#chat-compose').count(),0);
    await visitor.locator('.chat-stage').getByRole('link',{name:/QA January brunch/}).click();
    await details.getByRole('link',{name:'View my question'}).waitFor();
    await visitor.locator('[data-panel-shell][data-nav-ready]').waitFor();
    await details.locator('.wf-journal-cover img').evaluate(img=>img.decode());
    await visitor.screenshot({path:join(dir,'member-experience-390.png'),animations:'disabled'});
    await host.goto(origin+'/club/index.php?view=guest-crm');
    await host.getByRole('link',{name:'Read question'}).waitFor();
    assert.equal(await host.locator('.wf-user-table tbody tr').filter({hasText:'Website QA'}).count(),1);
    await host.screenshot({path:join(dir,'host-inquiry-crm-390.png'),animations:'disabled'});
    await host.getByRole('link',{name:'Read question'}).click();
    await host.locator('.chat-message-text').getByText('Where should I park?',{exact:true}).waitFor();
    await host.locator('.chat-bubble').getByRole('link',{name:'QA January brunch'}).waitFor();
    await host.getByRole('button',{name:'Accept & reply'}).click();
    await host.locator('#wf-chat-message').waitFor();
    await host.goto(origin+'/club/index.php?view=guest-crm');
    assert.equal(await host.getByRole('link',{name:'Open chat'}).count(),1);
    await host.getByRole('link',{name:'Open chat'}).click();
    await visitor.reload();
    await details.getByRole('link',{name:'Message host'}).click();
    await visitor.locator('[data-panel-shell][data-nav-ready]').waitFor();
    await visitor.locator('[data-draft-reference]').getByRole('link',{name:/QA January brunch/}).waitFor();
    await visitor.locator('#wf-chat-message').fill('Which entrance should I use?');
    await visitor.locator('#chat-compose button').click();
    await visitor.locator('.chat-message-text').getByText('Which entrance should I use?',{exact:true}).waitFor();
    assert.equal(await visitor.locator('[data-draft-reference]').count(),0);
    assert.equal(await visitor.locator('.chat-bubble .wf-chat-reference').count(),2);
    await host.reload();
    await host.locator('.chat-message-text').getByText('Which entrance should I use?',{exact:true}).waitFor();
    await visitor.locator('.chat-stage').getByRole('link',{name:/QA January brunch/}).last().click();
    await visitor.goto(origin+'/club/index.php?view=mine');
    await visitor.getByText('My plans · private note',{exact:true}).waitFor();
    await visitor.getByRole('link',{name:'View experience',exact:true}).click();
    await details.getByRole('button',{name:'Remove from my calendar'}).click();
    await details.getByRole('button',{name:'Add to my calendar'}).waitFor();
    await visitor.goto(origin+'/club/index.php?view=mine');
    await visitor.getByText('No upcoming plans',{exact:true}).waitFor();
    php(['-r',`require 'src/bootstrap.php'; connectClub()->exec('UPDATE club_membership_billing SET payments_enabled=0 WHERE id=1');`]);
    for (const {context,page} of profiles) {
        await page.goto(origin+'/club/membership-access.php');
        const card=page.locator('#membership-billing .wf-billing-card');
        await card.locator('[data-wf-payment-help]').waitFor();
        assert.equal(await card.getByRole('button',{name:'Pay annual membership',exact:true}).count(),0);
        await context.close();
    }
    const database = JSON.parse(php(['-r','require "src/bootstrap.php"; $db=connectClub(); echo json_encode($db->query("SELECT (SELECT COUNT(*) FROM club_users) AS accounts, (SELECT COUNT(*) FROM club_membership_offers) AS statements, (SELECT COUNT(*) FROM club_membership_terms) AS terms, (SELECT COUNT(*) FROM club_membership_checkouts) AS checkouts")->fetch());']));
    assert.deepEqual(database,{accounts:3,statements:2,terms:0,checkouts:0});
    await admin.setViewportSize({width:390,height:844});
    await admin.goto(origin+'/club/index.php?view=operations&section=users&tab=members');
    await admin.getByRole('link',{name:'Add Member or Partner'}).click();
    const invitePanel=admin.locator('#invite-member');
    await invitePanel.getByLabel('Profile type').selectOption('sponsor');
    await invitePanel.getByLabel('Full name').fill('QA Partner Contact');
    await invitePanel.getByLabel('Email',{exact:true}).fill('invited-vendor@example.test');
    await invitePanel.getByLabel('Phone number').fill('9545550118');
    await invitePanel.getByLabel('County').selectOption('Broward');
    await invitePanel.getByLabel('Organization',{exact:true}).fill('QA Linked Studio');
    await invitePanel.getByLabel('About the business').fill('A fictitious partner for local testing.');
    await invitePanel.getByRole('button',{name:'Send account invitation'}).click();
    const invitedRow=admin.getByRole('row').filter({hasText:'invited-vendor@example.test'});
    await invitedRow.getByText('Invitation pending',{exact:true}).waitFor();
    await invitedRow.getByText('No payment recorded',{exact:true}).waitFor();
    await admin.screenshot({path:join(dir,'managed-members-mobile.png'),animations:'disabled'});
    const inviteMail=(await readFile(join(dir,'mail.jsonl'),'utf8')).trim().split(/\r?\n/).map(JSON.parse).find(mail=>mail.to==='invited-vendor@example.test');
    const inviteContext=await browser.newContext();
    const invitePage=await inviteContext.newPage();
    await invitePage.goto(inviteMail.url);
    await invitePage.getByRole('heading',{name:'Accept your Waterfront invitation'}).waitFor();
    await invitePage.getByLabel(/Password \(at least/).fill('Disposable-QA-323');
    await invitePage.getByRole('checkbox',{name:/I am 18 or older/}).check();
    await invitePage.getByRole('button',{name:'Accept your Waterfront invitation'}).click();
    await invitePage.getByRole('heading',{name:'Sign in',exact:true}).waitFor();
    await invitePage.getByLabel('Email address').fill('invited-vendor@example.test');
    await invitePage.getByLabel('Password',{exact:true}).fill('Disposable-QA-323');
    await invitePage.getByRole('button',{name:'Sign in',exact:true}).click();
    await invitePage.waitForURL(/view=dashboard/);
    await invitePage.goto(origin+'/club/index.php?view=profile');
    assert.equal(await invitePage.getByLabel('Organization',{exact:true}).inputValue(),'QA Linked Studio');
    assert.equal(await invitePage.getByRole('button',{name:/Pay annual|Pay monthly/}).count(),0);
    await inviteContext.close();
    await admin.setViewportSize({width:1440,height:900});
    await admin.goto(origin+'/club/index.php?view=operations&section=sponsors&q=invited-vendor');
    await invitedRow.getByRole('link',{name:'View profile'}).click();
    await admin.getByRole('link',{name:'Manage listing'}).click();
    const partnerEditor=admin.locator('#partner-editor');
    await partnerEditor.getByText('Add member-facing listing',{exact:true}).waitFor();
    assert.equal(await partnerEditor.getByLabel('Name',{exact:true}).inputValue(),'QA Linked Studio');
    await partnerEditor.getByRole('button',{name:'Create partner draft'}).click();
    await partnerEditor.getByRole('button',{name:'Save partner',exact:true}).waitFor();
    await admin.locator('#sponsor-details').getByRole('link',{name:'View profile'}).waitFor();
    await admin.screenshot({path:join(dir,'linked-partner-desktop.png'),animations:'disabled'});
    await adminContext.close();
console.log('Invitation, six experience reels, partner intake, Level 1 follow-up, and member/sponsor onboarding passed. Browser QA verified unavailable/open/paused checkout without submitting a payment. Screenshots: '+dir);
} catch (error) {
    if (serverErrors.length) console.error(serverErrors.join('\n'));
    console.error('Browser fixture screenshots: '+dir);
    throw error;
} finally {
    await browser?.close();
    server.kill();
}
