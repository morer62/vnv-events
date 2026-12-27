// Render the real template and assets, with no credentials or network calls to payment services.
import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import {readFileSync} from 'node:fs';
import {createServer} from 'node:http';
import {chromium, webkit} from 'playwright';

const files = Object.fromEntries(['club.css','panel.css','wf-billing.css','wf-billing.js'].map(
    name => [name, readFileSync(new URL('../public/'+name, import.meta.url))]));
const fixture = type => execFileSync('php',['-r',`
    require 'src/MembershipBilling.php';
    function h($s){return htmlspecialchars($s,ENT_QUOTES);}
    $annualDirect=['id'=>str_repeat('a',32),'amount_cents'=>10150];
    $paymentAmount=10150;
    $interval='year';
    $annualGate=['sandbox'=>true];
    $cardProvider=['type'=>'${type}','key'=>'public_fixture','location'=>'fixture','environment'=>'sandbox'];
    $payLabel='Pay annual membership';
    $_SESSION=['csrf'=>'fixture'];
    require 'src/embedded-payment-panel.php';
`],{encoding:'utf8',windowsHide:true});
const panels={stripe:fixture('stripe'),square:fixture('square')};
const server = createServer((req,res)=>{
    const url = new URL(req.url,'http://127.0.0.1');
    const name = url.pathname.slice(1);
    if (Object.hasOwn(files,name)) {
        res.setHeader('Content-Type', name.endsWith('.js')?'text/javascript':'text/css');
        res.end(files[name]); return;
    }
    if (req.method!=='GET') {res.writeHead(405);res.end();return;}
    const type = url.searchParams.get('provider') || 'stripe';
    res.setHeader('Content-Type','text/html; charset=UTF-8');
    res.end(`<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="stylesheet" href="/club.css"><link rel="stylesheet" href="/panel.css">
        <link rel="stylesheet" href="/wf-billing.css"><script defer src="/wf-billing.js"></script>
        <div class="wf-panel"><main id="content"><section class="wf-profile-card">
        <section class="wf-billing-card"><div><h3>Waterfront founding membership · 1 year</h3></div>
        <p class="wf-billing-amount">$101.50 <small>USD</small></p>${panels[type]}</section></section></main></div>`);
});
await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
const base = 'http://127.0.0.1:'+server.address().port;
const stripe = `window.Stripe=()=>({
    elements:()=>({create:()=>({
        on:(_,callback)=>{window.cardChanged=callback;},
        mount:target=>{target.textContent='Card field'; window.cardChanged({complete:true});}
    })}),
    confirmCardPayment:async (secret,options)=>{
        window.stripeAttempts=(window.stripeAttempts||0)+1;
        window.challengeOnly=options===undefined;
        return {paymentIntent:{status:'succeeded'}};
    }
});`;
const square = `window.Square={payments:()=>({card:async()=>({
    attach:async selector=>{document.querySelector(selector).textContent='Card field';},
    tokenize:async data=>{window.squareAmount=data.amount;return {status:'OK',token:'fake-square-token'};}
})})};`;
try {
    for (const [engine,label] of [[chromium,'Chromium'],[webkit,'WebKit']]) {
        const browser = await engine.launch({headless:true, ...(engine===chromium && process.env.WATERFRONT_QA_CHROME
            ? {executablePath:process.env.WATERFRONT_QA_CHROME}: {})});
        try {
            for (const type of ['stripe','square']) {
                const page=await browser.newPage({viewport:{width:320,height:740}});
                page.setDefaultTimeout(6000);
                const requests=[],errors=[],sdk=[];
                page.on('pageerror',e=>errors.push(e.message));
                let status='ready', actionRequired=false;
                await page.route('**/*',async route=>{
                    const req=route.request();
                    if (req.method()==='POST') {
                        const data=req.postData();
                        const action=data.match(/name="action"\r\n\r\n([^\r]+)/)?.[1];
                        requests.push({action,data});
                        if (action==='annual-card-prepare') return route.fulfill({json:{status,reference:'ref_test',
                            client_secret:'secret_fixture',action_required:actionRequired}});
                        return route.fulfill({json:{status:'pending'}});
                    }
                    if(req.url().startsWith(base)) return route.continue();
                    sdk.push(new URL(req.url()).hostname);
                    return route.fulfill({contentType:'application/javascript',body:type==='stripe'?stripe:square});
                });
                await page.goto(base+'/?provider='+type);
                const open=page.getByRole('button',{name:'Pay annual membership'});
                const submit=page.locator('[data-wf-card-submit]');
                await open.click();
                await page.getByText('Card field',{exact:true}).waitFor();
                assert.deepEqual(sdk,[type==='stripe'?'js.stripe.com':'sandbox.web.squarecdn.com']);
                await page.locator('[data-wf-card-submit]:enabled').waitFor();
                assert.match(await submit.innerText(),/Pay now · \$101\.50 USD/);
                assert.doesNotMatch(await page.locator('main').innerText(),/\b(?:test|sandbox)\b/i);
                for(const width of [320,390,1440]) {
                    await page.setViewportSize({width,height:844});
                    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
                    assert.ok((await submit.boundingBox()).height>=44);
                    assert.equal(await submit.evaluate(el=>getComputedStyle(el).color),'rgb(255, 255, 255)');
                }
                await page.getByRole('button',{name:'Close card form'}).click();
                await open.click();
                assert.equal(sdk.length,1);
                await submit.evaluate(el=>{el.form.requestSubmit();el.form.requestSubmit();});
                await page.getByRole('button',{name:'Check payment status'}).waitFor();
                assert.deepEqual(requests.map(r=>r.action),['annual-card-prepare','annual-card-confirm']);
                assert.match(requests[1].data,/ref_test/);
                assert.doesNotMatch(requests[1].data,/secret_fixture|name="amount"|name="card"/);
                if (type==='square') {
                    assert.match(requests[1].data,/fake-square-token/);
                    assert.equal(await page.evaluate(()=>window.squareAmount),'101.50');
                } else {
                    assert.equal(await page.evaluate(()=>window.stripeAttempts),1);
                    actionRequired=true;
                    await submit.click();
                    await page.waitForFunction(()=>window.challengeOnly===true);
                    await page.getByRole('button',{name:'Check payment status'}).waitFor();
                    assert.equal(await page.evaluate(()=>window.stripeAttempts),2);
                }
                status='confirmed';
                await submit.click();
                await page.waitForURL(/membership-access\.php\?refresh=\d+#membership-billing/);
                assert.equal(requests.at(-1).action,'annual-card-prepare');
                assert.deepEqual(errors,[]);
                await page.close();
                console.log(label,type,'inline checkout passed at 320, 390 and 1440px');
            }
        } finally {await browser.close();}
    }
} finally {server.close();}
