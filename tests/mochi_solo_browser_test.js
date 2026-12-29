const { chromium } = require('playwright');
const { spawn } = require('child_process');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const crypto = require('node:crypto');

const root=path.resolve(__dirname,'..');
const baseURL='http://localhost:8100';
const output=path.join(root,'artifacts','mochi');
fs.mkdirSync(output,{recursive:true});
const dbPath=path.join(os.tmpdir(),'mochi-solo-'+crypto.randomUUID()+'.sqlite');
const password=crypto.randomBytes(24).toString('hex');
const server=spawn('php',['-S','localhost:8100','-t','public','tests/mochi_local_router.php'],{
  cwd:root,env:{...process.env,MOCHI_LOCAL_E2E:'1',MOCHI_TEST_DB_PATH:dbPath,MOCHI_TEST_PARENT_PASSWORD:password,
    VNV_TEST_VENDOR_DIR:process.env.VNV_TEST_VENDOR_DIR||path.join(root,'vendor')},stdio:['ignore','pipe','pipe']
});
let errors='';
server.stderr.on('data',data=>{ errors+=data; });
async function start(){
  for(let i=0;i<40;i++){
    try{if((await fetch(baseURL+'/mochi-play?solo=1')).ok)return;}catch{}
    await new Promise(r=>setTimeout(r,200));
  }
  throw new Error('Local server unavailable.');
}
const snap=(page,name)=>page.screenshot({path:path.join(output,name+'.png'),fullPage:true});
const click=(page,name)=>page.getByRole('button',{name,exact:true}).click();
async function profile(page,name,step,language){
  await page.goto('/panel/mochi');
  const create=page.locator('details.create');
  if(!await create.evaluate(e=>e.open)) await create.locator('summary').click();
  await create.locator('[name=display_name]').fill(name);
  await create.locator('[name=language]').selectOption(language);
  await create.locator('[value=create]').click();
  const card=page.locator('article.profile').filter({hasText:name});
  await card.locator('summary').first().click();
  await card.locator('[name=step]').selectOption(step);
  await card.locator('[value=profile]').click();
  await card.locator('[value=solo]').waitFor();
}
async function login(page){
  await page.goto('/panel/mochi');
  await page.locator('input[name=email]').fill('parent@example.invalid');
  await page.locator('input[name=password]').fill(password);
  await page.locator('form button').click();
  await page.locator('details.create').waitFor();
}
async function play(page,count,language){
  const es=language==='es';
  await click(page,es?'Empezar el cuento':'Start the story');
  await click(page,es?'¡Vamos!':'Let’s go!');
  await page.locator('.lesson .grid button').first().waitFor();
  assert.equal(await page.locator('.lesson .grid button').count(),count);
  assert.equal(await page.locator('a,form,input').count(),0);
  await snap(page,es?'solo-mobile':'solo-desktop');
  for(const [index,key] of ['apple','banana','water'].entries()){
    if(index===1)await click(page,es?'Pista':'Hint');
    if(index===2)await click(page,es?'Repetir':'Repeat');
    await click(page,key);
    await click(page,index===2?(es?'Ver resultado':'See results'):(es?'Siguiente reto':'Next challenge'));
  }
  await page.locator('.results').waitFor();
  await snap(page,es?'result-mobile':'result-desktop');
  const panel=await page.request.get('/panel/mochi');
  assert.ok(panel.status()===403 || (panel.url().endsWith('/login') && !(await panel.text()).includes('Learning report')));
}
(async()=>{
  await start();
  const browser=await chromium.launch({headless:true});
  try{
    const pageErrors=[];
    const make=async (mobile)=>{
      const ctx=await browser.newContext({baseURL,viewport:mobile?{width:390,height:844}:{width:1280,height:800},isMobile:mobile,hasTouch:mobile});
      const page=await ctx.newPage();
      page.setDefaultTimeout(6000);
      page.on('pageerror',e=>pageErrors.push(e.message));
      return page;
    };
    const parent=await make(false);
    const p1=await make(true),p2=await make(false);
    await Promise.all([parent,p1,p2].map(login));
    const mobile=await browser.newContext({baseURL});
    const signed=await mobile.request.post('/api/auth/login',{form:{email:'parent@example.invalid',password}});
    const account=await signed.json();
    assert.ok(account.success && account.user.level===1 && account.token);
    const verified=await mobile.request.post('/api/auth/validate-token',{form:{token:account.token}});
    assert.ok((await verified.json()).success);
    const webview=await browser.newContext({baseURL});
    const handoff=await webview.request.get('/Panel/Tokenapi/'+account.token+'/panel/mochi');
    assert.ok(handoff.url().endsWith('/panel/mochi') && (await handoff.text()).includes('Child profiles'));
    await mobile.close();
    await webview.close();
    assert.equal((await parent.request.get('/panel/planner-hub/management/orders')).status(),404);
    await profile(parent,'Test A','M1','es');
    await profile(parent,'Test B','M3','en');
    const sheet=parent.waitForEvent('popup');
    await parent.locator('[value=print]').click();
    const print=await sheet;
    await print.locator('.words li').first().waitFor();
    assert.equal(await print.locator('.words li').count(),15);
    await print.emulateMedia({media:'print'});
    await snap(print,'learning-sheet');
    await Promise.all([p1,p2].map(async (page,index)=>{
      await page.goto('/panel/mochi');
      await page.locator('article.profile').nth(index).locator('[value=solo]').click();
      await page.waitForURL('**/mochi-play?solo=1');
    }));
    await Promise.all([play(p1,2,'es'),play(p2,4,'en')]);
    await parent.reload();
    await parent.locator('article.profile').first().getByText('1 completed · 3 attempts').waitFor();
    assert.equal(await parent.getByText('1 completed · 3 attempts').count(),2);
    await snap(parent,'learning-parent');
    const card=parent.locator('article.profile').first();
    const form=card.locator('form:has([value=report])');
    const body=await form.evaluate(e=>Object.fromEntries(new FormData(e)));
    const report=await parent.request.post('/panel/mochi',{form:{...body,action:'report'}});
    assert.equal(report.status(),200);
    const markdown=await report.text();
    assert.match(markdown,/Test A/);
    assert.doesNotMatch(markdown,/Test B/);
    assert.match(markdown,/apple/);
    assert.deepEqual(pageErrors,[]);
    console.log('PASS: login, mobile token handoff, simultaneous play, print, isolated reports and parent access lock.');
  }finally{await browser.close();}
})().catch(err=>{console.error(err);console.error(errors.slice(-1100));process.exitCode=1;}).finally(()=>server.kill());
