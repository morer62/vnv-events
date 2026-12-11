import assert from 'node:assert/strict';
import { spawn, execFileSync } from 'node:child_process';
import { mkdtemp, readFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { createServer } from 'node:net';
import { createHmac } from 'node:crypto';

const socket = createServer();
await new Promise(resolve => socket.listen(0, '127.0.0.1', resolve));
const port = socket.address().port;
await new Promise(resolve => socket.close(resolve));
const dir = await mkdtemp(join(tmpdir(), 'waterfront-http-'));
const origin = 'http://127.0.0.1:' + port;
const mounted = process.argv.includes('--mounted');
const ticketWebhook = process.argv.includes('--ticket-webhook');
const base = origin + (mounted ? '/club' : '');
const env = { ...process.env, WATERFRONT_ENV:'local', WATERFRONT_URL:base, WATERFRONT_DSN:'sqlite:' + join(dir,'sandbox.sqlite'), WATERFRONT_CAPTURE_DIR:dir,
    WATERFRONT_STRIPE_KEY:'sk_test_HttpChecksOnly', WATERFRONT_STRIPE_WEBHOOK_SECRET:'whsec_HttpChecksOnly', WATERFRONT_TEST_CHECKOUT_ENABLED:'0',
    WATERFRONT_TICKET_SANDBOX_WEBHOOK_ENABLED:ticketWebhook ? '1' : '0', WATERFRONT_TICKET_SANDBOX_ACCOUNT:'platform',
    WATERFRONT_TICKET_SANDBOX_WEBHOOK_SECRET:'whsec_HttpTicketFixtureOnly' };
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
    const ticketWebhookUrl=base+'/ticket-sandbox-webhook.php';
    assert.equal((await fetch(ticketWebhookUrl)).status,ticketWebhook?405:404,'ticket webhook is off by default and accepts POST only when enabled');
    assert.equal((await fetch(ticketWebhookUrl,{method:'POST',body:'{}'})).status,ticketWebhook?400:404,'ticket webhook does not accept unsigned payloads');
    if (ticketWebhook) {
        const body=JSON.stringify({object:'event',id:'evt_HttpTicketFixture',type:'checkout.session.expired',livemode:false,
            data:{object:{object:'checkout.session',id:'cs_test_HttpTicketFixture',
                metadata:{waterfront_program:'event_ticket',hold_id:'ab'.repeat(16)},customer_details:{email:'not-in-queue@example.test'}}}});
        const time=Math.floor(Date.now()/1000);
        const digest=createHmac('sha256',env.WATERFRONT_TICKET_SANDBOX_WEBHOOK_SECRET).update(time+'.'+body).digest('hex');
        const signature='t='+time+',v1='+digest;
        for (let i=0;i<2;i++) {
            assert.equal((await fetch(ticketWebhookUrl,{method:'POST',headers:{'Stripe-Signature':signature},body})).status,204);
        }
        const row=JSON.parse(cli(['-r','require "src/bootstrap.php"; echo json_encode(connectClub()->query("SELECT * FROM club_event_ticket_notifications")->fetchAll());']));
        assert.equal(row.length,1,'two signed HTTP deliveries store just one notification');
        assert.equal(row[0].status,'queued','HTTP acknowledgement does not fulfill a ticket');
        assert.ok(!JSON.stringify(row[0]).includes('not-in-queue'),'the provider payload is not stored');
    }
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
    for (const id of [dashboard.user.id, guest.user.id]) {
        assert.equal((await api('member-status',{member:id,status:'active'},admin.token)).status,200);
    }
    assert.equal((await (await api('home',undefined,token)).json()).member_region.county,'Broward');
    const partnerFixture = {category:'dining-social',name:'QA Local Partner',summary:'Disposable local-only partner',
      area:'Broward',benefit:'QA benefit',website:'https://example.test/qa',logo_url:'',sort_order:1,status:'draft'};
    assert.equal((await api('partner-save',partnerFixture,staff.token)).status,403);
    const savedPartner = await api('partner-save',partnerFixture,admin.token);
    assert.equal(savedPartner.status,200);
    const partnerId = (await savedPartner.json()).partner;
    assert.match(partnerId,/^[a-f0-9]{32}$/);
    assert.equal((await (await api('home',undefined,token)).json()).partner_categories.find(c=>c.slug==='dining-social').partners.length,0);
    assert.equal((await api('partner-save',{...partnerFixture,partner:partnerId,status:'published'},admin.token)).status,200);
    assert.equal((await (await api('home',undefined,token)).json()).partner_categories.find(c=>c.slug==='dining-social').partners[0].name,'QA Local Partner');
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
    assert((await (await api('home',undefined,guest.token)).json()).reservations[0].checked_in_at);

    const event = execFileSync('php',['tests/gallery-fixture.php'],{ env, windowsHide:true, encoding:'utf8' }).trim();
    assert.match(event,/^[a-f0-9]{32}$/);
    assert.equal(cli(['tests/gallery-fixture.php','join-gallery']),event);
    assert.equal((await api('connection-visibility',{enabled:true},staff.token)).status,403);
    assert.equal((await api('connection-request',{member:guest.user.id},token)).status,404);
    assert.equal((await api('connection-visibility',{enabled:true},token)).status,200);
    assert.equal((await api('connection-visibility',{enabled:true},guest.token)).status,200);
    const candidates = (await (await api('home',undefined,token)).json()).connections.suggestions;
    assert.deepEqual(candidates,[{id:guest.user.id,name:guest.user.name}]);
    assert.equal((await api('connection-request',{member:guest.user.id},token)).status,200);
    assert.equal((await api('connection-request',{member:guest.user.id},token)).status,409);
    assert.deepEqual((await (await api('home',undefined,guest.token)).json()).connections.incoming,[{id:dashboard.user.id,name:dashboard.user.name}]);
    assert.equal((await api('connection-response',{member:dashboard.user.id,accept:true},guest.token)).status,200);
    assert.deepEqual((await (await api('home',undefined,token)).json()).connections.accepted,[{id:guest.user.id,name:guest.user.name}]);
    assert.equal((await api('connection-block',{member:guest.user.id},token)).status,200);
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
    assert.match(memberPanel,/Welcome, QA Member/);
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
    for (const [view, heading] of [['experiences','Discover'],['mine','My Events'],['profile','Profile'],['notices','Notifications']]) {
        const page = await fetch(base + '/index.php?view=' + view,{headers:{Cookie:loggedCookie}});
        assert.equal(page.status,200);
        assert.match(await page.text(),new RegExp('<h1[^>]*>' + heading + '</h1>','i'));
    }
    const albumPage = await fetch(base + '/index.php?' + new URLSearchParams({view:'memories',experience:event}),{headers:{Cookie:loggedCookie}});
    assert.equal(albumPage.status,200);
    assert.match(await albumPage.text(), /Awaiting review/);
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
    const adminCookie = await webSession(firstAdmin);
    const adminGet = path => fetch(base + '/index.php?' + path,{headers:{Cookie:adminCookie}});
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
    assert.match(paymentPage,/Membership checkout: Closed/);
    const memberDirectory = await (await adminGet('view=operations&section=users&tab=members&q=QA%20Member')).text();
    assert.match(memberDirectory,/test-local@example.test/);
    assert.match(memberDirectory,/Club capacity by county/);
    assert.match(memberDirectory,/Team Members/);
    const teamDirectory = await (await adminGet('view=operations&section=users&tab=team')).text();
    assert.match(teamDirectory,/Add New User/);
    assert.match(teamDirectory,/Send invitation/);
    assert.match(teamDirectory,/Level 1 · Administrator/);
    assert.match(await (await adminGet('view=operations&section=partners')).text(),/Create partner draft/);
    const searched = await (await adminGet('view=operations&section=users&tab=members&q=NoSuchMember')).text();
    assert.match(searched,/No verified members found/);
    assert.doesNotMatch(searched,/test-local@example.test/);
    const eventPanel = await (await adminGet('view=operations&section=events')).text();
    assert.match(eventPanel,/Create draft/);
    assert.match(eventPanel,/Archived \(0\)/);
    const adminCsrf = eventPanel.match(/name="csrf" value="([a-f0-9]{64})"/)[1];
    const webPost = (action, experience) => fetch(base + '/index.php?view=operations&section=events', {
      method:'POST',redirect:'manual',headers:{Cookie:adminCookie},
      body:new URLSearchParams({action,csrf:adminCsrf,experience})
    });
    const webDuplicate = await webPost('duplicate-experience',eventId);
    assert.equal(webDuplicate.status,303);
    assert.match(webDuplicate.headers.get('location'),/\?view=operations&section=events&edit=[a-f0-9]{32}#experience-[a-f0-9]{32}/);
    const webCopyId = new URL(webDuplicate.headers.get('location'),base).searchParams.get('edit');
    assert.match(await (await adminGet('view=operations&section=events&edit=' + webCopyId)).text(),/<details open><summary>Edit draft<\/summary>/);
    assert.equal((await webPost('archive-experience',webCopyId)).status,303);
    assert.match(await (await adminGet('view=operations&section=events&archived=1')).text(),/Restore to active list/);
    assert.equal((await webPost('restore-experience',webCopyId)).status,303);
    assert.match(await (await adminGet('view=operations&section=events')).text(),/Archived \(0\)/);
    const staffCookie = await webSession('staff@example.test');
    const staffPanel = await (await fetch(base + '/index.php?view=operations&section=users',{headers:{Cookie:staffCookie}})).text();
    assert.match(staffPanel,/Assigned Experiences/);
    assert.doesNotMatch(staffPanel,/Search verified members|Create draft/);
    assert.doesNotMatch(staffPanel,/SMTP Providers|Payment Providers/);
    assert.throws(()=>cli(['bin/club.php','invite-admin',guest.user.email,'Do not change existing member']));
    assert.equal((await api('delete',{password:signup.password,confirm:true},token)).status,200);
    assert.equal((await api('home',undefined,token)).status,401);
    console.log('HTTP smoke passed: registration, CSRF, January Wednesday 10 AM–1 PM launch-brunch fixture, draft/publication, RSVP, waitlist, assigned-staff check-in, private album, admin enrollment and deletion.');
} finally {
    server.kill();
}
