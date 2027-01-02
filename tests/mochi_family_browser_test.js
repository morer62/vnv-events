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
  if (await p.locator('.nin').count()) await press(p,'.nin .mas');
  const form=p.locator('#profiles .create');
  if(await form.evaluate(x=>x.tagName==='DETAILS' && !x.open))await form.locator('summary').click();
  await form.locator('[name=display_name]').fill(name);
  await form.locator('[name=username]').fill(name.replace(' ','_'));
  await form.locator('[name=child_password]').fill('abc4');
  await form.locator('[name=birth_year]').fill('2021');
  await form.locator('[name=communication]').selectOption('words');
  await form.locator('button[value=create]').click();
  if (await p.locator('body.space').count()) await p.locator('a.vol').click();
  await p.locator('.profile').filter({hasText:name}).waitFor();
}
(async()=>{
 let browser;
 try{
  for(let n=0;n<50&&!fs.existsSync(db);n++){try{await (await fetch(url+'/')).text()}catch{}await new Promise(r=>setTimeout(r,100))}
  browser=await chromium.launch({headless:true, ...(process.env.MOCHI_TEST_CHROME ? {channel:'chrome'} : {})});
  const parent=await browser.newPage({baseURL:url,viewport:{width:390,height:812},isMobile:true,hasTouch:true});
  const admin=await browser.newPage({baseURL:url,viewport:{width:1320,height:840}});
  parent.on('response',r=>{if(r.url().includes('/videos/')&&r.url().endsWith('.mp4')) console.log('video:',r.status(),r.url(),r.headers()['content-type'])});
  parent.on('requestfailed',r=>{if(r.url().endsWith('.mp4'))console.log('video request:',r.failure()?.errorText)});
  for(const p of [admin,parent])p.setDefaultTimeout(8000);
  await Promise.all([parent.goto('/es'),admin.goto('/es')]);
  for(const p of [admin,parent]){
    assert.equal(await p.locator('form, input, [name=authenticator]').count(),0);
    assert.equal(await p.locator('header [data-action=login]:visible').count(),1);
    assert.equal(await p.locator('[data-action=try]').count(),1);
    assert.equal(await p.locator('main [data-action=signup]').count(),1);
    if (await p.locator('#nm').isVisible()) {
      await press(p,'#nm');
      assert.equal(await p.locator('#mm [data-l]:visible').count(),2);
      await p.keyboard.press('Escape');
    }
    await p.locator('header [data-action=login]:visible').click();
    assert.equal(await p.locator('input[name=email], input[name=password]').count(),2);
    assert.equal(await p.locator('a[href*=signup]').count(),1);
    assert.equal(await p.locator('form input:not([type=hidden])').count(),2);
    await p.locator('a').filter({hasText:'Inicio de Mochi'}).click();
  }
  await Promise.all([snap(admin,'home'),snap(parent,'home-mobile'),checkWidth(admin),checkWidth(parent)]);
  await press(parent,'main [data-action=signup]');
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
  await parent.locator('#profiles .nin .mas').waitFor();
  await parent.goto('/es');
  await parent.locator('main [data-action=try]').first().waitFor();
  assert.equal(await parent.locator('main [data-action=try]').first().getAttribute('href'),'/panel/mochi');
  assert(!await parent.locator('main [data-action=signup]').isVisible());
  await parent.locator('main [data-action=try]').first().click();
  await parent.locator('#profiles').waitFor();
  await login(admin,'parent@example.invalid');
  await create(admin,'Perfil A');await create(parent,'Perfil B');
  await admin.locator('.profile summary').filter({hasText:'Editar perfil'}).click();
  await admin.locator('.profile [name=language]').selectOption('en');
  await admin.locator('.profile button[value=profile]').click();
  await admin.locator('.profile .tag').filter({hasText:'Inglés'}).waitFor();
  await admin.locator('.profile').screenshot({path:'artifacts/mochi/family-summary-en.png'});
  await Promise.all([checkWidth(admin),checkWidth(parent),snap(admin,'admin'),snap(parent,'adult')]);

  assert.equal(await parent.locator('.profile').count(),1);
  assert.equal(await admin.locator('.profile').count(),1);
  assert.equal(await parent.locator('button[value=invite]').count(),0);
  const card=parent.locator('.profile');
  const profileUrl=await card.evaluate(a=>a.href);
  const other=await admin.locator('.profile').getAttribute('id');
  const forbidden=await parent.request.get('/panel/mochi?space=child&profile='+other.replace('profile-',''));
  assert.equal(forbidden.status(),404);
  assert(!((await forbidden.text()).includes('Perfil A')));
  const view=async (page,detail='')=>{
    const link=new URL(profileUrl);
    link.searchParams.set('space',page);
    if(detail) link.searchParams.set('detail',detail);
    await parent.goto(link.href);
    await checkWidth(parent);
  };
  const saved=async fn=>{
    const response=parent.waitForResponse(r=>r.request().method()==='POST' && r.url().includes('panel/mochi'));
    await fn();
    assert.equal((await response).status(),200);
  };
  await card.click();
  await press(parent,'[data-section=settings]');
  await press(parent,'a[href*="detail=preferences"]');
  const guide=parent.locator('input[type=checkbox][name=guide_voice]');
  assert(await guide.isChecked());
  const limits=parent.locator('[data-field="plan[enabled]"]');
  await view('settings','time');
  assert.equal(await limits.getAttribute('aria-checked'),'false');
  assert(!await parent.locator('[data-limits]').isVisible());
  await saved(()=>limits.click());
  await saved(()=>press(parent,'[data-field="plan[weekdays][studio]"][data-value="30"]'));
  await view('settings','preferences');
  await saved(()=>parent.locator('select[name=challenge_mode]').selectOption('easy'));
  await saved(()=>parent.locator('input[name=show_arrows]').check());
  await parent.reload();
  assert.equal(await parent.locator('select[name=challenge_mode]').inputValue(),'easy');
  await view('settings','games');
  await parent.locator('button[value=skip-leap]').click();
  await parent.locator('.challenge-summary').getByText('2',{exact:true}).waitFor();
  await view('settings','preferences');
  await saved(()=>parent.locator('select[name=challenge_mode]').selectOption('challenge'));
  await admin.reload();
  await admin.locator('#leap-report').waitFor({state:'attached'});
  const pdf=await parent.request.post('/panel/mochi',{form:{
    action:'pdf',csrf:await parent.locator('[name=csrf]').first().inputValue(),
    profile_id:await parent.locator('[name=profile_id]').first().inputValue()
  }});
  assert.equal(pdf.headers()['content-type'],'application/pdf');
  assert.equal((await pdf.body()).subarray(0,4).toString(),'%PDF');
  const demo=await browser.newPage({baseURL:url,viewport:{width:1000,height:760}});
  await demo.goto('/en');
  await demo.getByRole('link',{name:'Try without an account'}).click();
  const race=demo.frameLocator('iframe');
  await race.locator('#volver').waitFor();
  await race.locator('#volver').click();
  await demo.locator('.tour-home').waitFor();
  assert.equal(await demo.locator('.tile').count(),4);
  await press(demo,'.tile-videos');
  await demo.locator('.weekly-video').waitFor();
  await press(demo,'#home');
  await press(demo,'.tile-stories');
  await demo.locator('.book').waitFor();
  await press(demo,'#home');
  await press(demo,'.tile-studio');
  await demo.locator('.workpad').waitFor();
  await press(demo,'#home');
  assert(!await demo.locator('#home').isVisible());
  await demo.close();
  // This fixture intercepts a failed script download to exercise the loading screen.
  const child=await browser.newPage({baseURL:url,viewport:{width:1024,height:768},hasTouch:true,deviceScaleFactor:2,serviceWorkers:'block'});
  const errors=[];
  await child.addInitScript(()=>{
    // Older WebViews do not implement roundRect. All maps and games must still draw.
    if (window!==top) CanvasRenderingContext2D.prototype.roundRect=undefined;
    const start=OscillatorNode.prototype.start;
    window.djNotes=[];
    OscillatorNode.prototype.start=function(at,...args) {
      if(document.querySelector('.dj-booth')) window.djNotes.push(this.frequency.value);
      return start.call(this,at,...args);
    };
    window.guide=[];
    window.narration=[];
    const play=AudioBufferSourceNode.prototype.start;
    AudioBufferSourceNode.prototype.start=function(...args) {
      if (args.length===3 && this.buffer?.duration>300) window.narration.push(args.slice(1));
      return play.apply(this,args);
    };
    window.ReactNativeWebView={postMessage(raw) {
      const msg=JSON.parse(raw);
      if(msg.type==='mochi-speech') window.guide.push(msg.text);
    }};
  });
  child.on('pageerror',e=>errors.push(e.message));
  // Avoid blocking PHP's single-threaded test server on large video downloads.
  await child.route('**/*.mp4',route=>route.fulfill({contentType:'video/mp4',body:Buffer.alloc(0)}));
  await child.goto('/login');
  await child.fill('input[name=email]','perfil_b');
  await child.fill('input[name=password]','abc4');
  await press(child,'form button[type=submit]');
  await child.locator('.child-home').waitFor();
  assert(!await child.locator('#home').isVisible());
  assert.equal(await child.locator('a').count(),0);
  assert.equal(await child.locator('.child-tiles .tile').count(),4);
  assert.equal(await child.locator('.tile-draw').count(),0);
  await child.locator('.letter').last().evaluate(node=>Promise.all(node.getAnimations().map(animation=>animation.finished)));
  await snap(child,'child-home');
  for (const [width,height] of [[768,1024],[390,844],[1024,768]]) {
    await child.setViewportSize({width,height});
    await checkWidth(child);
    assert(await child.locator('.tile').evaluateAll(tiles=>tiles.every(tile=>tile.getBoundingClientRect().bottom<=window.innerHeight)));
    if (width===390) {
      const avatar=await child.locator('.waving').boundingBox();
      const name=await child.locator('.letters').boundingBox();
      assert(avatar.y+avatar.height<=name.y);
      assert(avatar.y<height/5);
    }
  }
  await child.context().clearCookies({name:'PHPSESSID'});
  await child.goto('/en');
  const returnToPlay=child.locator('main [data-action=try]').first();
  await returnToPlay.waitFor();
  assert.equal(await returnToPlay.getAttribute('href'),'/mochi-play?solo=1');
  assert(!await child.locator('main [data-action=signup]').isVisible());
  await returnToPlay.click();
  await child.locator('.child-home').waitFor();
  await child.goto('/login');
  await child.locator('.child-home').waitFor();
  assert.equal(await child.locator('a').count(),0);
  // The dashboard language belongs to the adult. Only a profile save changes the child’s language.
  await press(parent,'.yo');
  await press(parent,'.op a[href*="lang=en"]');
  await parent.locator('html[lang=en] .op').waitFor();
  await press(parent,'.vol');
  await card.click();
  await press(parent,'[data-section=settings]');
  await press(parent,'a[href*="detail=language"]');
  assert.equal(await parent.locator('[data-field=language][aria-pressed=true]').getAttribute('data-value'),'es');
  await saved(()=>press(parent,'[data-field=language][data-value=en]'));
  await child.locator('html[lang=en] .tile-games').waitFor();
  await child.getByRole('button',{name:'Hi, Perfil B!'}).waitFor();
  await child.getByRole('button',{name:'Hi, Perfil B!'}).tap();
  await child.waitForFunction(()=>window.narration.some(([offset])=>offset===window.MochiNarration.en.hi[0]));
  await press(child,'.tile-games');
  await child.waitForFunction(()=>window.narration.some(([offset])=>offset===window.MochiNarration.en.adventures[0]));
  assert(!await child.evaluate(()=>window.guide.includes('Adventures')));
  await press(child,'[data-game="memoria"]');
  await child.frameLocator('iframe').locator('html[lang=en] #volver').waitFor();
  await admin.locator('#families .child-language [name=language]').selectOption('es');
  await admin.locator('#families button[value=profile-language]').click();
  await child.frameLocator('iframe').locator('html[lang=es] #volver').waitFor();
  await child.frameLocator('iframe').locator('#volver').click();
  await child.locator('.child-shelf').waitFor();
  await press(child,'#home');
  await press(parent,'.yo');
  await press(parent,'.op a[href*="lang=es"]');
  await parent.locator('html[lang=es] .op').waitFor();
  await view('settings','preferences');
  await child.evaluate(()=>window.narration=[]);
  await child.reload();
  const greeting=child.getByRole('button',{name:'¡Hola, Perfil B!'});
  await greeting.waitFor();
  for (let i=0;i<5;i++) await greeting.tap();
  await child.waitForFunction(()=>window.narration.some(([offset])=>offset===window.MochiNarration.es.hola[0]));
  assert.equal(await child.evaluate(()=>window.narration.filter(([offset])=>offset===window.MochiNarration.es.hola[0]).length),1);
  await saved(()=>guide.uncheck());
  await child.waitForTimeout(2400);
  const beforeMute=await child.evaluate(()=>window.narration.length);
  await greeting.click();
  assert.deepEqual(await child.evaluate(()=>window.guide),[]);
  await press(child,'.tile-studio');
  assert.equal(await child.evaluate(()=>window.narration.length),beforeMute);
  assert.equal(await child.locator('.circle-card').count(),5);
  await press(child,'.circle-card:nth-child(5)');
  await child.locator('.dj-booth').waitFor();
  assert.equal(await child.locator('.dj-white').count(),8);
  assert.equal(await child.locator('.dj-black').count(),5);
  assert.equal(await child.locator('.dj-instrument').count(),3);
  await child.locator('.dj-meter').tap();
  await child.waitForFunction(()=>window.djNotes.includes(1160));
  await child.locator('.dj-meter').tap();
  assert.equal(await child.locator('.dj-meter').getAttribute('aria-pressed'),'false');
  await child.locator('.dj-record').tap();
  await child.locator('.dj-white').first().tap();
  await child.locator('.dj-black').first().tap();
  // Changing locale while recording must preserve the take and update the controls.
  const changeLanguage=async lang=>{
    await admin.locator('#families .child-language [name=language]').selectOption(lang);
    await admin.locator('#families button[value=profile-language]').click();
    await child.locator('html[lang="'+lang+'"] body').waitFor();
  };
  await changeLanguage('en');
  await child.locator('.dj-record').filter({hasText:'Stop'}).waitFor();
  assert.equal(await child.locator('.dj-booth').getAttribute('data-mode'),'record');
  await changeLanguage('es');
  await child.locator('.dj-record').filter({hasText:'Detener'}).waitFor();
  await child.locator('.dj-record').tap();
  await child.locator('.dj-instrument').nth(1).tap();
  await child.locator('.dj-record').tap();
  await child.locator('.dj-white').nth(2).tap();
  await child.locator('.dj-record').tap();
  await snap(child,'dj');
  assert(await child.evaluate(()=>window.djNotes.some(f=>Math.abs(f-261.626)<.1)));
  await child.locator('.dj-play').tap();
  await child.waitForFunction(()=>document.querySelector('.dj-booth').dataset.mode==='idle');
  await child.locator('.dj-save').tap();
  await child.locator('.dj-status').filter({hasText:'Tu canción'}).waitFor();
  await press(child,'#home');
  await child.locator('.circle-card').first().waitFor();
  await view('creations');
  await parent.locator('.gal a:has([data-icon=hab])').first().click();
  await parent.locator('[data-song]').click();
  await parent.locator('[data-song]').filter({hasText:'Detener'}).waitFor();
  await view('settings','preferences');
  await saved(()=>guide.check());
  await child.locator('.circle-card').first().waitFor();
  await press(child,'.circle-card:nth-child(2)');
  const workshop=child.frameLocator('iframe');
  await workshop.locator('.bola').first().waitFor();
  assert.deepEqual(await workshop.locator('.bola').allTextContents(), ['Completar palabras', 'Escribir letras', 'Mi nombre']);
  await workshop.locator('.bola').filter({hasText:'Escribir letras'}).tap();
  await workshop.locator('[data-l=A]').tap();
  await workshop.locator('canvas').waitFor();
  await workshop.locator('#v').tap();
  await workshop.locator('#v').tap();
  await workshop.locator('#v').tap();
  await child.locator('.circle-card').first().waitFor();
  await press(child,'.circle-card:nth-child(1)');
  await workshop.locator('.bola').first().tap();
  await workshop.locator('canvas').tap();
  await workshop.locator('canvas').evaluate(c=>c.dataset.test='same');
  await changeLanguage('en');
  await workshop.locator('#li[aria-label=Done]').waitFor();
  assert.equal(await workshop.locator('canvas').getAttribute('data-test'),'same');
  await changeLanguage('es');
  await workshop.locator('#li[aria-label=Listo]').tap();
  await workshop.locator('.bien button').first().tap();
  await workshop.locator('#v').tap();
  await child.locator('.circle-card').first().waitFor();
  await press(child,'#home');
  await press(child,'.tile-stories');
  assert.equal(await child.locator('.circle-card').count(),6);
  await press(child,'.circle-card.today');
  await child.locator('.book').waitFor();
  await child.locator('.book-word').first().waitFor({timeout:10000});
  await snap(child,'book');
  const folio=child.locator('.book-cover > .spread > .book-paper .folio');
  assert.equal(await folio.textContent(),'1 / 40');
  await press(child,'.book-corner');
  await folio.filter({hasText:'2 / 40'}).waitFor();
  await child.locator('.leaf').waitFor({state:'detached'});
  await press(child,'#home');
  await child.locator('.child-shelf.stories').waitFor();
  await press(child,'#home');
  // An unfinished book remains available without giving the child a second story.
  await press(child,'.tile-stories');
  await child.locator('.book-front .bookmark-ribbon').waitFor();
  await press(child,'.book-front:enabled:has(.bookmark-ribbon)');
  await child.locator('.book-hint').waitFor();
  assert.equal(await folio.textContent(),'2 / 40');
  await press(child,'#home');
  await child.locator('.child-shelf.stories').waitFor();
  await press(child,'#home');
  await child.locator('.tile-stories:not(.asleep)').waitFor();
  await child.keyboard.press('ArrowRight');
  await child.locator('.tile-videos:focus').waitFor();
  await child.keyboard.press('ArrowRight');
  await child.locator('.tile-games:focus').waitFor();
  await child.keyboard.press('Enter');
  await child.locator('.circle-card:focus').waitFor();
  const adventures=await child.locator('.circle-card').allTextContents();
  assert.equal(adventures.length,21);
  await child.locator('.child-shelf.games img').evaluateAll(images=>Promise.all(images.map(img=>img.decode())));
  assert.equal(adventures[3],'Más nivelesBolita ArcoírisRebota, escoge tu camino y píntalo todo.');
  const originalOrder=['tubos','autobuses','vuelta','arcoiris','pandilla','memoria','lengua','fruit','buddies','brinca','neon','aventura','flight','fila','encierra','leap','cars','blocks','bouncing-ball','color-balloons','stars'];
  assert.deepEqual(await child.locator('.circle-card').evaluateAll(cards=>cards.map(c=>c.dataset.game)),originalOrder);
  assert.equal(await child.locator('.circles').evaluate(c=>getComputedStyle(c).gridTemplateColumns.split(' ').length),6);
  await child.setViewportSize({width:390,height:844});
  assert.deepEqual(await child.locator('.circle-card').allTextContents(),adventures);
  assert.equal(await child.locator('.shelf-nav').count(),0);
  assert.equal(await child.locator('.circles').evaluate(c=>getComputedStyle(c).gridTemplateColumns.split(' ').length),3);
  await child.setViewportSize({width:768,height:1024});
  assert.equal(await child.locator('.circles').evaluate(c=>getComputedStyle(c).gridTemplateColumns.split(' ').length),6);
  await child.setViewportSize({width:1024,height:768});
  await press(child,'[data-game="leap"]');
  const pond=child.frameLocator('iframe');
  await pond.locator('#nivel-elegido').filter({hasText:'Nivel 2'}).waitFor();
  await pond.locator('#niveles').click();
  await pond.locator('[data-n="1"]').click();
  await pond.locator('body:not(.menu) #c').waitFor();
  await child.waitForTimeout(1000);
  await snap(child,'leap');
  for(const key of ['Down','Down','Left','Left','Up','Up']) {
    await child.keyboard.press('Arrow'+key);
    await child.waitForTimeout(330);
  }
  await pond.locator('#lugar').filter({hasText:'2'}).waitFor();
  assert.equal(await pond.locator('#luego').textContent(),'3');
  assert.equal(await pond.locator('#fin.on').count(),0);
  await pond.locator('#volver').click();
  await pond.locator('#nivel-elegido').filter({hasText:'Nivel 2'}).waitFor();
  await pond.locator('#niveles').click();
  await pond.locator('#volver').click();
  await pond.locator('#jugar').waitFor();
  await pond.locator('#volver').click();
  await child.locator('.circle-card').first().waitFor();
  await child.route('**/cars-scene.js*',route=>route.abort(),{times:1});
  await press(child,'[data-game="cars"]');
  const failed=child.locator('.game-loading');
  await failed.getByRole('button',{name:'Reintentar'}).waitFor();
  await child.evaluate(()=>{
    window.gameLoaded=false;
    const observer=new MutationObserver(()=>{
      if (document.querySelector('.game-loading progress')?.value===100) {
        window.gameLoaded=true;
        observer.disconnect();
      }
    });
    observer.observe(document.body,{childList:true,subtree:true});
  });
  await failed.getByRole('button',{name:'Reintentar'}).click();
  await child.waitForFunction(()=>window.gameLoaded);
  await failed.waitFor({state:'hidden'});
  await raceForChild();
  async function raceForChild() {
    const cars=child.frameLocator('iframe');
    await cars.locator('#jugar').click();
    await cars.locator('body:not(.menu) #c').waitFor();
    await snap(child,'game-3');
    await cars.locator('#volver').click();
    await cars.locator('#volver').click();
    await child.locator('.circle-card').first().waitFor();
  }
  const { DatabaseSync }=require('node:sqlite');
  const sqlite=new DatabaseSync(db);
  sqlite.exec('PRAGMA busy_timeout=8000');
  sqlite.exec(`INSERT INTO mochi_game_levels(profile_id,game,level,stars,losses)
    SELECT id,'stars',4,3,0 FROM mochi_child_profiles WHERE display_name='Perfil B'`);
  await child.addInitScript(()=>{
    if (new URL(location.href).searchParams.get('game')!=='stars') return;
    document.addEventListener('DOMContentLoaded',()=>{
      const createPatrol=window.MochiStarPatrol;
      window.MochiStarPatrol=options=>{
        const patrol=createPatrol(options);
        window.patrolState=patrol.state;
        return patrol;
      };
    },{once:true});
  });
  assert.equal(await child.locator('.game-new').count(),5);
  const gameOrder=await child.locator('.circle-card').evaluateAll(cards=>cards.map(c=>c.dataset.game));
  for(const i of adventures.map((_,i)=>i+1).filter(i=>!['leap','cars'].includes(gameOrder[i-1]))) {
    const card=child.locator('[data-game="'+gameOrder[i-1]+'"]');
    const gameKey=await card.getAttribute('data-game');
    await card.click();
    const game=child.frameLocator('iframe');
    if (gameKey==='stars') {
      await child.setViewportSize({width:390,height:756});
      await game.locator('#nivel-elegido').filter({hasText:'Nivel 5'}).waitFor();
    }
    await game.getByRole('button',{name:'¡Jugar!',exact:true}).waitFor();
    assert.equal(await game.locator('#mapa').isVisible(),false);
    await game.locator('#jugar').click();
    await game.locator('body:not(.menu) #c').waitFor();
    await game.locator('#mon').waitFor({state:'attached'});
    await child.waitForTimeout(300);
    assert.notEqual(await game.locator('#mon').textContent(),'');
    assert(await game.locator('canvas#c').evaluate(c=>c.width>0&&c.height>0));
    if (gameKey==='stars') {
      // Standing still must lose. On retry, steer the actual canvas with pointer events.
      await game.locator('#fin.on #otra').waitFor({timeout:26000});
      assert.equal(await game.locator('#sig').isVisible(),false);
      await game.locator('#otra').click();
      await game.locator('#c').evaluate(canvas=>{
        const steering=setInterval(()=>{
          if (document.querySelector('#fin.on')) {
            clearInterval(steering);
            return;
          }
          const target=window.patrolState.targets[0];
          if (target) canvas.dispatchEvent(new PointerEvent('pointermove',{
            clientX:target.x,clientY:innerHeight*.68
          }));
        },220);
      });
      await game.locator('#mon').filter({hasText:'Jefe'}).waitFor({timeout:70000});
      await game.locator('#fin.on #sig').waitFor({timeout:45000});
      assert.equal(await game.locator('#barra').evaluate(bar=>bar.style.width),'100%');
      await game.locator('#sig').click();
      await game.locator('#lugar').filter({hasText:'6'}).waitFor();
      await game.locator('#c').evaluate(c=>new Promise(resolve=>requestAnimationFrame(resolve)));
      assert(await game.locator('#c').evaluate(c=>{
        const ctx=c.getContext('2d');
        const {a,d}=ctx.getTransform();
        return a===c.width/c.clientWidth && d===c.height/c.clientHeight
          && ctx.getImageData(c.width-1,c.height-1,1,1).data[3]===255;
      }), 'The whole playfield must be drawn after the level-five celebration');
    }
    await snap(child,'game-'+i);
    if (gameKey==='tubos') {
      // The child can leave while the game's last save is still in flight.
      let release;
      const held=new Promise(resolve=>{release=resolve;});
      const isTurn=(req,key)=>new URLSearchParams(req.postData()).get('key')===key;
      const intercept=async route=>{
        if (isTurn(route.request(),'friend-map')) await held;
        await route.continue();
      };
      await child.route('**/api/mochi/play',intercept);
      const saving=child.waitForRequest(req=>isTurn(req,'friend-map'));
      const exited=child.waitForResponse(res=>isTurn(res.request(),'home'));
      try {
        await game.locator('#volver').tap();
        await saving;
        await child.locator('.child-shelf.games').waitFor({timeout:1500});
      } finally {
        release();
        await child.unroute('**/api/mochi/play',intercept);
      }
      assert((await exited).ok());
      assert.equal(await child.locator('iframe').count(),0);
    } else await game.locator('#volver').click();
    if (!['blocks','color-balloons','tubos','autobuses','vuelta','arcoiris','neon','encierra','flight','fruit','buddies','pandilla','memoria','lengua'].includes(gameKey)) {
      if (gameKey==='aventura') await game.locator('body.menu #jugar').waitFor();
      await game.locator('#volver').click();
    }
    await child.locator('.circle-card').first().waitFor();
  }
  assert.equal(await child.locator('.game-new').count(),2);
  const recentOrder=await child.locator('.circle-card').evaluateAll(cards=>cards.map(c=>c.dataset.game));
  assert.deepEqual(recentOrder.slice(0,3),['stars','color-balloons','bouncing-ball']);
  assert.deepEqual(recentOrder.slice(3),originalOrder.filter(key=>!recentOrder.slice(0,3).includes(key)));
  await press(child,'[data-game="brinca"]');
  await child.frameLocator('iframe').locator('#jugar').waitFor();
  await child.frameLocator('iframe').locator('#volver').click();
  await child.locator('.circle-card').first().waitFor();
  await press(child,'#home');
  await press(child,'.tile-videos');
  await child.locator('.empty-videos').waitFor();
  assert.equal(await child.locator('.circle-card').count(),0);
  await view('videos');
  await parent.locator('[data-id=mochi-speech-01-0] [data-add]').click();
  await parent.locator('.fv-status').filter({hasText:'Guardado'}).waitFor();
  await child.locator('[data-video=mochi-speech-01-0]').waitFor();
  assert.equal(await child.locator('.circle-card').count(),1);
  await child.locator('.circle-card').first().click();
  await child.locator('video').waitFor();
  await snap(child,'videos');
  await child.locator('video').evaluate(video=>video.dispatchEvent(new Event('ended')));
  await child.locator('.finish-actions').waitFor({timeout:10000});
  await child.goto('/panel/mochi');
  await child.locator('#home').waitFor();
  assert(!await child.locator('#lock').isVisible());
  assert.equal(await child.locator('#profiles').count(),0);
  await child.goBack();
  await child.locator('.child-shelf.videos').waitFor();
  assert.equal(await child.locator('#profiles').count(),0);
  await child.goto('/logout');
  await child.locator('.child-shelf.videos').waitFor();
  await press(child,'#home');
  await child.locator('.child-home').waitFor();
  assert(await child.locator('#lock').isVisible());
  await press(child,'.tile-videos');
  await press(child,'.circle-card:first-child');
  await child.locator('video').waitFor();
  await child.reload();
  await child.locator('video').waitFor();
  await press(child,'#home');
  await child.locator('.circle-card').first().waitFor();
  await press(child,'#home');
  await child.locator('.child-home').waitFor();
  await press(child,'#lock');
  await child.fill('#parent-form [name=password]','wrong');
  await press(child,'#parent-submit');
  await child.locator('#parent-error:not(:empty)').waitFor();
  await child.fill('#parent-form [name=password]',signupPassword);
  await press(child,'#parent-submit');
  await child.waitForURL('**/login');
  assert.equal(await child.locator('#profiles').count(),0);
  await child.goto('/panel/mochi');
  await child.waitForURL('**/login');
  await child.fill('input[name=email]','Perfil_B');
  await child.fill('input[name=password]','abc4');
  await press(child,'form button[type=submit]');
  await child.locator('.child-home').waitFor();
  await parent.goto('/login');
  await parent.fill('input[name=email]','Perfil_B');
  await parent.fill('input[name=password]','abc4');
  await press(parent,'form button[type=submit]');
  await parent.locator('.child-home').waitFor();
  await parent.goto('/panel/mochi');
  await parent.locator('.child-home').waitFor();
  assert.equal(await parent.locator('#profiles').count(),0);
  sqlite.exec("UPDATE mochi_usage_days SET games=1500,refills=0,active_module=NULL WHERE profile_id=(SELECT id FROM mochi_child_profiles WHERE display_name='Perfil B')");
  await child.reload();
  await child.locator('.tile-games.asleep').waitFor();
  await press(child,'.tile-games');
  await child.locator('.child-end').waitFor();
  assert.equal(await child.getByRole('button',{name:'Ganar más tiempo'}).count(),0);
  await child.getByRole('button',{name:'Inicio',exact:true}).click();
  await child.locator('.tile-videos').waitFor();
  await press(child,'.tile-videos');
  await child.locator('.circle-card').first().waitFor();
  await press(child,'#home');
  await child.locator('.tile-studio:not(.asleep)').waitFor();
  sqlite.exec("UPDATE mochi_usage_days SET draw=7200,studio=7200,videos=7200,games=7200,bedtime_used=1 WHERE profile_id=(SELECT id FROM mochi_child_profiles WHERE display_name='Perfil B')");
  sqlite.close();
  for (const page of [child,parent]) {
    await page.reload();
    await page.locator('.child-home').waitFor();
    assert.equal(await page.locator('.tile.asleep').count(),3);
    assert(await page.locator('.tile-stories:not(.asleep)').isVisible());
  }
  await press(admin,'button[value=games]');
  await admin.locator('.circle-card').first().waitFor();
  assert.equal(await admin.locator('.circle-card').count(),21);
  await snap(admin,'games');
  assert.deepEqual(errors,[]);
  console.log('Family check: signup, two roles, profiles, video, games, adult session isolation OK.');
 }finally{await browser?.close();server.kill()}
})().catch(err=>{console.error(err.stack);process.exitCode=1});
