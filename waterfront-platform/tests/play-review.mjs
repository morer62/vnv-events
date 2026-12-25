import assert from 'node:assert/strict';
import { randomBytes } from 'node:crypto';
import { execFileSync, spawn } from 'node:child_process';
import { mkdtemp, mkdir, copyFile, cp } from 'node:fs/promises';
import { join, resolve } from 'node:path';
import { tmpdir } from 'node:os';
import { createServer } from 'node:net';

// Separate temporary checkout, never connect to a configured server or use a real .env.
const parent = await mkdtemp(join(tmpdir(), 'wf-review-qa-'));
const root = join(parent, 'waterfront-platform');
await mkdir(join(parent, 'src', 'Services'), {recursive:true});
await copyFile(resolve('../src/Services/HashService.php'), join(parent, 'src', 'Services', 'HashService.php'));
for (const folder of ['database','src','public','bin']) await cp(resolve(folder), join(root,folder),{recursive:true});
const socket = createServer();
await new Promise(done => socket.listen(0,'127.0.0.1',done));
const port = socket.address().port;
await new Promise(done => socket.close(done));
const url = 'http://127.0.0.1:' + port;
const env = { PATH:process.env.PATH, SystemRoot:process.env.SystemRoot, WATERFRONT_ENV:'local',
    WATERFRONT_URL:url, WATERFRONT_DSN:'sqlite:'+join(parent,'ordinary.sqlite'),
    WATERFRONT_SMTP_PASSWORD:'PRIVATE_FIXTURE', WATERFRONT_PAYMENT_SETTINGS_KEY:'PRIVATE_FIXTURE',
    WATERFRONT_LIVE_CHECKOUT_ENABLED:'1', WATERFRONT_TEST_CHECKOUT_ENABLED:'1', WATERFRONT_CAPTURE_DIR:parent };
const cli = (args,input) => execFileSync('php',args,{cwd:root, env, input, windowsHide:true, encoding:'utf8'});
const passwords = Object.fromEntries(['member','partner','admin','staff'].map(r=>[r,randomBytes(18).toString('hex')]));
cli(['bin/club.php','migrate']);
cli(['bin/prepare-play-review.php'],JSON.stringify(passwords));
assert.equal(cli(['-r', `require 'src/bootstrap.php'; PlayReview::select('', 'member@waterfront-review.invalid');
    echo (int)(setting('WATERFRONT_SMTP_PASSWORD')==='' && setting('WATERFRONT_PAYMENT_SETTINGS_KEY')===''
        && setting('WATERFRONT_LIVE_CHECKOUT_ENABLED')==='0' && setting('WATERFRONT_TEST_CHECKOUT_ENABLED')==='0');`]),'1');
const server = spawn('php',['-S','127.0.0.1:'+port,'-t','public'],{cwd:root, env, windowsHide:true, stdio:'ignore'});
const api = (action,data,token) => fetch(url+'/api.php?action='+action, {
    method:data?'POST':'GET', headers:{'Content-Type':'application/json', ...(token?{'X-Waterfront-Session':'Bearer '+token}:{})},
    body:data?JSON.stringify(data):undefined
});
try {
    for (let i=0; i<40; i++) {
        try { if ((await api('home')).ok) break; } catch { await new Promise(done=>setTimeout(done,100)); }
    }
    const tokens = {};
    for (const [role,password] of Object.entries(passwords)) {
        const email=role+'@waterfront-review.invalid';
        const response=await api('login',{email,password});
        assert.equal(response.status,200,role);
        const {user,token}=await response.json();
        assert.equal(user.role, ['member','partner'].includes(role)?'member':role);
        assert.equal(user.status,'active');
        assert.match(token,/^[a-f0-9]{64}$/);
        tokens[role]=token;
        const home=await (await api('home',undefined,token)).json();
        assert.equal(home.sponsor_active,role==='partner');
        if (role==='member') assert.equal(home.reservations.length,1);
        const ops=await api('operations',undefined,token);
        assert.equal(ops.status,['admin','staff'].includes(role)?200:403);
        if (role==='staff') assert.equal((await ops.json()).experiences.length,1);
        if (role==='staff') continue;
        const panel=await fetch(url+'/index.php?view=home',{headers:{'X-Waterfront-Session':'Bearer '+token,'X-Waterfront-Panel':'1'}});
        assert.equal(panel.status,200,role);
        const html=await panel.text();
        assert.match(html,/Review workspace/);
        assert.doesNotMatch(html,/PRIVATE_FIXTURE/);
        const cookie=panel.headers.get('set-cookie').split(';')[0];
        const views=role==='admin'?['operations&section=users','operations&section=events','operations&section=crm',
            'operations&section=payment-settings','operations&section=smtp-settings','operations&section=membership',
            'operations&section=annual-billing','operations&section=sponsors']:['profile','messages','experiences','mine',
            ...(role==='partner'?['hosted-experiences','organization']:['week'])];
        for (const view of views) {
            const page=await fetch(url+'/index.php?view='+view,{headers:{Cookie:cookie}, redirect:'manual'});
            assert.equal(page.status,200,role+' '+view);
            const text=await page.text();
            assert.match(text,/Review workspace/,view);
            assert.doesNotMatch(text,/PRIVATE_FIXTURE/);
        }
        console.log('PASS',role,'API and panel');
    }
    for (const action of ['payment-provider-save','smtp-settings-save','annual-membership-checkout','delete','member-invite']) {
        assert.equal((await api(action,{},tokens.admin)).status,403,action);
    }
    const users=(await (await api('members',undefined,tokens.admin)).json()).members;
    const member=users.find(u=>u.email==='member@waterfront-review.invalid');
    const sample=users.find(u=>u.email==='applicant@waterfront-review.invalid');
    assert.equal((await api('member-status',{member:member.id,status:'suspended'},tokens.admin)).status,403);
    assert.equal((await api('member-status',{member:sample.id,status:'suspended'},tokens.admin)).status,200);
    assert.equal((await api('payment-provider-key-init',{},tokens.admin)).status,200);
    assert.equal((await api('smtp-key-init',{},tokens.admin)).status,200);
    const demoProvider={provider_type:'stripe',environment:'sandbox',provider_name:'Sample provider',
        public_key:'pk_test_ReviewDemo',secret_key:'sk_test_ReviewDemo',webhook_secret:'whsec_ReviewDemo'};
    const provider=await api('payment-provider-save',demoProvider,tokens.admin);
    assert.equal(provider.status,200);
    const id=cli(['-r',`require 'src/bootstrap.php'; PlayReview::select('', 'admin@waterfront-review.invalid');
        echo connectClub()->query('SELECT id FROM club_payment_providers')->fetchColumn();`]);
    assert.match((await (await api('payment-provider-verify',{provider_id:id},tokens.admin)).json()).message,/locally/);
    const smtp={smtp_host:'smtp.example.invalid',smtp_port:587,smtp_security:'tls',smtp_user:'demo',
        smtp_password:'ReviewDemo',from_email:'demo@example.invalid',from_name:'Demo'};
    assert.match((await (await api('smtp-settings-save',smtp,tokens.admin)).json()).message,/locally/);
    assert.equal((await api('smtp-settings-save',{...smtp,smtp_host:'smtp.example.org'},tokens.admin)).status,403);
    assert.equal((await api('payment-provider-save',{...demoProvider,environment:'production'},tokens.admin)).status,403);
    console.log('PASS isolated providers, sample applicant, protected shared accounts');
    assert.equal((await api('login',{email:'admin@waterfront-review.invalid',password:passwords.partner})).status,401);
    assert.equal((await api('login',{email:'admin@waterfront-review.invalid',password:passwords.admin},tokens.member)).status,403);
    assert.equal((await api('signup',{email:'admin@waterfront-review.invalid'})).status,403);
    assert.equal((await api('members',undefined,tokens.member)).status,403);
    assert.equal((await api('session',undefined,tokens.admin.slice(0,-1)+(tokens.admin.endsWith('a')?'b':'a'))).status,401);
    assert.equal(cli(['-r',`require 'src/bootstrap.php'; echo connectClub()->query('SELECT COUNT(*) FROM club_users')->fetchColumn();`]),'0');
    assert.equal((await api('logout',{},tokens.admin)).status,200);
    assert.equal((await api('session',undefined,tokens.admin)).status,401);
    console.log('PASS credential boundaries, role isolation, provider and email restrictions, logout');
} finally { server.kill(); }
