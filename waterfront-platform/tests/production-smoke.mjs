// Read-only production web smoke. Never prints credentials, session cookies, tokens or page bodies.
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';

const origin = 'https://waterfront.vnvevents.com';
const base = origin + '/club/index.php';
const envFile = process.argv[2];
if (!envFile) throw new Error('Pass the private local environment file path.');
const source = await readFile(envFile, 'utf8');
const values = source.split(/\r?\n/).filter(line => /^(WATER_USER_1|WATER_PASSWORD)\s*=/.test(line))
  .map(line => line.match(/^([^=]+)=(.*)$/)?.slice(1)).filter(Boolean);
const password = values.find(([key]) => key.trim() === 'WATER_PASSWORD')?.[1].trim();
const emails = [...new Set(values.filter(([key]) => key.trim() === 'WATER_USER_1')
  .map(([, value]) => value.trim().replace(/^['"]|['"]$/g, '')))]
  .filter(email => ['info@vnvevents.com', 'manager@vnvevents.com'].includes(email));
assert.ok(password && emails.length === 2, 'The expected private QA configuration is missing.');

for (const email of emails) {
  const first = await fetch(base + '?view=login', { redirect: 'manual' });
  assert.equal(first.status, 200, 'Login page unavailable');
  let cookie = first.headers.get('set-cookie')?.split(';')[0];
  const html = await first.text();
  const csrf = html.match(/name="csrf" value="([a-f0-9]{64})"/)?.[1];
  assert.ok(cookie && csrf && html.includes('Sign in'), 'Login page incomplete');
  const form = new URLSearchParams({ csrf, action: 'login', email, password });
  const login = await fetch(base + '?view=login', {
    method: 'POST', redirect: 'manual', headers: { Cookie: cookie, 'Content-Type': 'application/x-www-form-urlencoded' }, body: form,
  });
  assert.equal(login.status, 303, 'Waterfront sign-in failed');
  cookie = login.headers.get('set-cookie')?.split(';')[0] || cookie;
  try {
    for (const [view, marker] of [
      ['?view=dashboard', 'Your club, at a glance.'],
      ['?view=operations&section=users', 'Search by name or email'],
      ['?view=operations&section=membership', 'Renewal requests'],
      ['?view=operations&section=sponsors', 'Sponsors &amp; Partners'],
      ['?view=operations&section=crm', 'CRM Leads'],
      ...(process.argv.includes('--crm') ? [
        ['?view=operations&section=crm&group=partners', 'Sponsors &amp; Media'],
        ['?view=operations&section=crm-lead&group=members', 'Founding Mom Prospects'],
        ['?view=operations&section=crm-settings&type=status', 'To Be Contacted'],
      ] : []),
      ['?view=operations&section=events', 'New free experience'],
      ...(process.argv.includes('--hosted') ? [
        ['?view=operations&section=events&host=waterfront', 'Hosted by'],
        ['?view=operations&section=events&host=sponsors&archived=1', 'All sponsors'],
      ] : []),
      ...(process.argv.includes('--portal-audit') ? [
        ['?view=operations&section=sponsors&tab=pending', '<h1>Sponsors &amp; Partners</h1>'],
        ['?view=operations&section=users&tab=suspended', 'Suspended accounts cannot sign in'],
        ['?view=operations&section=events&archived=1', 'Archived experiences'],
        ['?view=operations&section=partner-categories', 'Partner Categories'],
        ['?view=operations&section=payment-settings', 'Payment Providers'],
        ['?view=operations&section=smtp-settings', 'SMTP Providers'],
      ] : []),
      ...(process.argv.includes('--annual') ? [['?view=operations&section=annual-billing'+(process.argv.includes('--opening')?'&edit=1':''), 'Membership Pricing &amp; Payments']] : []),
      ...(process.argv.includes('--dashboard-tables') ? [
        ['?view=operations&section=events', 'aria-label="Weekly experience calendar"'],
        ['?view=operations&section=events&mode=list', 'id="experiences-table"'],
        ['?view=operations&section=users&tab=members', 'id="users-table"'],
        ['?view=operations&section=crm', 'aria-label="CRM leads"'],
        ['?view=operations&section=smtp-settings', 'aria-label="SMTP provider status"'],
        ['?view=operations&section=annual-billing', 'aria-label="Membership rates"'],
      ] : []),
      ...(process.argv.includes('--users') ? [['?view=operations&section=users&tab=members', 'Add Member or Partner']] : []),
      ...(process.argv.includes('--service-area') ? [['?view=operations&section=service-area', 'Accepted Florida counties']] : []),
    ]) {
      const response = await fetch(base + view, { headers: { Cookie: cookie }, redirect: 'manual' });
      assert.equal(response.status, 200, `Private page ${view} unavailable`);
      const page = await response.text();
      assert.ok(page.includes(marker) && !page.includes('The club is temporarily unavailable.'), `Private page ${view} is incomplete`);
      if (process.argv.includes('--opening') && view.includes('section=annual-billing&edit=1') && email === emails[0]) {
        const status = page.match(/id="annual-gateway"[\s\S]*?<p role="status"><strong>(Payments enabled|Payment settings|Payment setup required)<\/strong>/)?.[1];
        assert.ok(status && !page.includes('name="opens_at"'), 'Membership payment settings unavailable');
        console.log(`Membership payments: ${status}.`);
      }
      if (process.argv.includes('--interest') && view === '?view=dashboard') {
        assert.ok(page.includes('id="website-requests"') && page.includes('Pending follow-up')
          && !page.includes('Website requests are temporarily unavailable.'), 'Website request queue or migration is not ready');
      }
      if (view.includes('section=events')) assert.ok(page.includes('>Archived</a>'), 'Experience archive is not deployed');
      if (view === '?view=operations&section=events&mode=list') {
        const experience=page.match(/&amp;details=([a-f0-9]{32})/)?.[1];
        if (experience) {
          const guests=await fetch(base+'?view=operations&section=events&details='+experience+'&tab=guests',
            {headers:{Cookie:cookie},redirect:'manual'});
          assert.equal(guests.status,200,'Experience guest workspace unavailable');
          const guestPage=await guests.text();
          assert.ok(guestPage.includes('aria-label="Experience workspace"') && guestPage.includes('id="roster-results"'),
            'Reservations and check-in must appear inside the selected experience');
        }
      }
      if (view.includes('section=users&tab=members')) assert.match(page,/<th scope="col">Payment<\/th>/);
      if (process.argv.includes('--dashboard-tables') && view.includes('section=users&tab=members')) {
        const accountId=page.match(/\bperson=([a-f0-9]{32})/)?.[1];
        if (accountId) {
          const details=await fetch(base+'?view=operations&section=users&tab=members&person='+accountId,{headers:{Cookie:cookie},redirect:'manual'});
          assert.equal(details.status,200,'Account details unavailable');
          const profile=await details.text();
          assert.match(profile,/Registration interests/);
          assert.match(profile,/Save account details/);
        }
      }
      if (view.includes('section=service-area')) {
        for (const county of ['Broward','Miami-Dade','Palm Beach']) assert.ok(page.includes('Pause '+county));
      }
    }
    if (process.argv.includes('--portal-audit')) {
      for (const oldSection of ['roster','partners','partner-codes']) {
        const alias=await fetch(base+'?view=operations&section='+oldSection,{headers:{Cookie:cookie},redirect:'manual'});
        assert.equal(alias.status,303,'Old section must redirect: '+oldSection);
        assert.match(alias.headers.get('location'),oldSection==='roster'?/section=events/:/section=sponsors/);
      }
      const missing=await fetch(base+'?view=operations&section=does-not-exist',{headers:{Cookie:cookie},redirect:'manual'});
      assert.equal(missing.status,404,'Unknown modules must not render Experiences');
      assert.match(await missing.text(),/This section is unavailable/);
    }
    if (process.argv.includes('--signup-guard')) {
      for (const view of ['signup','signup-sent','login']) {
        const authPage=await fetch(base+'?view='+view,{headers:{Cookie:cookie},redirect:'manual'});
        assert.equal(authPage.status,303,'A signed-in visitor must not see '+view);
        assert.equal(authPage.headers.get('location'),'index.php?view=dashboard');
      }
      console.log('Signed-in visitors return to their dashboard from public auth pages.');
    }
  } finally {
    const current = await fetch(base + '?view=profile', { headers: { Cookie: cookie } });
    const profile = await current.text();
    const freshCsrf = profile.match(/name="csrf" value="([a-f0-9]{64})"/)?.[1];
    assert.ok(freshCsrf, 'Unable to close the web QA session');
    const logout = await fetch(base + '?view=profile', {
      method: 'POST', redirect: 'manual', headers: { Cookie: cookie, 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ csrf: freshCsrf, action: 'logout' }),
    });
    assert.equal(logout.status, 303, 'Unable to close the web QA session');
  }
  if (process.argv.includes('--web-only')) {
    console.log('Web Level 1 sign-in, private views, and sign-out OK');
    continue;
  }
  const apiLogin = await fetch(origin + '/club/api.php?action=login', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, password }),
  });
  assert.equal(apiLogin.status, 200, 'Native API sign-in failed');
  const session = await apiLogin.json();
  assert.equal(session.user?.role, 'admin', 'The native session has the wrong role');
  assert.ok(session.token && !JSON.stringify(session.user).includes(password), 'Native session is incomplete');
  try {
    const mobileHome = await fetch(origin + '/club/api.php?action=home', {
      // Exercise the cPanel fallback by itself; its PHP handler may strip Authorization.
      headers: { 'X-Waterfront-Session': `Bearer ${session.token}` },
    });
    assert.equal(mobileHome.status, 200, 'Native authenticated home unavailable');
    const mobileData = await mobileHome.json();
    assert.equal(mobileData.user?.role, 'admin');
    for (const action of ['operations','members']) {
      const response = await fetch(origin + `/club/api.php?action=${action}`, {
        headers: { 'X-Waterfront-Session': `Bearer ${session.token}` },
      });
      assert.equal(response.status, 200, `Native ${action} view unavailable`);
      const payload = await response.json();
      assert.ok(action === 'operations'
        ? Array.isArray(payload.experiences) && Array.isArray(payload.archived_experiences)
        : Array.isArray(payload.members));
    }
  } finally {
    const apiLogout = await fetch(origin + '/club/api.php?action=logout', {
      method: 'POST', headers: { 'X-Waterfront-Session': `Bearer ${session.token}`, 'Content-Type': 'application/json' }, body: '{}',
    });
    assert.equal(apiLogout.status, 200, 'Unable to close the native QA session');
  }
  console.log('Level 1 web and API smoke passed');
}
const publicPages = ['/', '/login/', '/dashboard/', '/club/index.php?view=signup','/club/index.php?view=forgot',
  '/club/index.php?view=privacy','/club/index.php?view=terms','/club/index.php?view=guidelines'];
if (!process.argv.includes('--web-only')) publicPages.push('/club/api.php?action=home');
if (process.argv.includes('--annual')) {
  const landing = await fetch(origin + '/');
  assert.equal(landing.status,200);
  const html = await landing.text();
  assert.doesNotMatch(html,/wf-founding-price|Standard annual membership:|\$\d/,'Annual prices belong in the private portal');
  assert.match(html,/<video class="wf-hero-preview" muted loop playsinline[^>]+\/media\/club-preview\.webp/);
  assert.match(html,/<source[^>]+\/media\/club-preview\.mp4/);
  const mediaUrls = Array.from(html.matchAll(/<source[^>]+src="([^"]+\/media\/[\w-]+\.mp4(?:\?[^"]*)?)"/g),match=>match[1]);
  assert.equal(new Set(mediaUrls).size,8,'Home must render the preview, club film and all six experience videos');
  for (const url of mediaUrls) {
    const clip = await fetch(new URL(url,origin),{headers:{Range:'bytes=0-63'}});
    try {
      assert.equal(clip.status,206,'An original clip is missing or cannot be streamed');
      assert.match(clip.headers.get('content-type') ?? '',/^video\/mp4/);
    } finally { await clip.body?.cancel(); }
  }
  console.log('Waterfront home includes the silent preview and seven other streamable videos, without public pricing.');
  const signup = await fetch(origin + '/club/index.php?view=signup');
  assert.equal(signup.status,200);
  const profileTypes = await signup.text();
  assert.ok(profileTypes.includes('name="program" value="member"') && profileTypes.includes('name="program" value="sponsor"'),'Signup profile types are missing');
}
if (process.argv.includes('--interest')) {
  const landing = await fetch(origin + '/');
  assert.equal(landing.status, 200);
  const html = await landing.text();
  assert.ok(html.includes('id="wfInterestWizard"') && !html.includes('id="waterfront-form"'), 'Public interest wizard is not deployed');
  assert.match(html,/<input name="phone"[^>]*\brequired\b/,'Member interest must require a phone number');
  assert.ok(html.includes('id="wfInterestInvitation"') && html.includes('name="action" value="signup"')
    && html.includes('name="password"') && !html.includes('name="referral_code"'), 'Unified signup is missing');
  assert.ok(html.includes('class="wf-hero-interest"'), 'Public home does not announce the interest form');
  const portal = await fetch(origin + '/club/');
  assert.equal(portal.status, 200);
  assert.ok((await portal.text()).includes('/?join=1#interest'), 'Public portal still bypasses the interest form');
  const cookie = landing.headers.get('set-cookie')?.split(';')[0];
  const csrf = html.match(/name="_token" value="([a-f0-9]+)"/)?.[1];
  assert.ok(cookie && csrf, 'Missing public wizard CSRF');
  const lookup = (action, location) => fetch(origin + '/?action=apply', {
    method: 'POST', headers: {Cookie:cookie},
    body: new URLSearchParams({action,_token:csrf,location}),
  });
  const result = await lookup('verify_location','West Palm Beach');
  assert.equal(result.status, 200, 'Public coverage lookup failed');
  assert.equal((await result.json()).location?.county, 'Palm Beach');
  const suggestions = await lookup('suggest_location','100 N Andrews Ave Fort Lauderdale');
  assert.equal(suggestions.status, 200, 'Production address autocomplete endpoint is unavailable');
  const address = (await suggestions.json()).suggestions?.find(entry=>/^100 .*Andrews/i.test(entry.value));
  assert.ok(address, 'Maps did not return a street address suggestion');
  const verified = await lookup('verify_location',address.value);
  assert.equal(verified.status, 200, 'Suggested street address could not be verified');
  const location = (await verified.json()).location;
  assert.equal(location?.county, 'Broward');
  assert.equal(location?.city, 'Fort Lauderdale');
  console.log('Invitation, street autocomplete, county coverage and Level 1 queue verified.');
}
if (process.argv.includes('--partner-landing')) {
  const homeResponse=await fetch(origin+'/');
  assert.equal(homeResponse.status,200);
  const home=await homeResponse.text();
  assert.match(home,/href="\/partners\/"[^>]*>Explore partnerships/);
  assert.match(home,/Come for brunch\.[\s\S]*Stay for the friends\.[\s\S]*Save my seat/);
  assert.equal((home.match(/class="wf-experience-reel"/g) ?? []).length,6);
  const partnerResponse=await fetch(origin+'/partners/');
  assert.equal(partnerResponse.status,200);
  const partner=await partnerResponse.text();
  assert.match(partner,/<link rel="canonical" href="https:\/\/waterfront\.vnvevents\.com\/partners\/">/);
  assert.match(partner,/id="waterfront-interest-form"[\s\S]*name="organization"[\s\S]*name="proposal"/);
  assert.match(partner,/<input name="phone"[^>]*\brequired\b/,'Partner proposals must require a phone number');
  assert.match(partner,/name="recaptcha_token"[^>]*data-site-key="[^"]+"/);
  assert.match(partner,/id="wfInterestWizard"/);
  assert.doesNotMatch(partner,/id="wfInterestInvitation"/);
  assert.match(await (await fetch(origin+'/sitemap.xml')).text(),/https:\/\/waterfront\.vnvevents\.com\/partners\//);
  console.log('Partner landing, unified form, invitation and six experience reels verified in production.');
}
if (process.argv.includes('--service-area')) {
  const response=await fetch(origin+'/partners/');
  const html=await response.text();
  assert.equal(response.status,200);
  assert.match(html,/data-vnv-step="1"[\s\S]*name="program"[\s\S]*data-vnv-step="2"[\s\S]*data-vnv-step="3"/);
  assert.match(html,/Currently accepting locations in: Broward, Miami-Dade, Palm Beach\./);
  const csrf=html.match(/name="_token" value="([a-f0-9]+)"/)?.[1];
  const cookie=response.headers.get('set-cookie')?.split(';')[0];
  assert.ok(csrf && cookie,'Partner wizard is missing its session or CSRF token.');
  for (const [city,county] of [['Miami','Miami-Dade'],['Weston','Broward'],['West Palm Beach','Palm Beach']]) {
    const result=await fetch(origin+'/partners/?action=apply',{method:'POST',headers:{Cookie:cookie},
      body:new URLSearchParams({action:'verify_location',_token:csrf,location:city})});
    assert.equal(result.status,200);
    assert.equal((await result.json()).location?.county,county);
  }
  console.log('Partner wizard and the three enabled counties verified without submitting leads.');
}
for (const path of publicPages) {
  const response = await fetch(origin + path, { redirect: 'follow' });
  assert.equal(response.status, 200, `Public route ${path} unavailable`);
  console.log(`${path}: 200`);
}
for (const path of ['/club/.env','/club/src/bootstrap.php']) {
  const response = await fetch(origin + path, {redirect:'manual'});
  assert.equal(response.status,404,`Private path ${path} must not be served`);
}
if (process.argv.includes('--users')) {
  const photo=await fetch(origin+'/club/index.php?view=application-photo&id='+'0'.repeat(32),{redirect:'manual'});
  assert.equal(photo.status,401,'Application photos must require a Waterfront session');
}
