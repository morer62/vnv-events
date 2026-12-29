import assert from 'node:assert/strict';
import { execFileSync, spawn } from 'node:child_process';
import { createServer } from 'node:net';
import { mkdtemp, readFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { chromium } from 'playwright';

const socket = createServer();
await new Promise(resolve => socket.listen(0, '127.0.0.1', resolve));
const port = socket.address().port;
await new Promise(resolve => socket.close(resolve));
const output = await mkdtemp(join(tmpdir(), 'waterfront-visual-'));
const base = `http://127.0.0.1:${port}`;
const env = { ...process.env, WATERFRONT_ENV:'local', WATERFRONT_URL:base,
  WATERFRONT_DSN:'sqlite:' + join(output, 'visual.sqlite'), WATERFRONT_CAPTURE_DIR:output,
  WATERFRONT_PAYMENT_SETTINGS_KEY:'', WATERFRONT_PAYMENT_SETTINGS_KEY_FILE:join(output,'payment-settings.key') };
execFileSync('php', ['bin/club.php', 'migrate'], { env, windowsHide:true });
const server = spawn('php', ['-S', `127.0.0.1:${port}`, '-t', 'public'], { env, windowsHide:true, stdio:'ignore' });
const browser = await chromium.launch({ headless:true, executablePath:process.env.WATERFRONT_QA_CHROME || undefined });
const password = 'visual QA session 2026';

async function api(action, data, token) {
  const headers = { 'Content-Type':'application/json' };
  if (token) headers.Authorization = 'Bearer ' + token;
  return fetch(`${base}/api.php?action=${action}`, { method:data === undefined ? 'GET' : 'POST', headers,
    body:data === undefined ? undefined : JSON.stringify(data) });
}
async function account(role) {
  const email = `${role}@visual-waterfront.example.test`;
  const info = { email, name:`Visual ${role}`, password, adult_terms:true, county:'Broward' };
  execFileSync('php',['-r','require "src/bootstrap.php"; (new Club(connectClub(),sendClubLink(...)))->signup(json_decode($argv[1],true));',JSON.stringify(info)],{env,windowsHide:true});
  const mail = JSON.parse((await readFile(join(output, 'mail.jsonl'), 'utf8')).trim().split('\n').at(-1));
  assert.equal((await api('verify', { token:new URL(mail.url).searchParams.get('token') })).status, 200);
  if (role !== 'member') execFileSync('php', ['bin/club.php', 'grant', role, email], { env, windowsHide:true });
  return email;
}
async function signIn(page, email) {
  await page.goto(`${base}/index.php?view=login`);
  await page.locator('input[name="email"]').fill(email);
  await page.locator('input[name="password"]').fill(password);
  await page.getByRole('button', { name:'Sign in' }).click();
  await page.locator('.wf-panel').waitFor();
}
async function noOverflow(page) {
  const excess = await page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
  assert.ok(excess <= 2, `horizontal overflow: ${excess}px`);
}

try {
  for (let i=0; i<30; i++) {
    try { if ((await fetch(base)).ok) break; } catch { await new Promise(resolve => setTimeout(resolve, 100)); }
  }
  const admin = await account('admin');
  const staff = await account('staff');
  const member = await account('member');
  const adminSession = await (await api('login', { email:admin, password })).json();
  const memberId = (await (await api('login', { email:member, password })).json()).user.id;
  assert.equal((await api('member-status', { member:memberId, status:'active' }, adminSession.token)).status, 200);

  const page = await browser.newPage({ viewport:{width:1440,height:900}, deviceScaleFactor:1 });
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto(`${base}/index.php?view=login`);
  await page.getByRole('heading', { name:'Sign in' }).waitFor();
  assert.match(await page.locator('.wf-auth-card h1').evaluate(el => getComputedStyle(el).fontFamily), /Baskervville/);
  await noOverflow(page);
  await page.screenshot({ path:join(output,'login-desktop.png'), fullPage:true });
  await page.setViewportSize({width:390,height:844});
  await noOverflow(page);
  await page.screenshot({ path:join(output,'login-mobile.png'), fullPage:true });

  await page.setViewportSize({width:1440,height:900});
  await signIn(page, admin);
  await page.getByRole('heading', { name:'Your club, at a glance.' }).waitFor();
  assert.equal(await page.locator('.wf-home-intro h1').evaluate(el => getComputedStyle(el).color), 'rgb(20, 47, 58)', 'the light dashboard uses dark ink');
  assert.equal(await page.getByRole('navigation',{name:'Review queues'}).getByRole('link').count(),3);
  await noOverflow(page);
  await page.screenshot({ path:join(output,'admin-desktop.png'), fullPage:true });
  assert.equal(await page.locator('#wf-sidebar').evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(247, 244, 236)', 'Waterfront sidebar uses the light club palette');
  assert.equal(await page.locator('.wf-topbar').evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(255, 253, 248)', 'Waterfront header uses the paper palette');
  assert.notEqual(await page.locator('.wf-panel.wrapper').evaluate(el => getComputedStyle(el).transitionDuration), '0s', 'desktop sidebar must animate');
  if (!process.argv.includes('--web-only')) {
  await page.goto(`${base}/index.php?view=operations&section=payment-settings`);
  await page.getByRole('heading', { name:'Payment Providers', exact:true, level:1 }).waitFor();
  assert.match(await page.locator('.wf-header-title small').innerText(), /Level 1/i);
  assert.match(await page.locator('.wf-payment-notice').innerText(), /New membership payments are paused/);
  await noOverflow(page);
  await page.screenshot({ path:join(output,'payment-settings-desktop.png'), fullPage:true });
  await page.setViewportSize({width:390,height:844});
  await page.waitForTimeout(300);
  await noOverflow(page);
  await page.screenshot({ path:join(output,'payment-settings-mobile.png'), fullPage:true });
  await page.getByRole('button', { name:'Initialize private payment storage' }).click();
  await page.getByRole('button', {name:'Add Payment Provider',exact:true}).click();
  await page.getByRole('heading', { name:'Add payment provider' }).waitFor();
  await noOverflow(page);
  await page.screenshot({ path:join(output,'payment-provider-form-mobile.png'), fullPage:true });
  await page.locator('input[name="provider_name"]').fill('QA Stripe Sandbox');
  await page.locator('input[name="public_key"]').fill('pk_test_QaVisual123');
  await page.locator('input[name="secret_key"]').fill('sk_test_QaVisual123');
  await page.locator('input[name="webhook_secret"]').fill('whsec_QaVisual123');
  await page.getByRole('button', { name:'Add provider' }).click();
  await page.getByText('QA Stripe Sandbox').waitFor();
  await noOverflow(page);
  await page.screenshot({ path:join(output,'payment-provider-list-mobile.png'), fullPage:true });
  }
  await page.setViewportSize({width:1440,height:900});
  await page.goto(`${base}/index.php?view=operations&section=users&tab=team`);
  await page.getByRole('heading', { name:'My Users' }).waitFor();
  assert.equal(await page.getByRole('link', { name:'Team Members' }).getAttribute('aria-current'), 'page');
  await page.getByRole('link', { name:'Add New User' }).click();
  assert.equal(await page.locator('#invite-team').getAttribute('open'), '');
  await noOverflow(page);
  await page.screenshot({ path:join(output,'users-team-desktop.png'), fullPage:true });
  await page.getByRole('link', { name:'Members & Partners', exact:true }).click();
  await page.getByRole('heading', { name:'My Users' }).waitFor();
  assert.equal(await page.getByRole('link', { name:'Members & Partners', exact:true }).getAttribute('aria-current'), 'page');
  await page.screenshot({ path:join(output,'users-members-desktop.png'), fullPage:true });
  await page.setViewportSize({width:390,height:844});
  await page.waitForTimeout(300);
  await noOverflow(page);
  const mobileUsersTable=page.getByRole('region',{name:'Club members'});
  assert.ok(await mobileUsersTable.evaluate(el => el.scrollWidth>el.clientWidth), 'mobile user table must scroll inside its own region');
  await page.screenshot({ path:join(output,'users-members-mobile.png'), fullPage:true });
  await page.getByRole('button', { name:'Toggle navigation' }).click();
  await page.locator('#wf-sidebar').waitFor({state:'visible'});
  await page.waitForTimeout(300);
  await page.screenshot({ path:join(output,'admin-mobile-menu.png') });
  await page.keyboard.press('Escape');
  await page.goto(`${base}/index.php?view=home`);
  await noOverflow(page);
  await page.screenshot({ path:join(output,'admin-mobile.png'), fullPage:true });
  const memberPage = await browser.newPage({ viewport:{width:390,height:844}, deviceScaleFactor:1 });
  await signIn(memberPage, member);
  await memberPage.getByRole('heading', { name:'Welcome, Visual',exact:true }).waitFor();
  const memberCta = memberPage.getByRole('link',{name:'Explore Experiences',exact:true});
  assert.equal(await memberCta.evaluate(el => getComputedStyle(el).color), 'rgb(255, 255, 255)');
  await noOverflow(memberPage);
  await memberPage.screenshot({ path:join(output,'member-mobile.png'), fullPage:true });
  await memberCta.click();
  await memberPage.getByRole('heading',{name:'Discover',exact:true}).waitFor();
  await noOverflow(memberPage);
  const staffPage = await browser.newPage({ viewport:{width:390,height:844} });
  staffPage.on('pageerror', error=>errors.push(error.message));
  await signIn(staffPage,staff);
  await staffPage.getByRole('heading',{name:'Your event workspace'}).waitFor();
  await staffPage.getByRole('button',{name:'Toggle navigation'}).click();
  const staffNav=staffPage.locator('#wf-sidebar');
  await staffNav.getByRole('link',{name:'Assigned Experiences'}).waitFor();
  assert.equal(await staffNav.getByRole('link',{name:'Payment Providers'}).count(),0);
  assert.equal(await staffNav.getByRole('link',{name:'Users',exact:true}).count(),0);
  await staffNav.getByRole('link',{name:'Membership requests',exact:true}).click();
  await staffPage.getByRole('heading',{name:'Membership requests'}).waitFor();
  assert.equal(await staffPage.getByText('Grant complimentary membership',{exact:true}).count(),0);
  await noOverflow(staffPage);
  await staffPage.screenshot({path:join(output,'staff-membership-mobile.png'),fullPage:true});
  assert.deepEqual(errors, []);
  console.log('Waterfront visual QA passed. Screenshots: ' + output);
} finally {
  await browser.close();
  server.kill();
}
