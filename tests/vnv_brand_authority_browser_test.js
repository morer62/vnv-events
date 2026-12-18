const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { existsSync, mkdtempSync } = require('node:fs');
const { tmpdir } = require('node:os');
const path = require('node:path');
const { chromium } = require('playwright');

const root = path.dirname(__dirname);
const output = mkdtempSync(path.join(tmpdir(), 'vnv-commitment-'));
const mode = process.argv.includes('--production');
const origin = 'https://vnvevents.com';
const profiles = [
    ['Mary Isern', 'https://maryisern.com/'],
    ['Jonathan Moreno', 'https://jonnys.media/'],
];
const templates = mode ? null : Object.fromEntries([['/','home'],['/our-commitment/','commitment']].map(([url,which]) => [url,
    execFileSync('php',[path.join(__dirname,'vnv_brand_authority_render.php'),which],{cwd:root,encoding:'utf8'})]));

async function main() {
    const browser = await chromium.launch({headless:true,executablePath:process.env.VNV_QA_CHROME || undefined});
    try {
        for (const [width,height] of [[360,800],[768,1024],[1440,1000]]) {
            const page=await browser.newPage({viewport:{width,height}});
            if (templates) await page.route(`${origin}/**`,async route => {
                const url=new URL(route.request().url());
                if (templates[url.pathname]) return route.fulfill({contentType:'text/html; charset=utf-8',body:templates[url.pathname]});
                const file=path.join(root,'public',url.pathname);
                if (existsSync(file) && /\.(css|webp|png|jpg|js)$/.test(file)) return route.fulfill({path:file});
                return route.abort();
            });
            else await page.route('**/api/public/event-request**', route => route.abort()); // Never send a production lead.
            await page.goto(origin + '/', {waitUntil:'domcontentloaded'});
            const pledge=page.locator('#why-vnv');
            await pledge.getByRole('heading',{name:'When we say we’ll make it happen, we mean it.'}).waitFor();
            assert.equal(await pledge.count(),1);
            assert.equal(await page.getByText('WHY CLIENTS CHOOSE VNV',{exact:true}).count(),0);
            await pledge.scrollIntoViewIfNeeded();
            const photo = await pledge.locator('img').evaluate(async img => {
                await img.decode();
                return { source: img.currentSrc, width: img.naturalWidth, height: img.naturalHeight };
            });
            assert.match(photo.source, /\/commitment\/reception\.webp/);
            assert.ok(photo.height > photo.width);
            for (const [name, url] of profiles) {
                const links = pledge.getByRole('link', { name, exact: true });
                assert.equal(await links.count(), 2);
                for (const link of await links.all()) assert.equal(await link.getAttribute('href'), url);
            }
            await pledge.screenshot({path:path.join(output,`home-${width}.png`),animations:'disabled'});
            await pledge.getByRole('link',{name:/Discover Our Commitment/}).click();
            await page.getByRole('heading',{name:'Our Commitment',exact:true,level:1}).waitFor();
            assert.equal(await page.locator('h1').count(),1);
            assert.equal(await page.locator('link[rel="canonical"]').getAttribute('href'), origin+'/our-commitment/');
            await page.getByRole('heading', { name: 'How we got here' }).waitFor();
            const founders = page.locator('.vnv-commitment-profile');
            assert.equal(await founders.count(), profiles.length);
            for (const [index, [name, url]] of profiles.entries()) {
                const founder = founders.nth(index);
                assert.equal(await founder.getByRole('link', { name, exact: true }).getAttribute('href'), url);
                assert.equal(await founder.getByRole('listitem').count(), 3);
                const portrait = founder.getByRole('img');
                await portrait.scrollIntoViewIfNeeded();
                await portrait.evaluate(img => img.decode());
            }
            assert.equal(await page.locator('.vnv-commitment-pillars li').count(),5);
            const json=await page.locator('script[type="application/ld+json"]').allTextContents();
            assert.equal(json.length,1);
            const faq=JSON.parse(json[0])['@graph'].find(node=>node['@type']==='FAQPage');
            for(const [idx,details] of (await page.locator('.vnv-commitment-faq details').all()).entries()) {
                assert.equal(await details.locator('summary').innerText(),faq.mainEntity[idx].name);
                assert.equal((await details.locator('p').textContent()).trim(),faq.mainEntity[idx].acceptedAnswer.text);
            }
            assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),`No horizontal overflow at ${width}px`);
            await page.locator('.vnv-commitment-hero img').evaluate(img=>img.decode());
            await page.screenshot({path:path.join(output,`commitment-${width}.png`),fullPage:true,animations:'disabled'});
            await page.getByRole('link',{name:/Plan Your Event With Us/}).click();
            const dialog = page.locator('#vnvRequestModal');
            await page.waitForFunction(()=>document.getElementById('vnvRequestModal')?.getAttribute('aria-hidden')==='false');
            assert.match(await dialog.locator('form').first().getAttribute('action'),/\/api\/public\/event-request$/);
            assert.equal(await dialog.locator('input[name="form_source"]').inputValue(),'our_commitment');
            await page.close();
        }
        console.log('Home, commitment, metadata, responsive geometry, FAQ parity and existing New Request passed. Evidence: '+output);
    } finally { await browser.close(); }
}
main().catch(e=>{console.error(e);process.exitCode=1;});
