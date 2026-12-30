// End-to-end, isolated database. Never use real credentials in this fixture.
const { chromium }=require('playwright');
const { spawn }=require('node:child_process');
const { randomUUID,randomBytes }=require('node:crypto');
const assert=require('node:assert/strict');
const os=require('node:os'),fs=require('node:fs'),path=require('node:path');
const root=path.resolve(__dirname,'..'),url='http://localhost:8125';
const db=path.join(os.tmpdir(),'mochi-families-'+randomUUID()+'.sqlite');
const pass=randomBytes(18).toString('base64url');
const server=spawn('php',['-S','localhost:8125','-t','public','tests/mochi_local_router.php'],{
  cwd:root,stdio:'ignore',env:{...process.env,MOCHI_LOCAL_E2E:'1',MOCHI_TEST_FAMILIES:'1',
  MOCHI_TEST_DB_PATH:db,MOCHI_TEST_PARENT_PASSWORD:pass,
  VNV_TEST_VENDOR_DIR:process.env.VNV_TEST_VENDOR_DIR||path.join(root,'vendor')}
});
const snap=(p,name)=>p.screenshot({path:path.join(root,'artifacts/mochi','family-'+name+'.png'),fullPage:true});
const say=(p,msg)=>p.getByText(msg,{exact:true}).waitFor();
const press=(p,s)=>p.locator(s).click();
const checkWidth=async p=>assert(await p.locator('body').evaluate(b=>b.scrollWidth<=b.clientWidth));
async function login(p,email,password=pass) {
  await p.goto('/login');await p.fill('input[name=email]',email);
  await p.fill('input[name=password]',password);await press(p,'form button[type=submit]');
  await p.locator('#profiles').waitFor();
}
async function create(p,name){
  if(!await p.locator('.create').evaluate(x=>x.open))await press(p,'.create summary');
  await p.fill('.create [name=display_name]',name);
  await press(p,'.create button[value=create]');
  await p.locator('.profile').filter({hasText:name}).waitFor();
}
(async()=>{
 let browser;
 try{
  for(let n=0;n<50&&!fs.existsSync(db);n++){try{await fetch(url+'/')}catch{}await new Promise(r=>setTimeout(r,100))}
  browser=await chromium.launch({headless:true});
  const parent=await browser.newPage({baseURL:url,viewport:{width:390,height:812},isMobile:true,hasTouch:true});
  const admin=await browser.newPage({baseURL:url,viewport:{width:1320,height:840}});
  parent.on('response',r=>{if(r.url().includes('/videos/')&&r.url().endsWith('.mp4')) console.log('video:',r.status(),r.url(),r.headers()['content-type'])});
  parent.on('requestfailed',r=>{if(r.url().endsWith('.mp4'))console.log('video request:',r.failure()?.errorText)});
  for(const p of [admin,parent])p.setDefaultTimeout(8000);
  await Promise.all([parent.goto('/'),admin.goto('/')]);
  for(const p of [admin,parent]){
    assert.equal(await p.locator('form, input, [name=authenticator]').count(),0);
    assert.equal(await p.locator('nav a[href$="/login"]').count(),1);
    assert.equal(await p.locator('nav a[href$="/signup"]').count(),1);
    await press(p,'nav a[href$="/login"]');
    assert.equal(await p.locator('input[name=email], input[name=password]').count(),2);
    assert.equal(await p.locator('form input:not([type=hidden])').count(),2);
    await p.locator('a').filter({hasText:'Inicio de Mochi'}).click();
  }
  await Promise.all([snap(admin,'home'),snap(parent,'home-mobile'),checkWidth(admin),checkWidth(parent)]);
  await press(parent,'nav a[href$="/signup"]');
  assert.equal(await parent.locator('input[name=invite]').count(),0);
  assert.equal(await parent.locator('input[minlength="8"][type=password]').count(),2);
  await snap(parent,'signup');
  const email='adult@example.invalid';
  const signupPassword=randomBytes(6).toString('base64url');
  await parent.fill('input[name=name]','Adulto de prueba');
  await parent.fill('input[name=email]',email);
  await parent.fill('input[name=password]',signupPassword);
  await parent.fill('input[name=confirm]',signupPassword);
  await parent.check('[name=adult_consent]');
  await press(parent,'form button[type=submit]');
  await parent.waitForURL('**/login');
  await login(parent,email,signupPassword);await login(admin,'parent@example.invalid');
  await create(admin,'Perfil A');await create(parent,'Perfil B');
  await Promise.all([checkWidth(admin),checkWidth(parent),snap(admin,'admin'),snap(parent,'adult')]);
  assert.equal(await parent.locator('.profile').count(),1);
  assert.equal(await admin.locator('.profile').count(),1);
  assert.equal(await parent.locator('button[value=invite]').count(),0);
  const card=parent.locator('.profile');
  await card.locator('summary').filter({hasText:'Editar perfil'}).click();
  await card.locator('[name=session_minutes]').fill('25');
  await card.locator('button[value=profile]').click();
  await parent.locator('.tag').filter({hasText:'25 min'}).waitFor();
  await press(parent,'button[value=videos]');
  await say(parent,'Elige un video');
  assert.equal(await parent.locator('.film-card').count(),9);
  const sample=parent.locator('.film-card').first();await sample.click();
  if(fs.existsSync(path.join(root,'artifacts/mochi/studio/family-media/animales-muestra.mp4'))){
    await parent.locator('video').evaluate(v=>{v.muted=true;return v.play()});
    await parent.waitForFunction(()=>document.querySelector('video')?.duration===60 && document.querySelector('video').currentTime>.1);
  }
  await snap(parent,'videos');
  await press(parent,'#home');await press(parent,'#home');await say(parent,'¡Hola, Perfil B!');
  assert(await parent.locator('#adult-access').isVisible());
  const blocked=await parent.request.get('/panel/mochi');
  assert(blocked.url().endsWith('/login')||blocked.status()===403);
  assert(!((await blocked.text()).includes('Perfil B')));
  await press(admin,'button[value=games]');await say(admin,'Elige un juego');
  assert.equal(await admin.locator('.game-card').count(),7);
  await snap(admin,'games');
  console.log('Family check: signup, two roles, profiles, video, games, adult session isolation OK.');
 }finally{await browser?.close();server.kill()}
})().catch(err=>{console.error(err.message);process.exitCode=1});
