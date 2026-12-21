import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFile } from 'node:fs/promises';
import { createServer } from 'node:http';
import { chromium, webkit } from 'playwright';

const stripe = 'https://checkout.stripe.com/c/pay/cs_test_waterfront_handoff_fixture';
const document = execFileSync('php',['-r',`function h($value): string { return htmlspecialchars((string)$value,ENT_QUOTES); }
    $url = "${stripe}"; require 'src/checkout-handoff.php';`],{encoding:'utf8',windowsHide:true});
const clubJs = await readFile(new URL('../public/club.js',import.meta.url));
const policy = "default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'";
const form = (wait=0) => `<!doctype html><meta charset="utf-8"><title>Membership</title>
    <script defer src="/assets.php?file=script"></script>
    <form method="post" class="wf-annual-checkout"><input type="hidden" name="action" value="annual-membership-checkout"><button type="submit">Make a test payment</button></form>
    <div role="status" data-wf-checkout-feedback data-wf-retry-after="${wait}"></div>`;

let requests=0;
let finish;
let started;
const server=createServer((req,res)=>{
    if (req.url.startsWith('/assets.php')) {
        res.writeHead(200,{'Content-Type':req.url.includes('script')?'text/javascript':'text/css'});
        res.end(req.url.includes('script')?clubJs:''); return;
    }
    res.setHeader('Content-Type','text/html; charset=utf-8');
    res.setHeader('Content-Security-Policy',policy);
    if (req.method!=='POST') {res.end(form(req.url==='/cooldown'?1:0));return;}
    requests++;
    if (req.url==='/old') {res.writeHead(303,{Location:stripe});res.end();return;}
    finish=()=>res.end(document);
    started?.();
});
await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
const base='http://127.0.0.1:'+server.address().port;
try {
    for (const [label,engine] of [['Chromium',chromium],['WebKit',webkit]]) {
        const browser=await engine.launch();
        try {
            for (const viewport of [{width:390,height:844},{width:1440,height:900}]) {
                const page=await browser.newPage({viewport});
                page.setDefaultTimeout(7500);
                await page.route('https://checkout.stripe.com/**',route=>route.fulfill({body:'Stripe test checkout fixture'}));
                if (label==='Chromium' && viewport.width===390) {
                    await page.goto(base+'/old');
                    const violation=page.waitForEvent('console',{predicate:m=>m.text().includes('form-action'),timeout:7500});
                    await page.getByRole('button').evaluate(button=>button.form.submit());
                    await violation;
                    assert.ok(!page.url().startsWith('https://checkout.stripe.com/'),'old POST redirect is blocked by CSP');
                }
                await page.goto(base+'/cooldown');
                const button=page.getByRole('button',{name:'Make a test payment'});
                assert.ok(await button.isDisabled());
                await page.getByText('You can try checkout again now.').waitFor();
                assert.ok(await button.isEnabled());
                const initial=requests;
                const hit=new Promise(resolve=>{ started=resolve; });
                const state=await page.evaluate(()=>{
                    const form=document.querySelector('.wf-annual-checkout');
                    const control=form.querySelector('button');
                    form.requestSubmit();
                    return {busy:form.getAttribute('aria-busy'),disabled:control.disabled,label:control.textContent,
                        duplicatePrevented:!form.dispatchEvent(new Event('submit',{cancelable:true}))};
                });
                assert.deepEqual(state,{busy:'true',disabled:true,label:'Opening checkout…',duplicatePrevented:true});
                await Promise.race([hit,page.waitForTimeout(6000).then(()=>{throw Error('Checkout did not reach server');})]);
                const forwarded=page.waitForURL(stripe);
                finish();
                await forwarded;
                assert.equal(requests,initial+1);
                await page.close();
            }
            const noScript=await browser.newPage({javaScriptEnabled:false});
            noScript.setDefaultTimeout(7500);
            await noScript.route('https://checkout.stripe.com/**',route=>route.fulfill({body:'Stripe test checkout fixture'}));
            await noScript.goto(base);
            const hit=new Promise(resolve=>{ started=resolve; });
            await noScript.getByRole('button').click({noWaitAfter:true});
            await Promise.race([hit,noScript.waitForTimeout(6000).then(()=>{throw Error('Manual checkout did not reach server');})]);
            finish();
            assert.doesNotMatch(await noScript.locator('body').innerText(),/Stripe/i,'handoff uses generic customer-facing copy');
            await noScript.getByRole('link',{name:'Continue to checkout'}).click();
            await noScript.waitForURL(stripe);
            await noScript.close();
            console.log(label+': mobile, desktop, slow checkout, double submit, cooldown and fallback passed.');
        } finally {await browser.close();}
    }
} finally {server.close();}
