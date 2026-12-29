import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import {fileURLToPath} from 'node:url';
import {chromium} from 'playwright';

const fixture=fileURLToPath(new URL('./order_closeout_browser_fixture.php',import.meta.url));
const origin='https://orders.test';
const cache=new Map();
function render(mode,provider) {
  const key=mode+':'+provider;
  if (!cache.has(key)) cache.set(key,execFileSync('php',[fixture,mode,provider],{encoding:'utf8'}));
  return cache.get(key);
}

// Only the Bootstrap modal boundary is emulated; the project's scripts run unmodified.
// No CDN, provider, application or database connection is used.
const shell=`<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>
*{box-sizing:border-box}[hidden]{display:none!important}body{font:16px/1.5 system-ui;max-width:960px;margin:auto;padding:12px}
.d-flex,.row,.input-group{display:flex;flex-wrap:wrap;gap:8px}.row>*{width:100%}
.form-control{display:block;max-width:100%;width:100%;padding:8px;font:inherit}
.btn,button{display:inline-block;cursor:pointer;padding:10px 12px;border:1px solid #25645a;border-radius:8px}
.btn-check{position:absolute;clip:rect(0,0,0,0)}.btn-check:checked+label{background:#d7e5dd}
.d-none,.modal{display:none}.modal.show{display:block;position:fixed;inset:0;background:#0005;overflow:auto}
.modal-dialog{background:white;width:min(510px,calc(100% - 16px));margin:12px auto;padding:16px}
.table-responsive{overflow:auto}table{width:100%}td,th{text-align:left;padding:8px}
.d-grid{display:grid;gap:8px}.mb-4{margin-bottom:1rem}dd{margin:0}p{overflow-wrap:anywhere}
@media(min-width:576px){.row>.col-sm-6{width:calc(50% - 4px)}}
</style>
<script>
window.bootstrap={Modal:class {
  constructor(el){this.el=el}
  show(){this.el.classList.add('show');this.el.removeAttribute('aria-hidden')}
}};
document.addEventListener('click',event=>{
  const trigger=event.target.closest('[data-bs-toggle="modal"]');
  if(trigger) new bootstrap.Modal(document.querySelector(trigger.dataset.bsTarget)).show();
  const close=event.target.closest('[data-bs-dismiss="modal"]');
  if(close){
    const modal=close.closest('.modal');
    modal.dispatchEvent(new Event('hide.bs.modal'));modal.classList.remove('show');
    modal.dispatchEvent(new Event('hidden.bs.modal'));
  }
});
</script>`;
const providers={
  'js.stripe.com':`window.Stripe=()=>({
    elements:()=>({create:()=>({mount:sel=>document.querySelector(sel).textContent='Stripe fixture'})}),
    createToken:async()=>window.mockDecline ? {error:{message:'Declined'}} : {token:{id:'stripe-fixture'}}
  })`,
  'sandbox.web.squarecdn.com':`window.Square={payments:()=>({
    card:async()=>({attach:async sel=>document.querySelector(sel).textContent='Square fixture',
      tokenize:async()=>window.mockDecline ? {status:'ERROR',errors:[{detail:'Declined'}]} : {status:'OK',token:'square-fixture'}})})}`,
  'www.paypal.com':`window.paypal={Buttons:options=>({render:selector=>{
    const button=document.createElement('button');button.type='button';button.textContent='PayPal fixture';
    button.onclick=async()=>{try{await options.onApprove({orderID:await options.createOrder()})}catch(e){options.onError(e)}};
    document.querySelector(selector).append(button)
  }})}`,
};
const errors=[];
const assertOk=(condition,label)=>{if(!condition) errors.push(label)};
const browser=await chromium.launch({headless:true});
try {
  for (const width of [390,1366]) {
    const context=await browser.newContext({viewport:{width,height:844},isMobile:width<600,hasTouch:width<600,
      locale:'en-US',timezoneId:'America/New_York',serviceWorkers:'block'});
    const page=await context.newPage();
    page.setDefaultTimeout(3500);
    const requests=[];
    page.on('pageerror',e=>errors.push(width+': '+e.message));
    page.on('dialog',d=>d.dismiss());
    await context.route('**/*',async route=>{
      const request=route.request();
      const url=new URL(request.url());
      if (providers[url.hostname] && request.resourceType()==='script') {
        return route.fulfill({contentType:'application/javascript',body:providers[url.hostname]});
      }
      if (url.origin!==origin) {
        errors.push('Blocked unexpected external resource: '+url.hostname);
        return route.abort();
      }
      if (url.pathname==='/fixture') {
        const body=render(url.searchParams.get('mode'),url.searchParams.get('provider'));
        return route.fulfill({contentType:'text/html; charset=utf-8',body:shell+body+'</html>'});
      }
      if (url.pathname.startsWith('/assets/images/') && request.resourceType()==='image') {
        return route.fulfill({path:fileURLToPath(new URL('../public'+url.pathname,import.meta.url)),contentType:'image/png'});
      }
      if (url.pathname==='/order-access' && url.searchParams.get('tip_success')==='1') {
        return route.fulfill({contentType:'text/html; charset=utf-8', body:shell+render('tipped','stripe')+'</html>'});
      }
      if (request.method()==='POST' && ['/order-feedback/','/order-access/paypal-create-order','/order-access/tip'].includes(url.pathname)) {
        const data=await new Request(request.url(),{method:'POST',headers:{'content-type':request.headers()['content-type']},body:request.postDataBuffer()}).formData();
        requests.push([url.pathname,data]);
        if (url.pathname==='/order-feedback/' && requests.filter(([path])=>path===url.pathname).length===1) {
          return route.fulfill({status:422,json:{success:false,message:'Please retry.'}});
        }
        return route.fulfill({json:{success:true,message:'Thank you for your feedback.',orderId:'paypal-fixture'}});
      }
      errors.push('Blocked unexpected fixture request: '+url.pathname);
      return route.abort();
    });
    const open=async(mode,provider='stripe')=>{
      requests.length=0;
      await page.goto(origin+'/fixture?mode='+mode+'&provider='+provider);
      assertOk(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),width+'px overflow in '+mode);
    };
    for (const mode of ['before','unknown','partial','tipped']) {
      await open(mode);
      assert.equal(await page.locator('#tipModal,#tipForm,[data-bs-target="#tipModal"]').count(),0,mode);
      assert.equal(await page.locator('script[src]').count(),0,mode);
      if (mode==='partial') assert.equal(await page.locator('#vnv-rewards,#order-feedback').count(),0);
      if (mode==='before') assert.match(await page.locator('body').innerText(),/After your event/);
      if (mode==='tipped') {
        assert.match(await page.locator('body').innerText(),/\$85\.50/);
        assert.match(await page.getByRole('link',{name:'View receipt'}).getAttribute('href'),/payment_id=14/);
      }
    }
    await open('pending');
    assert.equal(await page.locator('[data-order-rewards]').count(),0);
    assert.match(await page.locator('#vnv-rewards').innerText(),/pending confirmation/);
    await open('guest');
    const signIn=page.getByRole('link',{name:'Sign in to manage rewards'});
    const orderPoints=page.locator('[data-order-rewards]');
    assert.match(await orderPoints.innerText(),/20\.00 points · \$2\.00/);
    assert.ok((await orderPoints.boundingBox()).y < (await signIn.boundingBox()).y);
    assert.doesNotMatch(await page.locator('#vnv-rewards').innerText(),/Sign in to see/i);
    assert.equal(await signIn.getAttribute('href'),'/order-access?token=fixture-token&rewards=1');
    assert.ok((await signIn.boundingBox()).height>=44);
    for (const [label,href] of [
      ['Download VNV Events on the App Store','https://apps.apple.com/us/app/vnv-events/id6747983836'],
      ['Get VNV Events on Google Play','https://play.google.com/store/apps/details?id=com.vnvevents.eplannerhub'],
    ]) {
      const store=page.getByRole('link',{name:label});
      assert.equal(await store.getAttribute('href'),href);
      assert.equal(await store.getAttribute('rel'),'noopener noreferrer');
      await store.scrollIntoViewIfNeeded();
      await store.locator('img').evaluate(image=>image.decode());
    }
    assert.doesNotMatch(await page.locator('#vnv-rewards').innerText(),/100\.00 points/);
    await open('other-account');
    assert.equal(await page.getByRole('link',{name:'Sign out to switch accounts'}).getAttribute('href'),'/logout');
    assert.doesNotMatch(await page.locator('#vnv-rewards').innerText(),/100\.00 points/);
    await open('paid');
    assert.equal(await signIn.count(),0);
    assert.match(await orderPoints.innerText(),/20\.00 points · \$2\.00/);
    assert.equal(await page.getByRole('link',{name:'View my rewards history'}).getAttribute('href'),'/panel/rewards');
    assert.match(await page.locator('#vnv-rewards').innerText(),/100\.00 points · \$10\.00 available/);
    await page.getByText('Send a message',{exact:true}).click();
    const message=page.locator('#order-feedback-body');
    const send=page.getByRole('button',{name:'Send message',exact:true});
    const result=page.locator('#order-feedback [role=status]');
    assert.equal(await message.getAttribute('maxlength'),'2000');
    await send.click();
    assert.equal(requests.length,0);
    await message.fill('Thanks, team! <text>');
    await send.click();
    await page.getByText('Please retry.',{exact:true}).waitFor();
    assert.equal(await send.isEnabled(),true);
    await send.click();
    await page.getByText('Thank you for your feedback.',{exact:true}).waitFor();
    assert.equal(await message.evaluate(el=>el.readOnly),true);
    assert.equal(await send.isVisible(),false);
    assert.equal(await result.getAttribute('aria-live'),'polite');
    assert.equal(requests.length,2);
    assert.equal(requests[1][1].get('body'),'Thanks, team! <text>');
    assert.equal(requests[1][1].get('csrf_token'),'mock-only');
    assert.equal(requests[1][1].get('submission_id'),'a'.repeat(32));
    for (const provider of ['stripe','square','paypal']) {
      await open('paid',provider);
      await page.getByRole('button',{name:'Add a tip'}).click();
      const amount=page.locator('#tipAmount');
      const submit=provider==='paypal' ? page.getByRole('button',{name:'PayPal fixture'}) : page.locator('#submitTipBtn');
      await submit.waitFor();
      assert.equal(await page.locator('#tipModal').getAttribute('aria-hidden'),null);
      assert.equal(await page.locator('#saved-payment-method-id,#save-payment-method,#loyalty-points').count(),0);
      assert.match(await page.locator('#customTipSection').innerText(),/1,234\.47/);
      assert.equal(await page.locator('#cardSection').isVisible(),provider!=='paypal');
      for (const [pct,value] of [[10,'123.45'],[15,'185.17'],[20,'246.89']]) {
        await page.locator('label[for="tip'+pct+'"]').click();
        assert.equal(await amount.inputValue(),value);
        assert.equal(await page.locator('input[name=tip_percentage]').inputValue(),String(pct));
      }
      await page.locator('label[for=tipCustom]').click();
      assert.equal(await amount.inputValue(),'');
      for (const invalid of ['0','-1','1.234','1,23','a','10000000']) {
        await amount.fill(invalid);
        assert.equal(await amount.evaluate(el=>el.checkValidity()),false,invalid);
      }
      await amount.fill('1234.5');
      await amount.blur();
      assert.equal(await amount.inputValue(),'1,234.50');
      assert.equal(await page.locator('input[name=tip_amount]').inputValue(),'1234.50');
      assert.equal(await page.locator('input[name=tip_percentage]').inputValue(),'');
      assert.equal(await page.locator('#tipCustom').isChecked(),true);
      if (provider==='paypal') {
        // Enter on an amount field must not submit an unhandled form (the browser defaults to GET).
        await page.evaluate(()=>window.addEventListener('submit',event=>{
          window.unhandledSubmit=!event.defaultPrevented;
          event.preventDefault();
        },{once:true}));
        await amount.press('Enter');
        assertOk(!await page.evaluate(()=>window.unhandledSubmit),'PayPal: unhandled Enter-key submit at '+width+'px');
      }
      if (provider!=='paypal') {
        await amount.fill('0');
        await submit.click();
        assert.equal(requests.length,0);
        await page.locator('label[for=tip15]').click();
        await page.evaluate(()=>window.mockDecline=true);
        await submit.click();
        await page.getByText('Declined',{exact:true}).waitFor();
        assert.equal(await submit.isEnabled(),true);
        assert.equal(requests.length,0);
        await page.evaluate(()=>window.mockDecline=false);
      }
      await submit.click();
      await page.waitForURL('**/order-access?token=fixture-token&tip_success=1');
      assert.match(await page.locator('body').innerText(),/Thank you for your tip/);
      assert.equal(requests.length,provider==='paypal'?2:1);
      const [target,data]=requests.at(-1);
      assert.equal(target,'/order-access/tip');
      assert.equal(data.get('tip_csrf'),'mock-tip');
      assert.equal(data.get('token'),'fixture-token');
      assert.equal(data.get('customer_token'),provider+'-fixture');
      assert.equal(data.get('tip_type'),provider==='paypal'?'custom':'percentage');
      assert.equal(Number(data.get('tip_amount')),provider==='paypal'?1234.5:185.17);
      assertOk(data.getAll('customer_email').length===1,provider+' posted duplicate customer_email fields at '+width+'px');
      if (provider==='paypal') {
        assert.equal(requests[0][0],'/order-access/paypal-create-order');
        assert.equal(requests[0][1].get('tip_amount'),data.get('tip_amount'));
      }
    }
    for (const mode of ['create','edit']) {
      await open(mode);
      const summary=key=>page.locator('[data-summary-'+key+']').innerText();
      assert.match(await summary('start'),/Dec 31, 2026 · 8:00 PM/);
      assert.match(await summary('end'),mode==='create'?/Jan 1, 2027 · 1:30 AM/:/Jan 2, 2027 · 1:30 AM/);
      assert.equal(await page.locator('#order-end-date').getAttribute('min'),'2027-01-01');
      assert.equal(await summary('billing'),mode==='create'?'Art & Oak':'Billing Street');
      const separate=page.locator('#separate-billing');
      const address=page.locator('#invoice-address');
      await separate.check();
      assert.equal(await address.evaluate(el=>el.required),true);
      await address.fill('123 Billing Road');
      assert.equal(await summary('billing'),'123 Billing Road');
      await page.locator('#order-end-date').fill('2027-01-05');
      await page.locator('#order-service-date').fill('2027-01-03');
      assert.equal(await summary('service'),'Jan 3, 2027');
      await separate.uncheck();
      assert.equal(await address.isEnabled(),false);
      assert.equal(await summary('billing'),'Art & Oak');
      await page.locator('[name=is_gourmet_to_go]').check();
      assert.equal(await page.locator('[data-order-details]').isVisible(),false);
      assert.equal(await page.locator('#order-service-date').isEnabled(),false);
    }
    await open('suborder');
    assert.equal(await page.locator('[data-order-details]').count(),0);
    await open('personal');
    assert.match(await page.locator('body').innerText(),/\$123\.45/);
    assert.doesNotMatch(await page.locator('body').innerText(),/1,234\.47|Test client|Mark paid/);
    assert.equal(await page.locator('form').count(),0);
    await open('payroll');
    assert.match(await page.locator('body').innerText(),/\$1,234\.47/);
    for (const mode of ['admin','staff']) {
      await open(mode);
      const body=await page.locator('body').innerText();
      assert.equal(body.includes('Test client'),mode==='admin');
      assert.equal(body.includes('Archive message'),mode==='admin');
      assert.match(body,/<em>plain text<\/em>/);
      assert.equal(await page.locator('article em').count(),0);
    }
    await context.close();
    console.log('Browser fixtures checked at '+width+'px: event dates, feedback, tips, payroll, three providers.');
  }
  assert.deepEqual(errors,[]);
} finally {
  await browser.close();
}
