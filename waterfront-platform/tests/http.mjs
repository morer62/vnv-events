import assert from 'node:assert/strict';
import { spawn, execFileSync } from 'node:child_process';
import { mkdtemp, readFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { createServer } from 'node:net';

const socket = createServer();
await new Promise(resolve => socket.listen(0, '127.0.0.1', resolve));
const port = socket.address().port;
await new Promise(resolve => socket.close(resolve));
const dir = await mkdtemp(join(tmpdir(), 'waterfront-http-'));
const origin = 'http://127.0.0.1:' + port;
const mounted = process.argv.includes('--mounted');
const base = origin + (mounted ? '/club' : '');
const env = { ...process.env, WATERFRONT_ENV:'local', WATERFRONT_URL:base, WATERFRONT_DSN:'sqlite:' + join(dir,'sandbox.sqlite'), WATERFRONT_CAPTURE_DIR:dir,
    WATERFRONT_STRIPE_KEY:'sk_test_HttpChecksOnly', WATERFRONT_STRIPE_WEBHOOK_SECRET:'whsec_HttpChecksOnly', WATERFRONT_TEST_CHECKOUT_ENABLED:'0',
    WATERFRONT_MEMBERSHIP_WORKFLOW_ENABLED:'0', WATERFRONT_MEMBER_SOCIAL_ENABLED:'1' };
execFileSync('php', ['bin/club.php','migrate'], { env, windowsHide:true });
const server = spawn('php',['-S','127.0.0.1:' + port,'-t',mounted ? resolve('../public/waterfront') : 'public'],{ env, windowsHide:true, stdio:'ignore' });
const signup = { email:'test-local@example.test', name:'QA Member', password:'test pantry clock 207', adult_terms:true, county:'Broward' };

async function api(action, data, token, params = {}) {
    const headers = { 'Content-Type':'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(base + '/api.php?' + new URLSearchParams({action,...params}), { headers, method:data === undefined ? 'GET':'POST', body:data === undefined ? undefined : JSON.stringify(data) });
}

async function verifiedAccount(email, name, role) {
    const info = { ...signup, email, name };
    assert.equal((await api('signup',info)).status,200);
    const lastMail = JSON.parse((await readFile(join(dir,'mail.jsonl'),'utf8')).trim().split('\n').at(-1));
    assert.equal(lastMail.to,email);
    assert.equal((await api('verify',{token:new URL(lastMail.url).searchParams.get('token')})).status,200);
    if (role) cli(['bin/club.php','grant',role,email]);
    const response = await api('login',info);
    assert.equal(response.status,200);
    return response.json();
}

const cli = args => execFileSync('php',args,{ env, windowsHide:true, encoding:'utf8' }).trim();
async function webSession(email, password = signup.password) {
    const signIn = await fetch(base + '/index.php?view=login');
    const cookie = signIn.headers.get('set-cookie').split(';')[0];
    const csrf = (await signIn.text()).match(/name="csrf" value="([a-f0-9]{64})"/)[1];
    const login = await fetch(base + '/index.php?view=login',{method:'POST',redirect:'manual',headers:{Cookie:cookie},body:new URLSearchParams({action:'login',csrf,email,password})});
    assert.equal(login.status,303);
    return login.headers.get('set-cookie').split(';')[0];
}
async function webAction(view, cookie, data) {
    const page=await fetch(base+'/index.php?'+view,{headers:{Cookie:cookie}});
    const csrf=(await page.text()).match(/name="csrf" value="([a-f0-9]{64})"/)?.[1];
    assert.ok(csrf);
    return fetch(base+'/index.php?'+view,{method:'POST',redirect:'manual',headers:{Cookie:cookie},
        body:new URLSearchParams({csrf,...data})});
}
const webRead = (view,cookie) => fetch(base+'/index.php?'+view,{headers:{Cookie:cookie},redirect:'manual'});
async function assertContrast(control) {
    const ratio=await control.evaluate(element=>{
        const style=getComputedStyle(element);
        const luminance=value=>value.match(/\d+(?:\.\d+)?/g).slice(0,3).map(Number)
            .map(x=>x/255).map(x=>x<=.04045?x/12.92:((x+.055)/1.055)**2.4)
            .reduce((sum,x,i)=>sum+x*[.2126,.7152,.0722][i],0);
        const colors=[luminance(style.color),luminance(style.backgroundColor)].sort((a,b)=>b-a);
        return (colors[0]+.05)/(colors[1]+.05);
    });
    assert.ok(ratio>=4.5,`Contrast ratio ${ratio.toFixed(2)} is below 4.5:1 for ${await control.innerText()}`);
}
async function assertNavContrast(page, name) {
    const nav=page.getByRole('navigation',{name,exact:true});
    await nav.waitFor();
    const active=nav.locator('[aria-current="page"]');
    assert.equal(await active.count(),1,`Expected an active tab in ${name}`);
    for (const link of await nav.getByRole('link').all()) {
        await assertContrast(link);
        await link.hover();
        await assertContrast(link);
    }
    await active.focus();
    await page.keyboard.press('Tab');
    await page.keyboard.press('Shift+Tab');
    assert.ok(await active.evaluate(el=>getComputedStyle(el).outlineStyle!=='none'));
}
async function assertPrimary(control) {
    for (const state of ['default','focus','hover']) {
        if (state==='focus') await control.focus();
        if (state==='hover') await control.hover();
        await assertContrast(control);
        assert.equal(await control.evaluate(el=>[el,...el.querySelectorAll('svg')]
            .every(item=>getComputedStyle(item).color==='rgb(255, 255, 255)')),true,`Primary text and icons must stay white (${state})`);
        assert.ok((await control.boundingBox()).height>=44);
    }
}
const easternFields = new Intl.DateTimeFormat('en-CA', { timeZone:'America/New_York', year:'numeric', month:'2-digit', day:'2-digit', hour:'2-digit', minute:'2-digit', hourCycle:'h23' });
function easternLocal(date) {
    const p = Object.fromEntries(easternFields.formatToParts(date).map(x=>[x.type,x.value]));
    return `${p.year}-${p.month}-${p.day}T${p.hour}:${p.minute}`;
}

function nextJanuaryWednesdayBrunch() {
    // January is EST, so 15:00 UTC is 10:00 AM in South Florida.
    for (let year = new Date().getUTCFullYear(); year < new Date().getUTCFullYear()+3; year++) {
        const start = new Date(Date.UTC(year,0,13,15));
        start.setUTCDate(start.getUTCDate() + (3-start.getUTCDay()+7)%7);
        if (start.getTime() > Date.now()+48*3600000) return start;
    }
    throw new Error('Unable to select a future January Wednesday.');
}

try {
    let landing;
    for (let i = 0; i < 30 && !landing; i++) {
        try { landing = await fetch(base + '/'); } catch { await new Promise(resolve => setTimeout(resolve,100)); }
    }
    assert.equal(landing?.status,200);
    assert.match(await landing.text(), /Things to do in South Florida/);
    assert.match((await fetch(base + '/assets.php?file=style')).headers.get('content-type'), /^text\/css/);
    assert.match((await fetch(base + '/assets.php?file=script')).headers.get('content-type'), /^text\/javascript/);
    for (const file of ['panel','vnv-theme','vnv-panel']) assert.equal((await fetch(base + '/assets.php?file=' + file)).status,200);
    assert.equal((await fetch(base + '/assets.php?file=.env')).status,404);
    assert.equal((await fetch(base + '/membership-webhook.php')).status,405,'webhook accepts POST only');
    assert.equal((await fetch(base + '/membership-webhook.php',{method:'POST',body:'{}'})).status,400,'unsigned webhook is rejected');
    if (mounted) {
        for (const path of ['/login/', '/dashboard/']) {
            const redirect = await fetch(origin + path, {redirect:'manual'});
            assert.equal(redirect.status,302);
            assert.equal(redirect.headers.get('location'),'https://vnvevents.com/panel/waterfront');
        }
        assert.equal((await fetch(base + '/src/bootstrap.php')).status,404);
        assert.equal((await fetch(base + '/.env')).status,404);
    }
    assert.equal((await api('signup',signup)).status,200);
    assert.equal((await api('login',signup)).status,403);
    const entry = JSON.parse((await readFile(join(dir,'mail.jsonl'),'utf8')).trim());
    const url = new URL(entry.url);
    assert.equal(url.origin,origin);
    assert.equal(url.pathname, (mounted ? '/club' : '') + '/index.php');
    assert.equal((await fetch(url)).status,200);
    assert.equal((await api('login',signup)).status,403,'mail scanner GET must not verify account');
    assert.equal((await fetch(url, {method:'POST',body:new URLSearchParams({action:'verify',token:url.searchParams.get('token')})})).status,403,'website requires session CSRF protection');
    assert.equal((await api('verify',{token:url.searchParams.get('token')})).status,200);
    const login = await api('login',signup);
    assert.equal(login.status,200);
    const { token } = await login.json();
    const hostedHeader = await fetch(base + '/api.php?action=home', {headers:{'X-Waterfront-Session':'Bearer ' + token}});
    assert.equal(hostedHeader.status,200,'hosting-compatible bearer header must authenticate');
    assert.equal((await hostedHeader.json()).user?.role,'member');
    const home = await api('home',undefined,token);
    assert.equal(home.status,200);
    const dashboard = await home.json();
    assert.equal(dashboard.user.status,'pending');
    assert.equal(dashboard.experiences.length,0);
    const memberCookie=await webSession(signup.email);
    const suggestUrl=base+'/index.php?view=address-suggestions';
    assert.equal((await fetch(suggestUrl,{method:'POST'})).status,401);
    assert.equal((await fetch(suggestUrl,{method:'POST',headers:{Cookie:memberCookie},body:new URLSearchParams({csrf:'invalid',location:'100 N And'})})).status,403);
    const pendingHome=await (await webRead('view=home',memberCookie)).text();
    assert.match(pendingHome,/Welcome, QA[\s\S]*Continue my application[\s\S]*Choose your profile type/);
    assert.doesNotMatch(pendingHome,/Club shortcuts|Featured experience|Guest list &amp; check-in|Review queues/);
    const pendingProfile=await (await fetch(base+'/index.php?view=profile',{headers:{Cookie:memberCookie}})).text();
    assert.match(pendingProfile,/href="\?view=settings"/);
    assert.match(pendingProfile,/Continue my application/);
    assert.doesNotMatch(pendingProfile,/name="bio"|name="area"/);
    assert.match(pendingProfile,/Choose your profile type/);
    assert.doesNotMatch(pendingProfile,/The Waterfront team is reviewing your application/);
    const pendingWallet=await webRead('view=my-benefits',memberCookie);
    assert.equal(pendingWallet.status,303);
    assert.match(pendingWallet.headers.get('location'),/view=profile/);
    assert.equal((await webRead('view=operations&section=sponsors',memberCookie)).status,403);
    const draftBio='Private QA introduction <test>';
    const profileWrite=await webAction('view=profile',memberCookie,{action:'member-profile',bio:draftBio,area:'Sunrise'});
    assert.equal(profileWrite.status,303);
    const savedDraft=await (await api('home',undefined,token)).json();
    assert.equal(savedDraft.member_profile.bio,draftBio);
    assert.equal(savedDraft.user.status,'pending');
    assert.equal(savedDraft.connections,null);
    assert.deepEqual(savedDraft.partner_categories,[]);
    const savedProfilePage=await (await fetch(base+'/index.php?view=profile',{headers:{Cookie:memberCookie}})).text();
    assert.doesNotMatch(savedProfilePage,/Private QA introduction/,'legacy private notes are not displayed in onboarding');
    assert.equal((await api('read-notices',{},'unknown')).status,401);

    const admin = await verifiedAccount('owner@example.test','QA Event Owner','admin');
    const staff = await verifiedAccount('staff@example.test','QA Event Staff','staff');
    const guest = await verifiedAccount('guest@example.test','QA Waitlist Guest');
    const operator = {email:'invited-staff@example.test',name:'Invited QA Operator',role:'staff'};
    assert.equal((await api('operator-invite',operator,staff.token)).status,403,'Level 4 cannot invite operators');
    assert.equal((await api('operator-invite',operator,admin.token)).status,200);
    const inviteMail = JSON.parse((await readFile(join(dir,'mail.jsonl'),'utf8')).trim().split('\n').at(-1));
    assert.equal(inviteMail.to,operator.email);
    const inviteUrl = new URL(inviteMail.url);
    assert.equal(inviteUrl.searchParams.get('view'),'activate-staff');
    assert.equal((await fetch(inviteUrl)).status,200,'invitation page must render');
    assert.equal((await api('operations')).status,401);
    assert.equal((await api('operations',undefined,token)).status,403);
    assert.equal((await api('members',undefined,staff.token)).status,403);
    assert.equal((await api('roster',undefined,token)).status,403);
    assert.equal((await api('operations',undefined,admin.token)).status,200);
    const capacity = (await (await api('operations',undefined,admin.token)).json()).capacities;
    assert.equal(capacity.limits.total,600);
    assert.equal(capacity.limits.Broward,200);
    assert.equal((await api('capacity-update',{scope:'total',limit:1},staff.token)).status,403);
    assert.equal((await api('member-county',{member:dashboard.user.id,county:'Palm Beach'},staff.token)).status,403);
    assert.equal((await api('operations',undefined,staff.token)).status,200);
    assert.equal((await api('members',undefined,admin.token)).status,200);
    assert.equal((await api('member-status',{member:guest.user.id,status:'active'},admin.token)).status,200);
    const validThrough=easternLocal(new Date(Date.now()+360*86400000)).slice(0,10);
    const gift={member:dashboard.user.id,program:'member',valid_through:validThrough,reason:'Synthetic complimentary membership QA'};
    assert.equal((await api('courtesy-term-grant',gift,staff.token)).status,403);
    assert.equal((await api('courtesy-term-grant',gift,token)).status,403);
    const adminCookie=await webSession('owner@example.test');
    const appEntry = (key, cookie='') => fetch(base+'/index.php?view=home', {headers:{
        Cookie:cookie, 'X-Waterfront-Panel':'1', Authorization:'Bearer '+key
    }});
    const appTabs = html => JSON.parse(html.match(/data-mobile-tabs="([^"]+)"/)[1].replaceAll('&quot;','"').replaceAll('&amp;','&'));
    assert.equal((await appEntry('0'.repeat(64))).status,401);
    assert.equal((await api('session')).status,401);
    const adminPanel = await appEntry(admin.token);
    const adminMobileCookie = adminPanel.headers.get('set-cookie').split(';')[0];
    const adminHtml = await adminPanel.text();
    assert.deepEqual(Object.keys(appTabs(adminHtml)), ['home','users','membership','events','crm']);
    assert.ok(!adminHtml.includes(admin.token));
    const memberAppPanel = await appEntry(token,adminMobileCookie);
    const memberMobileCookie = memberAppPanel.headers.get('set-cookie').split(';')[0];
    const memberSettings = await (await webRead('view=settings',memberMobileCookie)).text();
    assert.match(memberSettings,/name="action" value="change-email"/);
    assert.match(memberSettings,/name="action" value="change-password"/);
    assert.match(memberSettings,/href="\?view=delete"/);
    assert.equal((await webRead('view=settings',adminCookie)).status,403);
    assert.match(await (await fetch(base+'/index.php?view=delete')).text(),/view=login&amp;next=delete/);
    assert.notEqual(memberMobileCookie,adminMobileCookie);
    assert.ok(!Object.hasOwn(appTabs(await memberAppPanel.text()),'users'));
    assert.equal((await webRead('view=operations&section=users',memberMobileCookie)).status,403);
    assert.doesNotMatch(await (await webRead('view=home',adminMobileCookie)).text(),/data-mobile-tabs/);
    assert.doesNotMatch(await (await webRead('view=home',adminCookie)).text(),/data-mobile-tabs/);
    const billingView='view=operations&section=annual-billing';
    const billingPage=await (await fetch(base+'/index.php?'+billingView+'&edit=1',{headers:{Cookie:adminCookie}})).text();
    assert.match(billingPage,/Membership Pricing &amp; Payments/);
    assert.match(billingPage,/value="\$290\.00"/);
    assert.doesNotMatch(billingPage,/founder_price|Founding member/);
    assert.match(billingPage,/>Closed<\/strong>/);
    assert.doesNotMatch(billingPage,/wf-table-wrap[^>]+Membership rates and schedule/);
    const rateRetry=await webAction(billingView+'&edit=1',adminCookie,{action:'membership-billing-save',
        member_price:'$303.25',sponsor_price:'$499.00',opens_at:'2026-12-08T09:30'});
    assert.equal(rateRetry.status,422);
    const rateRetryHtml=await rateRetry.text();
    assert.match(rateRetryHtml,/Choose a valid Eastern date and time/);
    assert.match(rateRetryHtml,/name="member_price" value="\$303\.25"/);
    assert.match(rateRetryHtml,/name="sponsor_price" value="\$499\.00"/);
    assert.match(rateRetryHtml,/name="opens_at"[^>]*value="2026-12-08T09:30"/);
    assert.match(rateRetryHtml,/<dt>Member<\/dt><dd>\$290\.00<\/dd>/,'invalid edits do not change the stored prices');
    assert.equal((await webAction(billingView,adminCookie,{action:'membership-billing-toggle',enabled:'1'})).status,422,'do not enable without an opening time');
    assert.equal((await api('membership-billing-toggle',{enabled:true},staff.token)).status,403,'Level 4 cannot open online membership checkout');
    const annualQA = await verifiedAccount('annual-qa@example.test','Annual Profile QA');
    const annualCookie = await webSession('annual-qa@example.test');
    const accountView='view=profile';
    assert.equal((await webAction(accountView,annualCookie,{action:'membership-path-save',program:'member'})).status,303);
    const annualProfile = await (await fetch(base+'/index.php?'+accountView,{headers:{Cookie:annualCookie}})).text();
    assert.match(annualProfile,/\$290\.00 USD per year/);
    assert.doesNotMatch(annualProfile,/>Send application for review</);
    assert.equal((await webAction(accountView,annualCookie,{action:'annual-membership-request'})).status,422);
    const profileForm = new FormData();
    profileForm.set('csrf',annualProfile.match(/name="csrf" value="([a-f0-9]{64})"/)[1]);
    profileForm.set('action','application-profile-save');
    profileForm.set('phone','9545550110');
    profileForm.set('introduction','A fictitious introduction for application QA.');
    profileForm.set('photo',new Blob([execFileSync('php',['-r','imagepng(imagecreatetruecolor(20,20));'],{env,windowsHide:true})],{type:'image/png'}),'qa-profile.png');
    assert.equal((await fetch(base+'/index.php?'+accountView,{method:'POST',redirect:'manual',headers:{Cookie:annualCookie},body:profileForm})).status,303);
    assert.equal((await webAction(accountView,annualCookie,{action:'application-preferences-save',
        'application_interests[]':'Sunset painting','outings[]':'daughter',social_instagram:'https://www.instagram.com/waterfront.qa/'})).status,303);
    const review = await (await webRead(accountView,annualCookie)).text();
    assert.match(review,/Sunset painting/);
    assert.match(review,/With my daughter/);
    assert.match(review,/https:\/\/www.instagram.com\/waterfront.qa\//);
    assert.doesNotMatch(await (await webRead(accountView,memberCookie)).text(),/Sunset painting/);
    assert.equal((await webAction(accountView,annualCookie,{action:'annual-membership-request'})).status,303);
    const membershipRequest=cli(['-r','require "src/bootstrap.php"; $q=connectClub()->prepare("SELECT id FROM club_membership_requests WHERE user_id=?"); $q->execute([$argv[1]]); echo $q->fetchColumn();',annualQA.user.id]);
    const queueView='view=operations&section=membership&q=annual-qa';
    const reviewQueue=await (await webRead(queueView,adminCookie)).text();
    assert.match(reviewQueue,/Annual Profile QA/);
    assert.match(reviewQueue,/In review/);
    assert.doesNotMatch(reviewQueue,/A fictitious introduction|application-photo/);
    const dossier=await (await webRead(queueView+'&person='+annualQA.user.id,adminCookie)).text();
    assert.match(dossier,/A fictitious introduction/);
    assert.match(dossier,/Authorize annual payment/);
    assert.equal((await webRead(queueView+'&person='+annualQA.user.id,annualCookie)).status,403);
    assert.equal((await webAction('view=operations&section=membership',adminCookie,{action:'annual-membership-approve',request:membershipRequest})).status,303);
    const approvedAnnual = await (await fetch(base+'/index.php?'+accountView,{headers:{Cookie:annualCookie}})).text();
    assert.match(approvedAnnual,/Membership statements/);
    assert.match(approvedAnnual,/Waiting for checkout/);
    assert.match(approvedAnnual,/data-state="unscheduled"/);
    assert.match(approvedAnnual,/No payment is due yet\. Your approved price is reserved/);
    assert.doesNotMatch(approvedAnnual,/wf-table-wrap[^>]+Membership statements/);
    assert.doesNotMatch(approvedAnnual,/>Pay annual membership</);
    assert.doesNotMatch(approvedAnnual,/Continue my application|Send application for review/);
    const approvedHome=await (await webRead('view=home',annualCookie)).text();
    assert.match(approvedHome,/Membership Status[\s\S]*Application approved[\s\S]*Waiting for payment to open/);
    assert.doesNotMatch(approvedHome,/Club shortcuts|Featured experience|Pay annual membership/);
    // Separate the synthetic signup/authorization scenario from the large
    // operations suite that also uses the exact same loopback IP.
    cli(['-r','require "src/bootstrap.php"; $stmt=connectClub()->prepare("DELETE FROM club_limits WHERE bucket=?"); $stmt->execute([hash("sha256","write-ip|127.0.0.1|".(intdiv(time(),300)*300))]);']);
    const websiteRequest = cli(['-r','require "src/bootstrap.php"; $db=connectClub(); $id=Club::issueId(); $contact=WebsiteRequests::contact(["name"=>"Local Interest QA","email"=>"interest@example.test","phone"=>"9545550118","consent"=>"1","interests"=>["waterfront-brunch"]]); $queue=(new Club($db, sendClubLink(...)))->websiteRequests(); $queue->submit($id,["county"=>"Palm Beach","city"=>"West Palm Beach"],$contact); $queue->submit($id,["county"=>"Palm Beach","city"=>"West Palm Beach"],$contact); echo $id;']);
    const requestView = 'view=home';
    const adminRequests = await (await fetch(base+'/index.php?'+requestView,{headers:{Cookie:adminCookie}})).text();
    assert.match(adminRequests,/Website requests/);
    assert.equal((adminRequests.match(/name="request" value="[^"]+"/g) || []).length,2,'duplicate source submissions create one row with two actions');
    assert.match(adminRequests,/Local Interest QA/);
    assert.match(adminRequests,/West Palm Beach · Palm Beach/);
    assert.match(adminRequests,/Brunch on the water/);
    assert.doesNotMatch(await (await fetch(base+'/index.php?'+requestView,{headers:{Cookie:memberCookie}})).text(),/interest@example\.test/);
    const requestAction = (cookie, transition) => webAction(requestView,cookie,{action:'website-interest-transition',request:websiteRequest,transition});
    assert.equal((await requestAction(memberCookie,'review')).status,403);
    assert.equal((await requestAction(adminCookie,'review')).headers.get('location'),'index.php?view=home&requests=reviewed#website-requests');
    assert.equal((await requestAction(adminCookie,'review')).status,409);
    assert.equal((await requestAction(adminCookie,'archive')).headers.get('location'),'index.php?view=home&requests=archived#website-requests');
    assert.match(await (await fetch(base+'/index.php?'+requestView+'&requests=archived',{headers:{Cookie:adminCookie}})).text(),/Local Interest QA/);
    assert.equal((await requestAction(adminCookie,'restore')).headers.get('location'),'index.php?view=home&requests=reviewed#website-requests');
    const usersView='view=operations&section=users&tab=members';
    const onboardingRecord = usersView+'&person='+dashboard.user.id;
    cli(['-r','require "src/bootstrap.php"; $db=connectClub(); $contact=WebsiteRequests::contact(["name"=>"QA Member","email"=>$argv[1],"phone"=>"9545550135","consent"=>"1","interests"=>["move-together","fresh-air"]]); (new Club($db,sendClubLink(...)))->websiteRequests()->submit(Club::issueId(),["city"=>"Sunrise","county"=>"Broward"],$contact);',signup.email]);
    const editPage=await (await webRead(onboardingRecord,adminCookie)).text();
    assert.match(editPage,/View profile/);
    assert.doesNotMatch(editPage,/Grant complimentary access/);
    const profilePage = await (await webRead('view=member-profile&member='+dashboard.user.id,adminCookie)).text();
    assert.match(profilePage,/Move together[\s\S]*Fresh air &amp; water/);
    assert.doesNotMatch(profilePage,/Brunch on the water/);
    assert.equal((await webRead(onboardingRecord,memberCookie)).status,403);
    const insightsView='view=operations&section=interest-insights';
    const interests=await webRead(insightsView+'&county=Broward',adminCookie);
    assert.equal(interests.status,200);
    const interestPage=await interests.text();
    assert.match(interestPage,/Interest Insights/);
    assert.match(interestPage,/Move together<\/span><strong>1 · 100\.0%/);
    assert.match(interestPage,/Partner proposal categories/);
    assert.doesNotMatch(interestPage,/interest@example\.test|9545550135/);
    assert.equal((await webRead(insightsView,memberCookie)).status,403);
    const editData={action:'user-contact-save',user:dashboard.user.id,name:signup.name,phone:'9545550114',county:'Broward',
        contact_email:'updated-contact@example.test',email:'should-not-change@example.test',role:'admin',return_tab:'members'};
    assert.equal((await webAction(onboardingRecord,adminCookie,{...editData,phone:'000'})).status,422);
    assert.equal((await api('user-contact-save',editData,staff.token)).status,403);
    assert.equal((await webAction(onboardingRecord,adminCookie,editData)).status,303);
    assert.match(await (await webRead(onboardingRecord,adminCookie)).text(),/\+1 \(954\) 555-0114/);
    assert.match(await (await webRead(usersView+'&q=updated-contact%40example.test',adminCookie)).text(),/mailto:updated-contact@example.test/);
    const identityAfter=await (await api('home',undefined,token)).json();
    assert.equal(identityAfter.user.email,signup.email);
    assert.equal(identityAfter.user.role,'member');
    const membershipView='view=operations&section=membership';
    const applicationPage=(await (await fetch(base+'/index.php?'+membershipView,{headers:{Cookie:adminCookie}})).text()).split('<main id="main"')[1];
    assert.match(applicationPage, /Membership requests[\s\S]*QA Member[\s\S]*Not submitted/);
    assert.doesNotMatch(applicationPage,/Approve for contract/);
    const memberReview=membershipView+'&person='+dashboard.user.id;
    assert.match(await (await webRead(memberReview,adminCookie)).text(),/Grant complimentary access/);
    assert.equal((await webAction(memberReview,adminCookie,{action:'courtesy-term-grant',...gift})).status,303);
    assert.equal((await api('courtesy-term-grant',gift,admin.token)).status,200,'repeat grant is idempotent');
    const memberAccess=await (await api('home',undefined,token)).json();
    assert.equal(memberAccess.user.status,'active');
    assert.equal(memberAccess.access_term.complimentary,true);
    assert.equal(memberAccess.access_term.state,'active');
    assert.equal(memberAccess.membership_offers.length,0,'a direct gift creates no financial offer');
    const activeProfile=await (await webRead('view=profile',memberCookie)).text();
    assert.match(activeProfile,/Membership active[\s\S]*Complimentary/);
    assert.doesNotMatch(activeProfile,/Continue my application|Send application for review|Membership payments: Closed/);
    assert.match(await (await webRead(membershipView+'&queue=history&q=QA%20Member',adminCookie)).text(),/QA Member[\s\S]*>Active</);
    assert.equal((await webAction('view=profile',memberCookie,{action:'photo-tag-preference',tag_opt_in:'1'})).status,303);
    const preserved=(await (await api('home',undefined,token)).json()).member_profile;
    assert.equal(preserved.bio,draftBio);
    assert.equal(preserved.area,'Sunrise');
    assert.equal((await webAction('view=profile',memberCookie,{action:'membership-renewal-request'})).status,303);
    assert.match(await (await fetch(base+'/index.php?view=profile',{headers:{Cookie:memberCookie}})).text(),/Renewal: Request received/);
    const requested=await (await api('home',undefined,token)).json();
    assert.equal(requested.access_term.ends_at,memberAccess.access_term.ends_at,'request alone cannot extend access');
    assert.equal((await api('membership-renewal-request',{},token)).status,200,'duplicate renewal is idempotent');
    const staffRenewals=(await (await api('operations',undefined,staff.token)).json()).membership_queue.renewals;
    assert.equal(staffRenewals.filter(row=>row.user_id===dashboard.user.id).length,1);
    assert.equal((await api('membership-review',{member:dashboard.user.id,kind:'renewal',decision:'offer_pending'},admin.token)).status,404,'manual review does not unlock contracts');
    const renewal={...gift,valid_through:easternLocal(new Date(Date.now()+720*86400000)).slice(0,10),from_queue:'1'};
    assert.equal((await api('courtesy-term-grant',renewal,staff.token)).status,403);
    const manualRenewal=await webAction(membershipView,adminCookie,{action:'courtesy-term-grant',...renewal});
    assert.equal(manualRenewal.status,303);
    assert.equal(manualRenewal.headers.get('location'),'index.php?view=member-profile&member='+dashboard.user.id+'#membership-dossier');
    const renewedProfile=await (await fetch(base+'/index.php?view=profile',{headers:{Cookie:memberCookie}})).text();
    assert.match(renewedProfile,/Renewal: Completed/);
    assert.match(renewedProfile,/Next term valid through/);
    const sponsor = await verifiedAccount('courtesy-sponsor@example.test','QA Courtesy Sponsor');
    const sponsorGift={...gift,member:sponsor.user.id,program:'sponsor'};
    assert.equal((await api('courtesy-term-grant',sponsorGift,admin.token)).status,409);
    assert.equal((await api('sponsor-profile-save',{organization:'QA Courtesy Studio',description:'Synthetic sponsor for the manual approval rehearsal.',website:'https://example.test/'},sponsor.token)).status,200);
    const sponsorsView='view=operations&section=sponsors';
    const pendingSponsor=await webRead(sponsorsView+'&tab=pending&q=Courtesy%20Studio',adminCookie);
    assert.equal(pendingSponsor.status,200);
    assert.match(await pendingSponsor.text(),/<h1>Sponsors &amp; Partners<\/h1>[\s\S]*QA Courtesy Studio/);
    assert.equal((await api('sponsor-profile-review',{member:sponsor.user.id,approve:true},admin.token)).status,200);
    assert.equal((await (await api('home',undefined,sponsor.token)).json()).sponsor_active,false,'approval does not silently grant a term');
    assert.match(await (await webRead(sponsorsView+'&tab=pending',adminCookie)).text(),/No matching sponsor profiles/);
    assert.match(await (await webRead(sponsorsView+'&tab=approved',adminCookie)).text(),/QA Courtesy Studio/);
    assert.equal((await webRead('view=operations&section=does-not-exist',adminCookie)).status,404);
    assert.doesNotMatch(await (await webRead(sponsorsView+'&person='+sponsor.user.id,adminCookie)).text(),/Grant complimentary access/);
    const sponsorReview=membershipView+'&person='+sponsor.user.id;
    assert.match(await (await webRead(sponsorReview,adminCookie)).text(),/Grant complimentary access/);
    assert.equal((await webAction(sponsorReview,adminCookie,{action:'courtesy-term-grant',...sponsorGift})).status,303);
    const sponsored=await (await api('home',undefined,sponsor.token)).json();
    assert.equal(sponsored.user.status,'active');
    assert.equal(sponsored.sponsor_active,true);
    assert.equal(sponsored.sponsor_term.complimentary,true);
    const sponsorCookie=await webSession('courtesy-sponsor@example.test');
    assert.equal((await webRead('view=guest-crm',sponsorCookie)).status,403);
    assert.equal((await webRead('view=guest-csv',memberCookie)).status,403);
    assert.match(await (await webRead('view=organization',sponsorCookie)).text(),/<h1>QA Courtesy Studio<\/h1>[\s\S]*Synthetic sponsor for the manual approval rehearsal/);
    assert.deepEqual(memberAccess.sponsor_directory,[]);
    assert((await (await api('home',undefined,token)).json()).sponsor_directory.some(p=>p.organization==='QA Courtesy Studio'));
    assert.equal((await (await api('home',undefined,token)).json()).member_region.county,'Broward');
    const partnerFixture = {account:sponsor.user.id,category:'dining-social',name:'QA Local Partner',summary:'Disposable local-only partner',
      area:'Broward',benefit:'QA benefit',website:'https://example.test/qa',logo_url:'',sort_order:1,status:'draft'};
    assert.equal((await api('partner-save',partnerFixture,staff.token)).status,403);
    const savedPartner = await api('partner-save',partnerFixture,admin.token);
    assert.equal(savedPartner.status,200);
    const partnerId = (await savedPartner.json()).partner;
    assert.match(partnerId,/^[a-f0-9]{32}$/);
    assert.equal((await (await api('home',undefined,token)).json()).partner_categories.find(c=>c.slug==='dining-social').partners.length,0);
    assert.match(await (await webRead('view=partners',memberCookie)).text(),/No partners listed yet/);
    assert.equal((await api('partner-save',{...partnerFixture,partner:partnerId,status:'published'},admin.token)).status,200);
    assert.equal((await (await api('home',undefined,token)).json()).partner_categories.find(c=>c.slug==='dining-social').partners[0].name,'QA Local Partner');
    const claim=await webAction('view=partners',memberCookie,{action:'partner-code-issue',partner:partnerId});
    assert.equal(claim.status,303);
    assert.match(claim.headers.get('location'),/view=my-benefits/);
    const wallet=await (await webRead('view=my-benefits',memberCookie)).text();
    const benefitCode=wallet.match(/WM-[A-F0-9]{10}/)?.[0];
    assert.ok(benefitCode);
    assert.match(wallet,/Ready to use/);
    const otherWallet=await (await webRead('view=my-benefits',sponsorCookie)).text();
    assert.match(otherWallet,/No codes claimed yet/);
    assert.ok(!otherWallet.includes(benefitCode),'Another member may not see this code');
    assert.equal((await webAction(sponsorsView,adminCookie,{action:'partner-code-redeem',code:benefitCode})).status,303);
    const sponsorDetails=sponsorsView+'&person='+sponsor.user.id+'&listing_editor=1';
    const integratedListing=await (await webRead(sponsorDetails,adminCookie)).text();
    assert.match(integratedListing,/QA Courtesy Studio[\s\S]*Edit member-facing listing[\s\S]*QA Local Partner/);
    assert.equal((await webRead('view=operations&section=partners&edit='+partnerId,adminCookie)).headers.get('location'),
        'index.php?view=operations&section=sponsors&person='+sponsor.user.id+'&listing_editor=1#partner-editor');
    assert.equal((await webRead('view=operations&section=partner-codes',adminCookie)).headers.get('location'),
        'index.php?view=operations&section=sponsors');
    assert.match(await (await webRead('view=my-benefits',memberCookie)).text(),/Used on/);
    assert.equal((await api('partner-code-redeem',{code:benefitCode},admin.token)).status,409);
    // Disposable local fixture only: no confirmed venue, ticket price, sale or production publication.
    const brunchStart = nextJanuaryWednesdayBrunch();
    const brunchEnd = new Date(brunchStart.getTime()+3*3600000);
    assert.equal(brunchStart.getUTCDay(),3,'launch brunch is on a Wednesday');
    assert.equal(brunchStart.getUTCMonth(),0,'launch brunch is in January');
    assert.equal(brunchEnd.getTime()-brunchStart.getTime(),3*3600000,'launch brunch lasts three hours');
    const draft = {title:'Waterfront Founding Brunch — local QA',category:'family',location:'Local QA venue — not confirmed',
      description:'Disposable launch-brunch test; no commercial booking or admission charge.',capacity:1,
      starts:easternLocal(brunchStart),ends:easternLocal(brunchEnd),
      deadline:easternLocal(new Date(brunchStart.getTime()-24*3600000))};
    assert.match(draft.starts,/T10:00$/,'local brunch starts at 10:00 AM ET');
    assert.match(draft.ends,/T13:00$/,'local brunch ends at 1:00 PM ET');
    assert.equal((await api('new-experience',draft,staff.token)).status,403);
    assert.equal((await api('new-experience',draft,admin.token)).status,200);
    const eventId = cli(['tests/gallery-fixture.php','event-id']);
    assert.match(eventId,/^[a-f0-9]{32}$/);
    assert.equal((await api('update-experience',{...draft,description:'Updated QA description',experience:eventId},staff.token)).status,403);
    assert.equal((await api('update-experience',{...draft,description:'Updated QA description',experience:eventId},admin.token)).status,200);
    const editedDraft = await (await api('operations',undefined,admin.token)).json();
    assert.equal(editedDraft.experiences.find(item=>item.id===eventId).description,'Updated QA description');
    assert.equal(editedDraft.experiences.find(item=>item.id===eventId).title,draft.title);
    assert.equal((await api('duplicate-experience',{experience:eventId},staff.token)).status,403);
    const duplicate = await api('duplicate-experience',{experience:eventId},admin.token);
    assert.equal(duplicate.status,200);
    const copiedId = (await duplicate.json()).experience;
    const copied = (await (await api('operations',undefined,admin.token)).json()).experiences.find(item=>item.id===copiedId);
    assert.equal(copied.status,'draft');
    assert.equal((await api('archive-experience',{experience:copied.id},admin.token)).status,200);
    assert.equal((await api('publish-experience',{experience:copied.id},admin.token)).status,409);
    const afterArchive = await (await api('operations',undefined,admin.token)).json();
    assert(!afterArchive.experiences.some(item=>item.id===copied.id));
    assert(afterArchive.archived_experiences.some(item=>item.id===copied.id));
    assert.equal((await api('restore-experience',{experience:copied.id},admin.token)).status,200);
    assert((await (await api('operations',undefined,admin.token)).json()).experiences.some(item=>item.id===copied.id));
    assert.equal((await (await api('home',undefined,token)).json()).experiences.length,0);
    assert.equal((await api('publish-experience',{experience:eventId},admin.token)).status,200);
    assert.equal((await api('archive-experience',{experience:eventId},admin.token)).status,409);
    assert.equal((await api('update-experience',{...draft,experience:eventId},admin.token)).status,409);
    const publishedHome = await (await api('home',undefined,token)).json();
    assert.equal(publishedHome.experiences[0].id,eventId);
    assert.equal(publishedHome.experiences[0].title,draft.title);
    assert.equal((await (await api('home',undefined,staff.token)).json()).experiences.length,0,'staff must not receive the member event feed');
    assert.equal((await (await api('home')).json()).experiences.length,0);
    assert.equal((await (await api('reserve',{experience:eventId},token)).json()).status,'confirmed');
    assert.equal((await (await api('reserve',{experience:eventId},guest.token)).json()).status,'waitlist');
    assert.equal((await api('cancel-rsvp',{experience:eventId},token)).status,200);
    const guestHome = await (await api('home',undefined,guest.token)).json();
    assert.equal(guestHome.reservations[0].status,'confirmed');
    const rosterPage='view=operations&section=events&details='+eventId+'&tab=guests';
    const scheduledRoster=await (await webRead(rosterPage,adminCookie)).text();
    assert.match(scheduledRoster,/Check-in opens/);
    assert.doesNotMatch(scheduledRoster,/name="action" value="check-in"/);
    assert.equal((await webRead('view=operations&section=roster&event='+eventId,adminCookie)).headers.get('location'),
        'index.php?view=operations&section=events&details='+eventId+'&tab=guests#roster-results');
    assert.equal((await webRead('view=operations&section=events&details=missing&tab=guests',adminCookie)).status,404);
    assert(guestHome.notices.some(n=>n.kind==='waitlist_promoted'));
    const arrival = {experience:eventId,reservation:guestHome.reservations[0].id};
    assert.equal((await api('check-in',arrival,guest.token)).status,403);
    assert.equal((await api('check-in',arrival,staff.token)).status,403);
    assert.equal((await api('staff-assignment',{experience:eventId,staff:staff.user.id,assigned:true},token)).status,403);
    assert.equal((await api('staff-assignment',{experience:eventId,staff:staff.user.id,assigned:true},admin.token)).status,200);
    assert.equal((await api('staff-assignment',{experience:eventId,staff:staff.user.id,assigned:true},admin.token)).status,200);
    const assigned = await (await api('operations',undefined,staff.token)).json();
    assert.equal(assigned.overview,null);
    assert.deepEqual(assigned.experiences.map(item=>item.id),[eventId]);
    const staffRoster = await api('roster',undefined,staff.token,{experience:eventId});
    assert.equal(staffRoster.status,200);
    assert.equal((await staffRoster.json()).attendees.length,1);
    assert.equal((await api('roster',undefined,token,{experience:eventId})).status,403);
    assert.equal((await api('staff-assignment',{experience:eventId,staff:staff.user.id,assigned:false},admin.token)).status,200);
    assert.equal((await api('roster',undefined,staff.token,{experience:eventId})).status,403);
    assert.equal((await api('staff-assignment',{experience:eventId,staff:staff.user.id,assigned:true},admin.token)).status,200);
    assert.equal((await api('check-in',arrival,staff.token)).status,409);
    cli(['tests/gallery-fixture.php','open-check-in']);
    assert.equal((await api('check-in',arrival,staff.token)).status,200);
    assert.equal((await api('check-in',arrival,staff.token)).status,409);
    assert.match(await (await webRead(rosterPage,adminCookie)).text(),/Arrival recorded/);
    assert((await (await api('home',undefined,guest.token)).json()).reservations[0].checked_in_at);

    const manualDraft={...draft,title:'Local courtesy tiers QA',capacity:2};
    assert.equal((await api('new-experience',manualDraft,admin.token)).status,200);
    const manualId=(await (await api('operations',undefined,admin.token)).json()).experiences.find(e=>e.title===manualDraft.title).id;
    for (const name of ['QA Member Seat','QA Sponsor Seat']) {
        assert.equal((await api('ticket-draft-configure',{experience:manualId,kind:'type',name,price:'$25.00'},admin.token)).status,200);
    }
    assert.equal((await api('ticket-draft-configure',{experience:manualId,kind:'stage',name:'Manual allocation',
        starts:easternLocal(new Date(brunchStart.getTime()-48*3600000)),ends:draft.deadline,discount:0},admin.token)).status,200);
    const tierRows=JSON.parse(cli(['-r','require "src/bootstrap.php"; $d=connectClub(); $q=$d->prepare("SELECT t.id,s.id AS stage,t.name FROM club_event_ticket_types t JOIN club_event_ticket_stages s ON s.experience_id=t.experience_id WHERE t.experience_id=?"); $q->execute([$argv[1]]); echo json_encode($q->fetchAll());',manualId]));
    assert.equal(tierRows.length,2);
    for (const tier of tierRows) {
        assert.equal((await api('ticket-draft-configure',{experience:manualId,kind:'inventory',ticket_type:tier.id,stage:tier.stage,quantity:1},admin.token)).status,200);
    }
    assert.equal((await api('publish-experience',{experience:manualId},admin.token)).status,409,'tiered draft cannot be published in free RSVP mode');
    assert.equal((await api('publish-manual-experience',{experience:manualId},staff.token)).status,403);
    const eventsView='view=operations&section=events';
    assert.match(await (await webRead(eventsView+'&details='+manualId,adminCookie)).text(),/Publish for manual admissions/);
    const ticketView=eventsView+'&details='+manualId+'&tab=tickets';
    const draftTicketHtml=await (await webRead(ticketView,adminCookie)).text();
    assert.ok(['Add ticket type','Add sales stage','Set allocation','QA Member Seat','Manual allocation'].every(text=>draftTicketHtml.includes(text)));
    const ticketSave=await webAction(ticketView,adminCookie,{action:'ticket-draft-configure',experience:manualId,
        kind:'inventory',ticket_type:tierRows[0].id,stage:tierRows[0].stage,quantity:1});
    assert.equal(ticketSave.status,303);
    assert.match(ticketSave.headers.get('location'),/tab=tickets#experience-tickets$/);
    assert.equal((await webAction(eventsView,adminCookie,{action:'publish-manual-experience',experience:manualId})).status,303);
    const publishedTicketHtml=await (await webRead(ticketView,adminCookie)).text();
    assert.ok(publishedTicketHtml.includes('Ticket configuration is read-only'));
    assert.ok(!publishedTicketHtml.includes('Save inventory'));
    assert.equal((await api('reserve',{experience:manualId},token)).status,409,'manual admissions have no member self-booking');
    const memberTier=tierRows.find(t=>t.name==='QA Member Seat');
    const sponsorTier=tierRows.find(t=>t.name==='QA Sponsor Seat');
    const pass={experience:manualId,member:dashboard.user.id,allocation:memberTier.id+':'+memberTier.stage};
    assert.equal((await api('complimentary-ticket',pass,staff.token)).status,403);
    assert.equal((await webAction(eventsView,adminCookie,{action:'complimentary-ticket',...pass})).status,303);
    assert.equal((await api('complimentary-ticket',pass,admin.token)).status,200,'repeat issue is idempotent');
    assert.equal((await api('complimentary-ticket',{...pass,member:guest.user.id},admin.token)).status,409,'allocation caps apply');
    assert.equal((await api('complimentary-ticket',{...pass,member:sponsor.user.id,allocation:sponsorTier.id+':'+sponsorTier.stage},admin.token)).status,200);
    const courtesyReservation=(await (await api('home',undefined,token)).json()).reservations.find(r=>r.experience_id===manualId);
    assert.equal(Number(courtesyReservation.complimentary),1);
    assert.equal(courtesyReservation.ticket_type,'QA Member Seat');
    const confirmations=await (await webRead('view=home&total=confirmed',adminCookie)).text();
    assert.match(confirmations,/id="club-totals" open/);
    assert.ok(confirmations.includes('details='+manualId+'&amp;tab=guests#roster-results'));
    assert.match(confirmations,/QA Courtesy Sponsor/);
    const myEvents=await (await fetch(base+'/index.php?view=mine',{headers:{Cookie:memberCookie}})).text();
    assert.match(myEvents,/<summary>Complimentary ticket<\/summary><code>[a-f0-9]{32}<\/code>[^<]*QA Member Seat/);
    const hostedView='view=hosted-experiences';
    const hostTitle='Local QA sponsor workshop';
    const hostNow=Date.now();
    cli(['-r','require "src/bootstrap.php"; $q=connectClub()->prepare("UPDATE club_membership_paths SET vendor_title=?,vendor_plan=?,vendor_price=? WHERE user_id=?"); $q->execute(["QA & Sponsor Idea","Sample plan <private>","QA price",$argv[1]]);',sponsor.user.id]);
    const guided=await (await webRead(hostedView+'&draft=intake',sponsorCookie)).text();
    assert.match(guided,/How to propose an experience/);
    assert.match(guided,/value="QA &amp; Sponsor Idea"/);
    assert.match(guided,/Sample plan &lt;private&gt;/);
    const hostDraft={title:hostTitle,
        description:'An isolated test proposal.',category:'solo',location:'Test venue',street_address:'10 Example Street, Test City, FL',capacity:'12',
        starts:easternLocal(new Date(hostNow+45*60000)),ends:easternLocal(new Date(hostNow+180*60000)),
        deadline:easternLocal(new Date(hostNow+30*60000))};
    assert.match(guided,/name="street_address"[^>]*data-wf-address/);
    assert.doesNotMatch(guided,/name="street_address"[^>]*required/);
    assert.match(guided,/name="experience_gallery\[\]"[^>]*multiple/);
    const hostForm=new FormData();
    const hostCsrf=guided.match(/name="csrf" value="([a-f0-9]{64})"/)[1];
    for (const [key,val] of Object.entries({action:'host-experience-save',csrf:hostCsrf,...hostDraft})) hostForm.set(key,val);
    const hostPhoto=new Blob([execFileSync('php',['-r','imagepng(imagecreatetruecolor(20,20));'],{env,windowsHide:true})],{type:'image/png'});
    hostForm.set('experience_cover',hostPhoto,'cover.png');
    for (let i=1;i<=10;i++) hostForm.append('experience_gallery[]',hostPhoto,'listing-'+i+'.png');
    const hosted=await fetch(base+'/index.php?'+hostedView,{method:'POST',redirect:'manual',headers:{Cookie:sponsorCookie},body:hostForm});
    assert.equal(hosted.status,303);
    const hostEventId=new URL(hosted.headers.get('location'),base).searchParams.get('saved');
    assert.match(hostEventId,/^[a-f0-9]{32}$/);
    const listingPhoto='view=experience-photo&id='+hostEventId+'&slot=10';
    assert.equal((await webRead(listingPhoto,memberCookie)).status,404);
    const draftPhoto=await webRead(listingPhoto,sponsorCookie);
    assert.equal(draftPhoto.headers.get('content-type'),'image/jpeg');
    assert.match(draftPhoto.headers.get('cache-control'),/no-store/);
    assert.equal((await webRead(hostedView,memberCookie)).status,403);
    assert.equal((await webRead(hostedView+'&event='+eventId,sponsorCookie)).status,403);
    assert.equal((await webAction(hostedView,sponsorCookie,{action:'host-experience-submit',experience:hostEventId})).status,303);
    const sponsorReviewHome=await (await webRead('view=home',sponsorCookie)).text();
    assert.match(sponsorReviewHome,/Your experience proposals[\s\S]*Local QA sponsor workshop[\s\S]*In Waterfront review/);
    assert.doesNotMatch(sponsorReviewHome,/Guest list &amp; check-in/);
    const adminReviewHome=await (await webRead('view=home',adminCookie)).text();
    assert.match(adminReviewHome,/<span class="wf-home-queue-count">1<\/span>\s*<span><strong>Sponsor proposals/);
    const filteredEvents=await (await webRead(eventsView+'&mode=list&host=sponsors',adminCookie)).text();
    assert.match(filteredEvents,/QA Courtesy Studio[\s\S]*Awaiting Waterfront review/);
    assert.ok(filteredEvents.includes(hostTitle) && !filteredEvents.includes(draft.title));
    const reviewList=await (await webRead(eventsView+'&mode=list&host=sponsors&status=review',adminCookie)).text();
    assert.match(reviewList,/Proposals awaiting review <span class="wf-user-badge">1/);
    assert.match(reviewList,/Submitted \(ET\)/);
    assert.equal((await webAction(eventsView,adminCookie,{action:'publish-experience',experience:hostEventId})).status,303);
    assert.equal((await webRead(listingPhoto,memberCookie)).status,200);
    const journalPage=await (await webRead('view=experiences&details='+hostEventId,memberCookie)).text();
    assert.equal((journalPage.match(/data-wf-photo=/g)??[]).length,11);
    assert.ok(journalPage.includes('data-wf-map=') && journalPage.includes('maps/dir/?api=1'));
    assert.equal((await (await api('reserve',{experience:hostEventId},guest.token)).json()).status,'confirmed');
    const liveView=eventsView+'&details='+hostEventId;
    const published=await (await webRead(liveView,adminCookie)).text();
    assert.match(published,/Edit published experience/);
    const revision=published.match(/name="revision" value="([a-f0-9]{64})"/)?.[1];
    assert.ok(revision);
    assert.equal((await webAction(liveView,adminCookie,{action:'update-published-host-experience',experience:hostEventId,
        ...hostDraft,location:'Updated sponsor venue',revision,confirm_logistics:'1'})).status,303);
    const admissionPage=await (await webRead(liveView+'&tab=tickets',adminCookie)).text();
    assert.match(admissionPage,/Confirmed RSVPs<\/dt><dd>1/);
    assert.match(admissionPage,/Online ticket sales are not available/);
    const hostRosterView=hostedView+'&event='+hostEventId;
    const hostRoster=await (await webRead(hostRosterView,sponsorCookie)).text();
    const hostTicket=hostRoster.match(/name="reservation" value="([a-f0-9]{32})"/)?.[1];
    assert.ok(hostTicket);
    if (process.argv.includes('--browser')) {
        const { testRosterActionInBrowser } = await import('./member-community-checks.mjs');
        await testRosterActionInBrowser({base,origin,cookie:sponsorCookie,view:hostRosterView,dir});
    }
    assert.equal((await webAction(hostRosterView,sponsorCookie,{action:'check-in',experience:hostEventId,reservation:hostTicket})).status,303);
    assert.match(await (await webRead(eventsView+'&details='+hostEventId+'&tab=guests',adminCookie)).text(),/Arrival recorded/);
    const organizerCheckout='https://tickets.example.org/book?event=1&offer=2';
    const organizerTitle='QA Organizer Wellness Session';
    const organizerDraft={...hostDraft,title:organizerTitle,starts:easternLocal(new Date(hostNow+55*60000)),organizer_checkout:organizerCheckout,
        street_address:'10 Example Street, Miami Beach, FL',
        organizer_contact_kind:'whatsapp',organizer_contact:'(305) 555-0101'};
    const organizerSaved=await webAction(hostedView,sponsorCookie,{action:'host-experience-save',...organizerDraft});
    assert.equal(organizerSaved.status,303);
    const organizerId=new URL(organizerSaved.headers.get('location'),base).searchParams.get('saved');
    assert.match(organizerId,/^[a-f0-9]{32}$/);
    const organizerMember='view=experiences&details='+organizerId;
    const organizerAdmin=eventsView+'&details='+organizerId;
    assert.doesNotMatch(await (await webRead(organizerMember,memberCookie)).text(),/Buy with the organizer/);
    assert.equal((await webAction(hostedView,sponsorCookie,{action:'host-experience-submit',experience:organizerId})).status,303);
    const organizerReview=await (await webRead(organizerAdmin,adminCookie)).text();
    assert.match(organizerReview,/Open checkout at tickets\.example\.org/);
    assert.match(organizerReview,/Publish with organizer registration/);
    assert.doesNotMatch(organizerReview,/Publish free RSVP/);
    const organizerRevision=organizerReview.match(/name="organizer_revision" value="([a-f0-9]{64})"/)?.[1];
    assert.ok(organizerRevision);
    assert.equal((await webAction(organizerAdmin,adminCookie,{action:'publish-organizer-experience',experience:organizerId,
        organizer_revision:organizerRevision})).status,303);
    const organizerDetail=await (await webRead(organizerMember,memberCookie)).text();
    assert.match(organizerDetail,/href="https:\/\/tickets\.example\.org\/book\?event=1&amp;offer=2" target="_blank" rel="noopener noreferrer"/);
    assert.match(organizerDetail,/https:\/\/wa\.me\/13055550101/);
    assert.match(organizerDetail,/Opening a link does not confirm your place/);
    assert.match(organizerDetail,/I paid the organizer/);
    assert.doesNotMatch(await (await webRead(organizerMember,sponsorCookie)).text(),/I paid the organizer/);
    const easternDay = new Intl.DateTimeFormat('en-US',{weekday:'short',timeZone:'America/New_York'});
    const weekView = 'view=week&offset=' + (easternDay.format(hostNow)==='Sun' && easternDay.format(hostNow+55*60000)==='Mon' ? 1 : 0);
    const weekCard = async cookie => (await (await webRead(weekView,cookie)).text())
        .split('data-event="'+organizerId+'"')[1]?.split('</article>')[0];
    assert.match(await weekCard(memberMobileCookie),/I’m interested/);
    assert.equal((await webAction(organizerMember,memberMobileCookie,{action:'experience-interest',experience:organizerId,checked:'1'})).status,303);
    assert.match(await weekCard(memberCookie),/Remove from interests/);
    assert.doesNotMatch(await weekCard(sponsorCookie),/Remove from interests/);
    assert.equal((await api('experience-interest',{experience:organizerId,checked:true},admin.token)).status,403);
    assert.equal((await api('experience-interest',{experience:organizerId,checked:true},staff.token)).status,403);
    assert.equal((await api('experience-interest',{experience:'0'.repeat(32),checked:true},token)).status,404);
    assert.deepEqual(Object.keys(appTabs(await (await webRead(weekView,memberMobileCookie)).text())),['home','community','profile','experiences','week']);
    assert.deepEqual(Object.keys(appTabs(await (await appEntry(sponsor.token)).text())),['home','community','profile','experiences','hosted-experiences']);
    assert.doesNotMatch(await (await webRead('view=mine',memberCookie)).text(),/QA Organizer Wellness Session/);
    const organizerRoster=hostedView+'&event='+organizerId;
    assert.match(await (await webRead(organizerRoster,sponsorCookie)).text(),/Invite returning guests/);
    assert.equal((await webAction(organizerRoster,sponsorCookie,{action:'invite-previous-guests',experience:organizerId,source:hostEventId,'guests[]':guest.user.id})).status,303);
    const invitedHome=await (await api('home',undefined,guest.token)).json();
    assert.equal(invitedHome.host_invitations[0].id,organizerId);
    assert.match(await (await webRead(organizerRoster,sponsorCookie)).text(),/0 confirmed/);
    const personalTicket={action:'external-ticket',experience:organizerId,checked:'1'};
    const ticketSaved=await webAction(organizerMember,memberMobileCookie,personalTicket);
    assert.equal(ticketSaved.status,303);
    assert.match(ticketSaved.headers.get('location'),/view=experiences&details=/);
    assert.match(await weekCard(memberCookie),/My plans · ticket noted/);
    assert.match(await weekCard(memberCookie),/Organizer ticket page/);
    assert.doesNotMatch(await weekCard(sponsorCookie),/marked by you/);
    const bookedPage=await (await webRead(organizerMember,memberCookie)).text();
    assert.match(bookedPage,/Undo ticket note/);
    assert.ok(bookedPage.includes('view=week&amp;offset='+weekView.split('=')[2]+'#week-'+organizerId));
    assert.match(await (await webRead('view=mine',memberCookie)).text(),/My plans · private note/);
    assert.doesNotMatch(await (await webRead(organizerRoster,sponsorCookie)).text(),/Awaiting organizer confirmation/);
    assert.equal((await webAction(organizerMember,memberCookie,{...personalTicket,checked:'0'})).status,303);
    assert.match(await weekCard(memberCookie),/Remove from interests/);
    assert.equal((await webAction(organizerMember,memberCookie,{action:'request-organizer-confirmation',experience:organizerId})).status,303);
    assert.match(await (await webRead('view=mine',memberCookie)).text(),/Awaiting organizer confirmation/);
    assert.match(await weekCard(memberMobileCookie),/Awaiting organizer confirmation/);
    const organizerRequested=await (await webRead(organizerRoster,sponsorCookie)).text();
    assert.match(organizerRequested,/Awaiting organizer confirmation/);
    assert.doesNotMatch(organizerRequested,/test-local@example\.test/);
    const organizerTicket=organizerRequested.match(/name="reservation" value="([a-f0-9]{32})"/)?.[1];
    assert.ok(organizerTicket);
    assert.equal((await webAction(organizerMember,memberCookie,{action:'report-external-payment',experience:organizerId})).status,303);
    assert.match(await (await webRead('view=mine',memberCookie)).text(),/Payment reported · awaiting verification/);
    const paymentRoster=await (await webRead(organizerRoster,sponsorCookie)).text();
    assert.match(paymentRoster,/Payment reported/);
    assert.match(paymentRoster,/Verify payment &amp; confirm/);
    assert.match(paymentRoster,/0 confirmed/);
    assert.equal((await webAction(organizerRoster,sponsorCookie,{action:'verify-organizer-payment',experience:organizerId,reservation:organizerTicket})).status,303);
    assert.match(await (await webRead('view=mine',memberCookie)).text(),/Payment verified by organizer/);
    assert.match(await weekCard(memberMobileCookie),/Payment verified by organizer/);
    assert.doesNotMatch(await weekCard(memberMobileCookie),/Paid|Remove from interests/);
    assert.equal((await webAction(organizerRoster,sponsorCookie,{action:'check-in',experience:organizerId,reservation:organizerTicket})).status,303);
    const organizerAdmissions=await (await webRead(organizerAdmin+'&tab=tickets',adminCookie)).text();
    assert.match(organizerAdmissions,/Confirmed by organizer<\/dt><dd>1/);
    assert.match(organizerAdmissions,/Checked in<\/dt><dd>1/);
    assert.match(organizerAdmissions,/Guests pay the organizer directly/);
    assert.equal((await api('community-location',{city:'Miami'},sponsor.token)).status,200);
    assert.equal((await api('sponsor-follow',{sponsor:sponsor.user.id,enabled:true},token)).status,200);
    const homeMap=await (await webRead('view=home',memberCookie)).text();
    assert.match(homeMap,/id="my-calendar"/);
    assert.match(homeMap,/id="community"/);
    const places=JSON.parse(homeMap.match(/data-map="([^"]+)"/)[1].replaceAll('&quot;','"').replaceAll('&amp;','&'));
    assert.equal(places.profiles.find(p=>p.name===organizerTitle).city,'Miami Beach');
    assert.ok(places.profiles.find(p=>p.name===organizerTitle).following);
    assert.ok(places.unplaced.some(p=>p.name===hostTitle));
    assert.doesNotMatch(JSON.stringify(places),/Example Street|tickets\.example|@example\.test/);
    assert.doesNotMatch(pendingHome,/id="wf-map"/);
    if (process.argv.includes('--browser')) {
        const { chromium } = await import('playwright');
        const browser = await chromium.launch({executablePath:process.env.WATERFRONT_QA_CHROME || undefined});
        cli(['-r','require "src/bootstrap.php"; $q=connectClub()->prepare("DELETE FROM club_limits WHERE bucket=?"); $q->execute([hash("sha256","auth-ip|127.0.0.1|".(intdiv(time(),900)*900))]);']);
        const staffDashboardCookie=await webSession('staff@example.test');
        const checkPanel = async (cookie, viewport, check) => {
            const context = await browser.newContext({viewport,reducedMotion:'reduce'});
            try {
                const separator = cookie.indexOf('=');
                await context.addCookies([{url:origin,name:cookie.slice(0,separator),value:cookie.slice(separator+1)}]);
                const page = await context.newPage();
                const errors = [];
                page.on('pageerror', error => errors.push(error.message));
                await check(page);
                assert.deepEqual(errors,[]);
            } finally { await context.close(); }
        };
        try {
            for (const viewport of [{width:320,height:740},{width:390,height:844},{width:1440,height:900}]) {
                await checkPanel(sponsorCookie,viewport,async page => {
                    await page.goto(base+'/index.php?view=home',{waitUntil:'domcontentloaded'});
                    const workspace=page.locator('.wf-home');
                    await workspace.getByRole('heading',{name:'Your sponsor workspace'}).waitFor();
                    await assertPrimary(workspace.getByRole('link',{name:'Manage Experiences',exact:true}));
                    const sponsorShortcuts=workspace.getByRole('navigation',{name:'Club shortcuts'});
                    assert.deepEqual(await sponsorShortcuts.getByRole('link').allTextContents(),['Hosted Experiences','My Organization','Club Experiences','Sponsor Membership']);
                    await workspace.getByRole('heading',{name:hostTitle,exact:true}).waitFor();
                    await assertPrimary(workspace.getByRole('link',{name:'Guest list & check-in'}));
                    assert.match(await workspace.getByRole('link',{name:'Guest list & check-in'}).getAttribute('href'),new RegExp('event='+hostEventId+'#roster-results$'));
                    assert.equal(await workspace.getByRole('navigation',{name:'Review queues'}).count(),0);
                    await page.mouse.move(0,0);
                    await page.evaluate(()=>{document.activeElement?.blur();window.scrollTo(0,0);});
                    await page.screenshot({path:join(dir,'dashboard-sponsor-'+viewport.width+'.png'),animations:'disabled'});
                    await page.goto(base+'/index.php?'+hostedView,{waitUntil:'domcontentloaded'});
                    const hostedHeader=page.locator('.wf-page-intro');
                    await assertPrimary(hostedHeader.getByRole('link',{name:'New proposal'}));
                    assert.ok(await page.locator('#hosted-table').evaluate(el=>!!(el.compareDocumentPosition(document.querySelector('#host-experience-guide')) & Node.DOCUMENT_POSITION_FOLLOWING)));
                    await page.locator('tr').filter({hasText:hostTitle}).getByRole('link',{name:'Guest list & check-in'}).click();
                    await page.getByRole('heading',{name:hostTitle,exact:true,level:2}).waitFor();
                    assert.equal(await page.getByText('Arrival recorded',{exact:true}).count(),1);
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.getByText('How to propose an experience',{exact:true}).click();
                    assert.ok(await page.getByRole('link',{name:'Start a draft'}).isVisible());
                    await page.getByText('Propose an experience',{exact:true}).click();
                    assert.ok(await page.getByRole('button',{name:'Save as draft'}).isVisible());
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.goto(base+'/index.php?view=organization',{waitUntil:'domcontentloaded'});
                    const profile=page.getByRole('region',{name:'Sponsor profile',exact:true});
                    await page.getByRole('heading',{name:'QA Courtesy Studio',level:1}).waitFor();
                    await assertPrimary(page.locator('.wf-portrait-primary'));
                    assert.equal(await profile.getByRole('link',{name:'Visit website'}).getAttribute('href'),'https://example.test/');
                    await profile.getByRole('heading',{name:'Sponsor profile',exact:true}).waitFor();
                    assert.match(await profile.locator('dl > div').filter({hasText:'Profile review'}).innerText(),/Approved/);
                    assert.match(await profile.locator('dl > div').filter({hasText:'Sponsor access'}).innerText(),/Active/);
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.screenshot({path:join(dir,'sponsor-organization-'+viewport.width+'.png'),animations:'disabled'});
                    await page.getByRole('link',{name:'Edit profile',exact:true}).click();
                    await assertPrimary(profile.getByRole('button',{name:'Send updated profile for review'}));
                    await page.getByRole('link',{name:'My profile',exact:true}).click();
                    await page.getByRole('link',{name:'Preview profile',exact:true}).waitFor();
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.screenshot({path:join(dir,'level5-sponsor-'+viewport.width+'.png'),animations:'disabled',fullPage:true});
                });
                await checkPanel(memberCookie,viewport,async page => {
                    await page.goto(base+'/index.php?'+organizerMember,{waitUntil:'domcontentloaded'});
                    const channels=page.getByRole('region',{name:'Organizer registration'});
                    await channels.getByText('Arrival recorded.',{exact:true}).waitFor();
                    assert.equal(await channels.getByRole('link',{name:'Contact the organizer on WhatsApp'}).getAttribute('href'),'https://wa.me/13055550101');
                    assert.equal(await channels.getByRole('link',{name:'Buy with the organizer'}).count(),0);
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                });
                await checkPanel(adminCookie,viewport,async page => {
                    await page.goto(base+'/index.php?view=home&requests=reviewed',{waitUntil:'domcontentloaded'});
                    const home=page.locator('.wf-home');
                    await assertPrimary(home.getByRole('link',{name:'Manage experiences'}));
                    const queues=home.getByRole('navigation',{name:'Review queues'});
                    assert.equal(await queues.getByRole('link').count(),3);
                    assert.ok((await queues.boundingBox()).y<340);
                    assert.equal(await home.locator('img').count(),0);
                    await page.screenshot({path:join(dir,'dashboard-admin-'+viewport.width+'.png'),animations:'disabled'});
                    await assertContrast(page.getByRole('link',{name:'Experience list',exact:true}));
                    await assertNavContrast(page,'Website request status');
                    const requestButton = page.getByRole('button',{name:'View details',exact:true});
                    await requestButton.click();
                    const requestDetails = page.getByRole('dialog',{name:'Local Interest QA'});
                    await requestDetails.waitFor();
                    assert.match(await requestDetails.innerText(),/interest@example\.test/);
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.keyboard.press('Escape');
                    assert.equal(await requestDetails.isVisible(),false);
                    assert.ok(await requestButton.evaluate(button => button === document.activeElement));
                    await page.goto(base+'/index.php?'+usersView,{waitUntil:'domcontentloaded'});
                    const usersRegion=page.getByRole('region',{name:'Club members'});
                    assert.ok(await usersRegion.locator('thead').isVisible());
                    if (viewport.width < 600) {
                        const nextColumns=page.getByRole('button',{name:'Scroll table right'});
                        await nextColumns.click();
                        await usersRegion.evaluate(el=>new Promise(resolve=>requestAnimationFrame(resolve)));
                        assert.ok(await usersRegion.evaluate(el=>el.scrollLeft>0));
                        assert.equal(await usersRegion.locator('thead th').first().evaluate(el=>getComputedStyle(el).position),'sticky');
                        const previousPosition=await usersRegion.evaluate(el=>el.scrollLeft);
                        await usersRegion.focus();
                        await page.keyboard.press('ArrowLeft');
                        await page.waitForFunction(({id,previous})=>document.getElementById(id).scrollLeft<previous,{id:'users-table',previous:previousPosition});
                    }
                    await usersRegion.getByRole('link',{name:'Edit '+signup.name,exact:true}).click();
                    await page.locator('#account-details').getByRole('link',{name:'View profile'}).click();
                    await page.getByText('Move together',{exact:true}).waitFor();
                    await page.locator('#membership-dossier summary').filter({hasText:/^Grant complimentary access$/}).click();
                    await page.locator('#membership-dossier').getByLabel('Valid through (Eastern)',{exact:true}).waitFor();
                    await page.goto(base+'/index.php?'+onboardingRecord);
                    await page.getByRole('link',{name:/See interest trends/}).click();
                    await page.getByRole('heading',{name:'Interest Insights',exact:true}).waitFor();
                    await page.getByLabel('County',{exact:true}).selectOption('Palm Beach');
                    await page.getByRole('button',{name:'Apply filters',exact:true}).click();
                    await page.getByRole('region',{name:'Member interests'}).getByText('Brunch on the water',{exact:true}).waitFor();
                    assert.match(await page.getByRole('region',{name:'Member interests'}).getByText('Brunch on the water',{exact:true}).locator('..').innerText(),/100\.0%/);
                    await page.getByText('Compare response counts by county',{exact:true}).click();
                    await page.getByRole('region',{name:'County response totals'}).getByText('Broward',{exact:true}).waitFor();
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth<=innerWidth+1));
                    assert.ok(await page.locator('.wf-insights').evaluate(el=>[el,...el.querySelectorAll('form,.wf-insights-panel,.wf-insights-counties,.wf-table-wrap')].every(item=>item.getBoundingClientRect().right<=innerWidth+1)));
                    await page.evaluate(()=>window.scrollTo(0,0));
                    await page.screenshot({path:join(dir,'interest-insights-'+viewport.width+'.png'),animations:'disabled',fullPage:true});
                    await page.goto(base+'/index.php?'+eventsView+'&week='+easternLocal(new Date(hostNow+45*60000)).slice(0,10),{waitUntil:'domcontentloaded'});
                    assert.ok((await page.getByRole('navigation',{name:'Experience week'}).getByRole('link',{name:'Today'}).boundingBox()).height>=44);
                    const calendar=page.getByRole('region',{name:'Weekly experience calendar'});
                    assert.equal(await calendar.locator('.wf-calendar-day').count(),7);
                    assert.ok(await calendar.evaluate(el=>{
                        const current=el.querySelector('[aria-current=date]')?.getBoundingClientRect();
                        const bounds=el.getBoundingClientRect();
                        return !current||(current.left>=bounds.left-1&&current.right<=bounds.right+1);
                    }),'the current day is visible on opening the week');
                    const calendarFilters=page.locator('.wf-calendar-controls .wf-list-filters');
                    assert.equal(await calendarFilters.evaluate(el=>el.open),false);
                    await page.getByRole('link',{name:/Proposals awaiting review/}).click();
                    await page.getByRole('heading',{name:'Sponsor proposals',exact:true}).waitFor();
                    await page.getByRole('columnheader',{name:'Submitted (ET)'}).waitFor();
                    await page.goto(base+'/index.php?'+eventsView+'&week='+easternLocal(new Date(hostNow+45*60000)).slice(0,10),{waitUntil:'domcontentloaded'});
                    await calendar.getByRole('link',{name:new RegExp(hostTitle)}).click();
                    await page.getByText('Edit published experience',{exact:true}).click();
                    await page.locator('#edit-published-experience').getByLabel('Venue name',{exact:true}).waitFor();
                    assert.equal(await page.locator('#edit-published-experience').getByLabel('Venue name',{exact:true}).inputValue(),'Updated sponsor venue');
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.getByRole('navigation',{name:'Experience workspace'}).getByRole('link',{name:'Tickets',exact:true}).click();
                    await page.getByRole('heading',{name:'Admission summary',exact:true}).waitFor();
                    await page.getByRole('navigation',{name:'Experience workspace'}).getByRole('link',{name:'Reservations & Check-in'}).click();
                    await page.getByRole('region',{name:'Confirmed guests'}).getByText('Arrival recorded').waitFor();
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.goto(base+'/index.php?'+eventsView,{waitUntil:'domcontentloaded'});
                    await page.getByRole('navigation',{name:'Experience views'}).getByRole('link',{name:'List',exact:true}).click();
                    const experiences=page.getByRole('region',{name:'Experiences',exact:true});
                    await experiences.locator('a[href*="details='+manualId+'"]').click();
                    await page.getByRole('navigation',{name:'Experience workspace'}).getByRole('link',{name:'Tickets',exact:true}).click();
                    const ticketPanel=page.getByRole('region',{name:'Tickets',exact:true});
                    await ticketPanel.getByRole('region',{name:'Ticket inventory'}).getByRole('row').filter({hasText:'QA Member Seat'}).waitFor();
                    assert.equal(await ticketPanel.getByRole('button',{name:'Save inventory'}).count(),0);
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.screenshot({path:join(dir,'tickets-'+page.viewportSize().width+'.png'),animations:'disabled'});
                    await page.getByRole('navigation',{name:'Experience workspace'}).getByRole('link',{name:'Reservations & Check-in'}).click();
                    const card = page.locator('#experience-'+manualId);
                    await card.locator('summary').filter({hasText:/^Confirm a complimentary ticket$/}).click();
                    await card.locator('select[name="allocation"]').waitFor({timeout:7000});
                    assert.ok(await card.getByRole('option',{name:/QA Member Seat/}).count());
                    await page.getByRole('link',{name:'Back to experiences'}).click();
                    await page.locator('.wf-calendar-controls .wf-list-filters summary').click();
                    await page.getByLabel('Hosted by',{exact:true}).selectOption('sponsors');
                    await page.getByRole('button',{name:'Filter experiences'}).click();
                    await page.getByRole('row').filter({hasText:hostTitle}).waitFor();
                    await page.locator('.wf-calendar-controls .wf-list-filters summary').getByText('1 active').waitFor();
                    assert.equal(await page.locator('#experience-'+manualId).count(),0);
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.goto(base+'/index.php?'+membershipView,{waitUntil:'domcontentloaded'});
                    await page.getByRole('navigation',{name:'Membership request views'}).getByRole('link',{name:'Renewals',exact:true}).click();
                    await page.getByRole('region',{name:'Membership requests'}).waitFor();
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.goto(base+'/index.php?view=operations&section=crm',{waitUntil:'domcontentloaded'});
                    const leads=page.getByRole('region',{name:'CRM leads',exact:true});
                    assert.ok(await leads.locator('thead').isVisible());
                    if(viewport.width<600) assert.ok(await leads.evaluate(el=>el.scrollWidth>el.clientWidth));
                    await assertNavContrast(page,'CRM navigation');
                    await assertNavContrast(page,'Lead archive');
                    const leadFilters=page.locator('.wf-list-filters');
                    assert.equal(await leadFilters.evaluate(el=>el.open),false);
                    await leadFilters.locator('summary').focus();
                    await page.keyboard.press('Enter');
                    const filterLeads=page.getByRole('button',{name:'Filter leads'});
                    await assertPrimary(filterLeads);
                    await page.getByRole('link',{name:'CRM Settings',exact:true}).click();
                    for (const [tab,button] of [['Subcategories','Add subcategory'],['Stages','Add stage'],['Statuses','Add status']]) {
                        await page.getByRole('navigation',{name:'CRM setup'}).getByRole('link',{name:tab,exact:true}).click();
                        await assertNavContrast(page,'CRM navigation');
                        await assertNavContrast(page,'CRM setup');
                        const save=page.getByRole('button',{name:button,exact:true});
                        await assertContrast(save);
                        await save.hover();
                        await assertContrast(save);
                    }
                    await page.goto(base+'/index.php?view=operations&section=smtp-settings',{waitUntil:'domcontentloaded'});
                    await page.getByRole('region',{name:'SMTP provider status'}).waitFor();
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.goto(base+'/index.php?'+billingView,{waitUntil:'domcontentloaded'});
                    const ratesCard=page.getByRole('region',{name:'Membership rates and schedule'});
                    await ratesCard.getByText('$290.00',{exact:true}).waitFor();
                    assert.equal(await ratesCard.locator('dt').count(),2);
                    assert.equal(await ratesCard.getByRole('table').count(),0);
                    await page.getByRole('link',{name:'Set opening time',exact:true}).click();
                    await page.waitForLoadState('load');
                    await page.getByLabel('Checkout opens (Eastern)',{exact:true}).waitFor();
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await assertPrimary(page.getByRole('button',{name:'Save rates and schedule',exact:true}));
                    await page.screenshot({path:join(dir,'annual-settings-'+viewport.width+'.png'),animations:'disabled',fullPage:true});
                    await page.goto(base+'/index.php?'+rosterPage,{waitUntil:'domcontentloaded'});
                    await page.getByText('Arrival recorded',{exact:true}).waitFor();
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                });
                await checkPanel(staffDashboardCookie,viewport,async page => {
                    await page.goto(base+'/index.php?view=home',{waitUntil:'domcontentloaded'});
                    const home=page.locator('.wf-home');
                    await home.getByRole('heading',{name:'Your event workspace'}).waitFor();
                    await assertPrimary(home.getByRole('link',{name:'Guest list & check-in'}));
                    assert.match(await home.getByRole('link',{name:'Guest list & check-in'}).getAttribute('href'),new RegExp('details='+eventId+'&tab=guests#roster-results$'));
                    assert.equal(await home.getByRole('navigation',{name:'Review queues'}).count(),0);
                    assert.equal(await home.locator('img').count(),0);
                    await page.screenshot({path:join(dir,'dashboard-staff-'+viewport.width+'.png'),animations:'disabled'});
                    await home.getByRole('link',{name:'Guest list & check-in'}).click();
                    const roster=page.getByRole('region',{name:'Confirmed guests',exact:true});
                    await roster.getByRole('table').waitFor();
                    if (viewport.width<=640) assert.ok(await roster.evaluate(el => el.scrollWidth <= el.clientWidth+1));
                });
                await checkPanel(memberCookie,viewport,async page => {
                    await page.goto(base+'/index.php?view=home',{waitUntil:'domcontentloaded'});
                    const home=page.locator('.wf-home');
                    await home.getByRole('heading',{name:organizerTitle}).waitFor();
                    const memberHero=home.getByRole('link',{name:'Explore Experiences',exact:true});
                    await assertPrimary(memberHero);
                    await assertPrimary(home.getByRole('link',{name:'Open My Events'}));
                    if (viewport.width<=390) {
                        const top=page.locator('.wf-topbar');
                        assert.ok((await top.boundingBox()).height<80,'member header stays on one compact row');
                        const wordmark=await top.locator('.wf-lounge-wordmark').boundingBox();
                        const actions=await top.locator('.wf-header-actions').boundingBox();
                        assert.ok(wordmark.x+wordmark.width<=actions.x+1,'wordmark does not overlap account controls');
                    }
                    assert.equal(await home.getByText('Membership active',{exact:true}).count(),1);
                    assert.equal(await home.getByRole('navigation',{name:'Review queues'}).count(),0);
                    const shortcuts=home.getByRole('navigation',{name:'Club shortcuts'});
                    assert.deepEqual(await shortcuts.getByRole('link').allTextContents(),['This Week','Member Privileges','Our Community','My Membership']);
                    await shortcuts.getByRole('link',{name:'This Week'}).click();
                    await home.locator('#my-calendar').getByRole('link',{name:'Open weekly agenda'}).click();
                    await page.locator('.wf-week').waitFor();
                    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
                    await page.goBack();
                    await shortcuts.waitFor();
                    await shortcuts.getByRole('link',{name:'Our Community'}).click();
                    const map=home.locator('#community');
                    await map.locator('.leaflet-control-zoom-in').waitFor();
                    await map.locator('[data-center]').selectOption('Miami');
                    await map.locator('[data-category]').selectOption('solo');
                    await map.locator('[data-followed]').check();
                    await map.locator('[data-profiles]').getByRole('link',{name:new RegExp(organizerTitle)}).waitFor();
                    await map.locator('[data-radius]').selectOption('25');
                    await map.locator('[data-kind=sponsor]').click();
                    await map.locator('[data-profiles]').getByRole('link',{name:/QA Courtesy Studio/}).waitFor();
                    await map.locator('[data-kind=member]').click();
                    assert.equal(await map.locator('[data-profiles] .sponsor').count(),0);
                    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
                    for (const shortcut of await shortcuts.getByRole('link').all()) {
                        await assertContrast(shortcut);
                        assert.ok((await shortcut.boundingBox()).height>=44);
                    }
                    assert.equal(await home.getByRole('link',{name:'Membership & payments',exact:true}).getAttribute('href'),'?view=profile#membership-billing');
                    await home.getByRole('region',{name:'On the Horizon'}).getByRole('link',{name:'View All Experiences'}).waitFor();
                    await page.waitForFunction(()=>document.querySelector('.wf-lounge-hero-image')?.naturalWidth===1440);
                    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
                    if (viewport.width===390) {
                        await page.evaluate(()=>window.scrollTo(0,0));
                        assert.ok((await home.getByRole('heading',{name:'On the Horizon'}).boundingBox()).y<viewport.height,'the next section starts within the first mobile screen');
                        await page.getByRole('button',{name:'Toggle navigation'}).click();
                        await page.getByRole('navigation',{name:'Dashboard',exact:true}).getByRole('link',{name:'Messages',exact:true}).waitFor();
                        await page.keyboard.press('Escape');
                    }
                    await page.mouse.move(0,0);
                    await page.evaluate(()=>{document.activeElement?.blur();window.scrollTo(0,0);});
                    await page.screenshot({path:join(dir,'dashboard-member-'+viewport.width+'.png'),animations:'disabled'});
                    await memberHero.click();
                    const discovery=page.getByRole('region',{name:'Upcoming club experiences'});
                    await discovery.getByRole('heading',{name:organizerTitle}).waitFor();
                    assert.equal(await discovery.getByRole('table').count(),0);
                    await page.getByRole('navigation',{name:'Experience categories'}).getByRole('link',{name:'Just for Me'}).click();
                    assert.equal(await page.getByRole('link',{name:'Just for Me',exact:true}).getAttribute('aria-current'),'page');
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.screenshot({path:join(dir,'level5-discover-'+viewport.width+'.png'),animations:'disabled'});
                    await discovery.getByRole('link',{name:'View experience: '+organizerTitle}).click();
                    await page.getByRole('heading',{name:organizerTitle}).waitFor();
                    await page.getByRole('button',{name:'View map',exact:true}).waitFor();
                    await page.route('https://www.google.com/maps**', route=>route.fulfill({contentType:'text/html',body:'Local venue map'}));
                    await page.getByRole('button',{name:'View map',exact:true}).click();
                    await page.frameLocator('iframe[title="Venue map"]').getByText('Local venue map').waitFor();
                    await page.unroute('https://www.google.com/maps**');
                    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
                    await page.getByRole('link',{name:/Back to experiences/}).click();
                    assert.match(page.url(),/category=solo/);
                    await page.goto(base+'/index.php?view=experiences&details='+hostEventId);
                    await page.locator('.wf-journal-cover').click();
                    const gallery=page.getByRole('dialog',{name:'Experience gallery'});
                    await gallery.getByText('1 / 11').waitFor();
                    await page.keyboard.press('ArrowLeft');
                    await gallery.getByText('11 / 11').waitFor();
                    await page.keyboard.press('Escape');
                    await gallery.waitFor({state:'hidden'});
                    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
                    await page.screenshot({path:join(dir,'journal-'+viewport.width+'.png'),fullPage:true});
                    await page.goto(base+'/index.php?view=settings',{waitUntil:'domcontentloaded'});
                    const settings=page.locator('.wf-account-settings');
                    await settings.getByRole('heading',{name:'Settings',exact:true}).waitFor();
                    assert.equal((await page.locator('#wf-sidebar a[aria-current=page]').textContent()).trim(),'Settings');
                    assert.equal(await settings.locator('input[type=password]').count(),4);
                    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
                    await page.screenshot({path:join(dir,'member-settings-'+viewport.width+'.png'),fullPage:true});
                    await settings.getByRole('link',{name:'Delete my account'}).click();
                    await page.getByRole('button',{name:'Permanently delete my account'}).waitFor();
                    await page.getByRole('link',{name:'Cancel and return to Settings'}).click();
                    await settings.getByRole('heading',{name:'Settings',exact:true}).waitFor();
                    await page.goto(base+'/index.php?view=profile',{waitUntil:'domcontentloaded'});
                    await page.getByText('Membership active',{exact:true}).waitFor();
                    await page.locator('.wf-profile-access').getByText('Complimentary',{exact:true}).waitFor();
                    assert.equal(await page.locator('input[name="organization"]').count(),0);
                    const personal=page.getByRole('region',{name:'About me'});
                    await assertPrimary(page.locator('.wf-portrait-primary'));
                    await page.locator('#membership-billing').getByText('Valid through',{exact:true}).waitFor();
                    await page.getByRole('link',{name:'Edit profile',exact:true}).click();
                    await personal.getByLabel('My bio',{exact:true}).waitFor();
                    const bio=personal.getByLabel('My bio',{exact:true});
                    await bio.fill('Fresh air');
                    await bio.selectText();
                    await personal.getByRole('button',{name:'Bold',exact:true}).click();
                    assert.equal(await bio.inputValue(),'**Fresh air**');
                    await personal.getByRole('button',{name:'Preview',exact:true}).click();
                    assert.equal(await personal.locator('.wf-rich-preview strong').innerText(),'Fresh air');
                    await bio.fill('<img src=invalid onerror=alert(1)>');
                    assert.equal(await personal.locator('.wf-rich-preview img').count(),0);
                    await bio.fill('');
                    assert.equal(await personal.locator('[name="share_with_connections"]').isChecked(),false);
                    assert.equal(await personal.locator('[name="share_with_review"]').isChecked(),false);
                    assert.equal(await personal.locator('.wf-profile-social svg').count(),4);
                    assert.ok(await personal.evaluate(el=>el.scrollWidth<=el.clientWidth+1));
                    await personal.locator('summary').click();
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    const accountEditor=page.getByText('Edit display name',{exact:true});
                    await accountEditor.focus();
                    await page.keyboard.press('Enter');
                    await page.getByLabel('Display name',{exact:true}).waitFor();
                    await accountEditor.focus();
                    await page.keyboard.press('Enter');
                    assert.equal(await page.getByLabel('Display name',{exact:true}).isVisible(),false);
                    await page.screenshot({path:join(dir,'level5-profile-'+viewport.width+'.png'),animations:'disabled',fullPage:true});
                    await page.getByRole('link',{name:'Manage cover and profile photos'}).click();
                    assert.equal(await page.locator('#wf-edit-photos select').inputValue(),'1');
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                    await page.goto(base+'/index.php?view=mine',{waitUntil:'domcontentloaded'});
                    const reservations=page.getByRole('region',{name:'Upcoming reservations'});
                    assert.equal(await reservations.getByRole('table').count(),0);
                    await reservations.getByText('Complimentary ticket',{exact:true}).click();
                    await reservations.getByText(/QA Member Seat/).waitFor();
                    await page.screenshot({path:join(dir,'level5-my-events-'+viewport.width+'.png'),animations:'disabled'});
                    await page.getByRole('link',{name:'History',exact:true}).click();
                    await page.getByRole('heading',{name:'My Events'}).waitFor();
                    assert.equal(await page.getByRole('link',{name:'History',exact:true}).getAttribute('aria-current'),'page');
                    await page.goto(base+'/index.php?view=my-benefits',{waitUntil:'domcontentloaded'});
                    await page.getByRole('heading',{name:'My Benefit Codes'}).waitFor();
                    await page.getByText('Used',{exact:true}).waitFor();
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                });
            }
        } finally { await browser.close(); }
        console.log('Browser QA passed at 320, 390 and 1440px: horizontal tables, CRM contrast, account details, Level 1 event controls and Level 5 reservations. Profile screenshots: '+dir);
    }
    assert.equal((await api('staff-assignment',{experience:manualId,staff:staff.user.id,assigned:true},admin.token)).status,200);
    cli(['-r','require "src/bootstrap.php"; $q=connectClub()->prepare("UPDATE club_experiences SET starts_at=?,ends_at=? WHERE id=?"); $q->execute([time()+60,time()+3600,$argv[1]]);',manualId]);
    const courtesyArrival={experience:manualId,reservation:courtesyReservation.id};
    assert.equal((await api('check-in',courtesyArrival,staff.token)).status,200);
    assert.equal((await api('check-in',courtesyArrival,staff.token)).status,409,'manual courtesy check-in is never duplicated');
    assert.equal(cli(['-r','require "src/bootstrap.php"; echo connectClub()->query("SELECT COUNT(*) FROM club_membership_checkouts")->fetchColumn();']),'0','manual flow produces no checkout references');

    const event = execFileSync('php',['tests/gallery-fixture.php'],{ env, windowsHide:true, encoding:'utf8' }).trim();
    assert.match(event,/^[a-f0-9]{32}$/);
    assert.equal(cli(['tests/gallery-fixture.php','join-gallery']),event);
    assert.equal((await api('connection-visibility',{enabled:true},staff.token)).status,403);
    assert.equal((await api('connection-request',{member:guest.user.id},token)).status,404);
    assert.equal((await api('connection-visibility',{enabled:true},token)).status,200);
    assert.equal((await api('connection-visibility',{enabled:true},guest.token)).status,200);
    const candidates = (await (await api('home',undefined,token)).json()).connections.suggestions;
    assert.deepEqual(candidates.map(({id,name})=>({id,name})),[{id:guest.user.id,name:guest.user.name}]);
    cli(['-r','require "src/bootstrap.php"; $q=connectClub()->prepare("DELETE FROM club_limits WHERE bucket=?"); foreach (["write-ip"=>300,"auth-ip"=>900] as $scope=>$window) $q->execute([hash("sha256",$scope."|127.0.0.1|".(intdiv(time(),$window)*$window))]);']);
    const guestCookie=await webSession('guest@example.test');
    const { testMemberProfiles, testConnectedChat, testPhotoReplyInBrowser } = await import('./member-community-checks.mjs');
    await testMemberProfiles({base,member:dashboard.user,guest:guest.user,memberCookie,guestCookie,adminCookie,sponsorCookie,
        webAction,webRead,png:execFileSync('php',['-r','imagepng(imagecreatetruecolor(20,20));'],{env,windowsHide:true})});
    assert.equal((await webAction('view=member-profile&member='+guest.user.id,memberCookie,
        {action:'connection-request',member:guest.user.id})).status,303);
    assert.equal((await api('connection-request',{member:guest.user.id},token)).status,409);
    assert.deepEqual((await (await api('home',undefined,guest.token)).json()).connections.incoming.map(({id,name})=>({id,name})),[{id:dashboard.user.id,name:dashboard.user.name}]);
    assert.equal((await webAction('view=member-profile&member='+dashboard.user.id,guestCookie,
        {action:'connection-response',member:dashboard.user.id,accept:'1'})).status,303);
    assert.deepEqual((await (await api('home',undefined,token)).json()).connections.accepted.map(({id,name})=>({id,name})),[{id:guest.user.id,name:guest.user.name}]);
    await testConnectedChat({base,origin,member:dashboard.user,guest:guest.user,memberCookie,guestCookie,adminCookie,sponsorCookie,
        webAction,webRead,dir,browser:process.argv.includes('--browser')});
    const replyPhotoForm=new FormData();
    replyPhotoForm.set('experience',event);
    replyPhotoForm.set('photo_consent','1');
    replyPhotoForm.set('photo',new Blob([execFileSync('php',['-r','imagepng(imagecreatetruecolor(20,20));'],{env,windowsHide:true})],{type:'image/png'}),'photo-reply-fixture.png');
    const replyUpload=await fetch(base+'/api.php?action=photo-upload',{method:'POST',body:replyPhotoForm,headers:{Authorization:'Bearer '+token}});
    assert.equal(replyUpload.status,200);
    const replyId=(await replyUpload.json()).id;
    const peerAlbum='view=memories&experience='+event;
    assert.match(await (await webRead('view=memories&tab=mine',memberCookie)).text(),new RegExp(replyId));
    assert.doesNotMatch(await (await webRead(peerAlbum,guestCookie)).text(),/Reply privately/);
    assert.equal((await api('chat-send',{member:dashboard.user.id,message:'Not yet',photo_id:replyId},guest.token)).status,404);
    assert.equal((await api('photo-moderate',{photo_id:replyId,decision:'approve'},admin.token)).status,200);
    const albumWithReply=await (await webRead(peerAlbum,guestCookie)).text();
    assert.match(albumWithReply,/Reply privately/);
    const replyView='view=messages&member='+dashboard.user.id+'&photo_id='+replyId;
    assert.match(await (await webRead(replyView,guestCookie)).text(),/Replying privately to an event photo/);
    const privatePhotoReply='Loved this photo from our brunch.';
    if (process.argv.includes('--browser')) {
        await testPhotoReplyInBrowser({base,origin,memberId:dashboard.user.id,guestId:guest.user.id,memberCookie,guestCookie,
            album:peerAlbum,text:privatePhotoReply,dir});
    } else {
        assert.equal((await webAction(replyView,guestCookie,{action:'chat-send',member:dashboard.user.id,message:privatePhotoReply,photo_id:replyId})).status,303);
    }
    const received=await (await webRead('view=chat-feed&member='+guest.user.id,memberCookie)).json();
    assert.deepEqual(received.messages.at(-1).photo,{id:replyId,event});
    assert.equal(received.messages.at(-1).text,privatePhotoReply);
    assert.doesNotMatch(await (await webRead(peerAlbum,guestCookie)).text(),new RegExp(privatePhotoReply,'i'));
    assert.equal((await api('photo-moderate',{photo_id:replyId,decision:'hide'},admin.token)).status,200);
    assert.equal((await (await webRead('view=chat-feed&member='+guest.user.id,memberCookie)).json()).messages.at(-1).photo,undefined);
    assert.equal((await api('connection-visibility',{enabled:true},sponsor.token)).status,200);
    assert.ok((await (await api('home',undefined,token)).json()).connections.sponsors.some(p=>p.id===sponsor.user.id));
    assert.match(await (await webRead(organizerMember,memberCookie)).text(),/Connect with host/);
    assert.equal((await api('connection-request',{member:guest.user.id},sponsor.token)).status,404);
    assert.equal((await webRead('view=member-profile&member='+guest.user.id,sponsorCookie)).status,404);
    assert.equal((await api('connection-request',{member:sponsor.user.id},token)).status,200);
    assert.equal((await api('chat-send',{member:sponsor.user.id,message:'Too soon'},token)).status,404);
    assert.equal((await api('connection-response',{member:dashboard.user.id,accept:true},sponsor.token)).status,200);
    assert.ok((await (await webRead(organizerMember,memberCookie)).text()).includes('view=messages&amp;member='+sponsor.user.id));
    assert.equal((await api('chat-send',{member:sponsor.user.id,message:'Hello, sponsor!'},token)).status,200);
    assert.equal((await api('chat-send',{member:dashboard.user.id,message:'Hello, member!'},sponsor.token)).status,200);
    assert.deepEqual((await (await webRead('view=chat-feed&member='+sponsor.user.id,memberCookie)).json()).messages.map(m=>m.text),
        ['Hello, sponsor!','Hello, member!']);
    assert.equal((await webRead('view=chat-feed&member='+sponsor.user.id,guestCookie)).status,404);
    if (process.argv.includes('--browser')) {
        const { testSponsorChatInBrowser } = await import('./member-community-checks.mjs');
        await testSponsorChatInBrowser({base,origin,cookie:sponsorCookie,member:dashboard.user.id,dir});
    }
    assert.equal((await api('connection-remove',{member:sponsor.user.id},token)).status,200);
    assert.equal((await api('connection-block',{member:guest.user.id},token)).status,200);
    assert.equal((await webRead('view=chat-feed&member='+dashboard.user.id,guestCookie)).status,404);
    assert.equal((await webRead('view=profile-photo&id='+dashboard.user.id+'&slot=0',guestCookie)).status,404);
    assert.equal(cli(['-r','require "src/bootstrap.php"; echo connectClub()->query("SELECT COUNT(*) FROM club_direct_messages")->fetchColumn();']),'0');
    assert.deepEqual((await (await api('home',undefined,guest.token)).json()).connections.accepted,[]);
    assert.equal((await api('connection-request',{member:dashboard.user.id},guest.token)).status,404);
    const galleryUrl = base + '/api.php?' + new URLSearchParams({ action:'gallery', experience:event });
    assert.equal((await fetch(galleryUrl)).status,401);
    assert.equal((await fetch(galleryUrl,{headers:{ Authorization:'Bearer ' + token }})).status,200);
    const form = new FormData();
    form.append('experience',event);
    form.append('photo_consent','1');
    // Test only: a tiny single-color PNG, not a photograph of a real person.
    const raw = execFileSync('php',['-r','imagepng(imagecreatetruecolor(10,10));'],{ env, windowsHide:true });
    form.append('photo',new Blob([raw],{type:'image/png'}),'local-pixels.png');
    const upload = await fetch(base + '/api.php?action=photo-upload',{method:'POST',body:form,headers:{ Authorization:'Bearer ' + token }});
    assert.equal(upload.status,200);
    const { id: photo } = await upload.json();
    const mediaUrl = base + '/api.php?' + new URLSearchParams({action:'photo',photo_id:photo});
    assert.equal((await fetch(mediaUrl)).status,401);
    const image = await fetch(mediaUrl,{headers:{Authorization:'Bearer ' + token}});
    assert.equal(image.status,200);
    assert.equal(image.headers.get('content-type'),'image/jpeg');
    assert.match(image.headers.get('cache-control'),/no-store/);
    assert.equal((await fetch(base + '/index.php?view=photo&photo_id=' + photo)).status,401);
    // The lifecycle and manual-admission scenarios above share one loopback IP.
    // Start the independent sign-in smoke with fresh IP buckets in this temporary database only.
    cli(['-r','require "src/bootstrap.php"; $q=connectClub()->prepare("DELETE FROM club_limits WHERE bucket=?"); foreach (["write-ip"=>300,"auth-ip"=>900] as $scope=>$window) $q->execute([hash("sha256",$scope."|127.0.0.1|".(intdiv(time(),$window)*$window))]);']);
    const signIn = await fetch(base + '/index.php?view=dashboard');
    assert.match(signIn.headers.get('set-cookie'), new RegExp('path=' + (mounted ? '/club/' : '/'), 'i'));
    const sessionCookie = signIn.headers.get('set-cookie').split(';')[0];
    const signInHtml = await signIn.text();
    assert.match(signInHtml,/data-password-toggle[^>]+aria-label="Show password"/);
    const signUpPage = await fetch(base + '/index.php?view=signup');
    const signUpHtml = await signUpPage.text();
    assert.match(signUpHtml,/name="password"[^>]+minlength="8"/);
    assert.match(signUpHtml,/name="county" required/);
    assert.match(signUpHtml,/Referral code \(optional\)/);
    assert.match(signInHtml, /https:\/\/vnvevents\.com\/panel\/waterfront">Use your existing VNV account/);
    const csrf = signInHtml.match(/name="csrf" value="([a-f0-9]{64})"/)[1];
    const webLogin = await fetch(base + '/index.php?view=login',{
      method:'POST', redirect:'manual', headers:{ Cookie:sessionCookie },
      body:new URLSearchParams({action:'login',csrf,email:signup.email,password:signup.password})
    });
    assert.equal(webLogin.status,303);
    assert.equal(webLogin.headers.get('location'),'index.php?view=dashboard');
    const loggedCookie = webLogin.headers.get('set-cookie').split(';')[0];
    const memberPage = await fetch(base + '/' + webLogin.headers.get('location'),{headers:{Cookie:loggedCookie}});
    assert.equal(memberPage.status,200);
    const memberPanel = await memberPage.text();
    assert.match(memberPanel,/<h1 id="wf-home-title">Welcome, QA<\/h1>/);
    assert.match(memberPanel,/sidebar vnv-events-sidebar/);
    assert.match(memberPanel,/navbar navbar-light navbar-bg/);
    assert.match(memberPanel,/footer wf-panel-footer/);
    const memberProfile = await (await fetch(base + '/index.php?view=profile',{headers:{Cookie:loggedCookie}})).text();
    assert.match(memberProfile,/Private connections/);
    assert.match(memberProfile,/Blocked members/);
    assert.match(memberProfile,/Your referral code/);
    const guide = await (await fetch(base + '/index.php?view=partners',{headers:{Cookie:loggedCookie}})).text();
    assert.match(guide,/Preferred Partners/);
    assert.match(guide,/QA Local Partner/);
    assert.doesNotMatch(memberPanel,/section=users/);
    for (const [view, heading] of [['experiences','Discover'],['mine','My Events'],['profile',signup.name],['notices','Notifications']]) {
        const page = await fetch(base + '/index.php?view=' + view,{headers:{Cookie:loggedCookie}});
        assert.equal(page.status,200);
        assert.match(await page.text(),new RegExp('<h1[^>]*>' + heading + '</h1>','i'));
    }
    const albumPage = await fetch(base + '/index.php?' + new URLSearchParams({view:'memories',experience:event}),{headers:{Cookie:loggedCookie}});
    assert.equal(albumPage.status,200);
    assert.match(await albumPage.text(), /Awaiting review/);
    // Start a new IP quota window for this separate onboarding scenario. All test users
    // share one loopback IP and the disposable SQLite fixture, unlike real visitors.
    cli(['-r','require "src/bootstrap.php"; $stmt=connectClub()->prepare("DELETE FROM club_limits WHERE bucket=?"); $stmt->execute([hash("sha256","auth-ip|127.0.0.1|".(intdiv(time(),900)*900))]);']);
    const firstAdmin = 'first-operator@example.test';
    assert.match(cli(['bin/club.php','invite-admin',firstAdmin,'QA First Operator']),/invitation sent/);
    const capture = () => readFile(join(dir,'mail.jsonl'),'utf8');
    const originalMail = await capture();
    const originalInvite = new URL(JSON.parse(originalMail.trim().split('\n').at(-1)).url);
    assert.equal(originalInvite.searchParams.get('view'),'activate-admin');
    assert.equal((await api('resend',{email:firstAdmin})).status,200);
    assert.equal(await capture(),originalMail,'ordinary verification must not activate an administrator');
    assert.equal((await api('verify',{token:originalInvite.searchParams.get('token')})).status,422);
    assert.match(cli(['bin/club.php','invite-admin',firstAdmin,'QA First Operator']),/invitation sent/);
    const newInvite = new URL(JSON.parse((await capture()).trim().split('\n').at(-1)).url);
    const firstData = { email:firstAdmin, password:signup.password, token:newInvite.searchParams.get('token') };
    assert.equal((await fetch(newInvite)).status,200);
    assert.equal((await api('login',firstData)).status,401,'scanner GET cannot activate admin');
    assert.equal((await api('activate-admin',{...firstData,token:originalInvite.searchParams.get('token')})).status,422);
    assert.equal((await api('activate-admin',firstData)).status,200);
    assert.equal((await api('activate-admin',firstData)).status,422);
    const adminFixtureCookie = await webSession(firstAdmin);
    const adminGet = path => fetch(base + '/index.php?' + path,{headers:{Cookie:adminFixtureCookie}});
    const adminHome = await (await adminGet('view=home')).text();
    assert.match(adminHome,/Registered members/);
    assert.match(adminHome,/class="wf-nav-group is-open"[^>]*><button[^>]*class="wf-nav-heading"/);
    assert.match(adminHome,/Payment Providers/);
    assert.match(adminHome,/SMTP Providers/);
    assert.match(adminHome,/Welcome QA First Operator/);
    assert.match(await (await adminGet('view=operations&section=smtp-settings')).text(),/Transactional email/);
    const paymentPage = await (await adminGet('view=operations&section=payment-settings')).text();
    assert.match(paymentPage,/Payment providers/);
    assert.match(paymentPage,/Initialize private payment storage|Add payment provider/);
    assert.match(paymentPage,/Level 1 \/ Administrator/);
    assert.match(paymentPage,/Legacy agreement checkout: Closed/);
    const memberDirectory = await (await adminGet('view=operations&section=users&tab=members&q=QA%20Member')).text();
    assert.match(memberDirectory,/test-local@example.test/);
    assert.match(memberDirectory,/Club capacity by county/);
    assert.match(memberDirectory,/Team Members/);
    const teamDirectory = await (await adminGet('view=operations&section=users&tab=team')).text();
    assert.match(teamDirectory,/Add New User/);
    assert.match(teamDirectory,/Send invitation/);
    assert.match(teamDirectory,/Level 1 · Administrator/);
    const partnerSetup=await (await adminGet('view=operations&section=partners')).text();
    assert.match(partnerSetup,/Invite a sponsor in Users/);
    assert.doesNotMatch(partnerSetup,/Create partner draft/);
    const searched = await (await adminGet('view=operations&section=users&tab=members&q=NoSuchMember')).text();
    assert.match(searched,/No accounts match this search/);
    assert.doesNotMatch(searched,/test-local@example.test/);
    const eventPanel = await (await adminGet('view=operations&section=events')).text();
    assert.match(eventPanel,/Create draft/);
    assert.match(eventPanel,/Weekly experience calendar/);
    const adminSidebar=eventPanel.split('class="sidebar-nav"')[1].split('</nav>')[0];
    assert.match(adminSidebar,/Membership requests/);
    assert.doesNotMatch(adminSidebar,/Sponsors &amp; Partners/);
    assert.doesNotMatch(adminSidebar,/Preferred Partners|Benefit Codes|Reservations &amp; Check-in/);
    const adminCsrf = eventPanel.match(/name="csrf" value="([a-f0-9]{64})"/)[1];
    const webPost = (action, experience) => fetch(base + '/index.php?view=operations&section=events', {
      method:'POST',redirect:'manual',headers:{Cookie:adminFixtureCookie},
      body:new URLSearchParams({action,csrf:adminCsrf,experience})
    });
    const webDuplicate = await webPost('duplicate-experience',eventId);
    assert.equal(webDuplicate.status,303);
    assert.match(webDuplicate.headers.get('location'),/\?view=operations&section=events&edit=[a-f0-9]{32}#experience-[a-f0-9]{32}/);
    const webCopyId = new URL(webDuplicate.headers.get('location'),base).searchParams.get('edit');
    assert.match(await (await adminGet('view=operations&section=events&edit=' + webCopyId)).text(),/<details[^>]* open><summary>Edit draft<\/summary>/);
    assert.equal((await webPost('archive-experience',webCopyId)).status,303);
    assert.match(await (await adminGet('view=operations&section=events&archived=1&details='+webCopyId)).text(),/Restore to active list/);
    assert.equal((await webPost('restore-experience',webCopyId)).status,303);
    assert.match(await (await adminGet('view=operations&section=events&archived=1')).text(),/No experiences to display/);
    const staffCookie = await webSession('staff@example.test');
    assert.equal((await webRead('view=settings',staffCookie)).status,403);
    assert.doesNotMatch(await (await fetch(base+'/index.php?view=home&requests=reviewed',{headers:{Cookie:staffCookie}})).text(),/interest@example\.test|Website requests/);
    assert.equal((await requestAction(staffCookie,'archive')).status,403);
    const staffPanel = await (await fetch(base + '/index.php?view=operations&section=users',{headers:{Cookie:staffCookie}})).text();
    assert.match(staffPanel,/Assigned Experiences/);
    assert.doesNotMatch(staffPanel,/Search verified members|Create draft/);
    assert.doesNotMatch(staffPanel,/SMTP Providers|Payment Providers/);
    assert.throws(()=>cli(['bin/club.php','invite-admin',guest.user.email,'Do not change existing member']));
    const exitPanel=await appEntry(guest.token);
    const exitCookie=exitPanel.headers.get('set-cookie').split(';')[0];
    const signOut=await webAction('view=home',exitCookie,{action:'logout'});
    assert.equal(signOut.status,303);
    assert.match(signOut.headers.get('location'),/view=login/);
    assert.equal((await api('session',undefined,guest.token)).status,401);
    assert.equal((await appEntry(guest.token)).status,401);
    const updatedEmail='updated-guest@example.test';
    const guestCookieForSettings=await webSession(guest.user.email);
    assert.equal((await webAction('view=settings',guestCookieForSettings,{
        action:'change-email',email:updatedEmail,current_password:signup.password
    })).status,303);
    const confirmation=JSON.parse((await readFile(join(dir,'mail.jsonl'),'utf8')).trim().split('\n').at(-1));
    assert.equal(confirmation.to,updatedEmail);
    const confirmationUrl = new URL(confirmation.url);
    assert.equal(confirmationUrl.searchParams.get('view'),'confirm-email');
    const confirmPage=await fetch(confirmationUrl);
    const confirmCookie=confirmPage.headers.get('set-cookie').split(';')[0];
    assert.match(await confirmPage.text(),/Confirm your new email/);
    assert.ok((await (await webRead('view=settings',guestCookieForSettings)).text()).includes(guest.user.email));
    const confirmed=await webAction(confirmationUrl.search.slice(1),confirmCookie,{
        action:'confirm-email',email:updatedEmail,token:confirmationUrl.searchParams.get('token')
    });
    assert.equal(confirmed.status,303);
    assert.equal((await webRead('view=settings',guestCookieForSettings)).status,200);
    assert.doesNotMatch(await (await webRead('view=settings',guestCookieForSettings)).text(),/Change password/);
    const guestLogin=await api('login',{email:updatedEmail,password:signup.password});
    assert.equal(guestLogin.status,200);
    const guestPanel=await appEntry((await guestLogin.json()).token);
    const guestPanelCookie=guestPanel.headers.get('set-cookie').split(';')[0];
    const passwordChange=await webAction('view=settings',guestPanelCookie,{
        action:'change-password',current_password:signup.password,new_password:'new disposable passphrase',confirm_password:'new disposable passphrase'
    });
    assert.equal(passwordChange.status,303);
    assert.match(passwordChange.headers.get('location'),/view=login/);
    const deleteCookie=await webSession(updatedEmail,'new disposable passphrase');
    assert.equal((await webAction('view=delete',deleteCookie,{action:'delete',password:'new disposable passphrase'})).status,422);
    assert.equal((await webAction('view=delete',deleteCookie,{action:'delete',confirm:'1',retain_records:'1',password:'new disposable passphrase'})).status,303);
    assert.equal((await api('login',{email:updatedEmail,password:'new disposable passphrase'})).status,401);
    assert.equal((await api('delete',{password:signup.password,confirm:true},token)).status,200);
    assert.equal((await api('home',undefined,token)).status,401);
    console.log('HTTP smoke passed: signup, member and sponsor profiles, sponsor proposals and check-in, courtesy terms and renewal, custom tiers, ticket and check-in, free RSVP/waitlist, private connections and album, admin enrollment and deletion.');
} finally {
    server.kill();
}
