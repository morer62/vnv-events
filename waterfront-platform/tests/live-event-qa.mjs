// Opt-in QA against the existing, not-yet-launched Waterfront club portal.
// Never prints passwords, tokens, member email addresses or full API responses.
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';

const source = await readFile(process.argv[2] || '', 'utf8');
const readSetting = key => source.split(/\r?\n/).map(line => line.match(/^\s*([^=]+?)\s*=\s*(.*)$/))
  .filter(Boolean).find(parts => parts[1] === key)?.[2].trim().replace(/^['"]|['"]$/g,'');
const password = readSetting('WATER_PASSWORD');
const accounts = source.split(/\r?\n/).map(line => line.match(/^\s*WATER_USER_1\s*=\s*(.*)$/))
  .filter(Boolean).map(parts => parts[1].trim().replace(/^['"]|['"]$/g,''));
const email = accounts.find(value => value === 'info@vnvevents.com');
assert.ok(email && password, 'The dedicated QA credentials are unavailable.');
const qaEmail = 'jonny.dev2020+waterfrontqa20261205@gmail.com';
const base = 'https://waterfront.vnvevents.com/club/api.php?action=';
const login = await fetch(base+'login',{method:'POST',headers:{'Content-Type':'application/json'},
  body:JSON.stringify({email,password})});
assert.equal(login.status,200,'Admin QA login failed');
const session = await login.json();
assert.equal(session.user?.role,'admin');
const api = async (action,data,params={}) => fetch(base+encodeURIComponent(action)+'&'+new URLSearchParams(params),{
  method:data===undefined?'GET':'POST',headers:{'X-Waterfront-Session':'Bearer '+session.token,'Content-Type':'application/json'},
  body:data===undefined?undefined:JSON.stringify(data),
});
const checked = async (response,status,label) => {
  const body = await response.json().catch(()=>({}));
  assert.equal(response.status,status,`${label}: HTTP ${response.status}, ${body.message || 'no message'}`);
  return body;
};
const eastern = date => {
  const parts = Object.fromEntries(new Intl.DateTimeFormat('en-US',{timeZone:'America/New_York',
    year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',hourCycle:'h23'})
    .formatToParts(date).map(part=>[part.type,part.value]));
  return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
};
try {
  const operations = await api('operations');
  assert.equal(operations.status,200,'Admin operations unavailable');
  const state = await operations.json();
  const membersResponse = await api('members');
  assert.equal(membersResponse.status,200,'Member review unavailable');
  const members = await membersResponse.json();
  const events = state.experiences || [];
  const qaEvents = events.filter(item => /^QA Waterfront Founding Brunch\b/.test(item.title));
  const qaMembers = (members.members || []).filter(item => /waterfront.*qa|qa.*waterfront/i.test(item.email || item.name || ''));
  console.log(JSON.stringify({totalEvents:events.length,qaEvents:qaEvents.map(item=>({id:item.id,status:item.status})),
    totalMembers:(members.members || []).length,qaMemberCount:qaMembers.length,
    staffCount:(state.staff || []).length,countyControls:!!state.capacities,partnerDirectory:Array.isArray(state.partners)},null,2));
  if (process.argv.includes('--verify-web')) {
    const memberPassword=process.env.WF_QA_MEMBER_PASSWORD || '';
    assert.ok(memberPassword.length>=8,'QA member password missing');
    const webBase='https://waterfront.vnvevents.com/club/index.php';
    const signIn=await fetch(webBase+'?view=login',{redirect:'manual'});
    assert.equal(signIn.status,200,'Member web sign-in page missing');
    let cookie=signIn.headers.get('set-cookie')?.split(';')[0];
    const csrf=(await signIn.text()).match(/name="csrf" value="([a-f0-9]{64})"/)?.[1];
    assert.ok(cookie && csrf,'Member web CSRF/session missing');
    const login=await fetch(webBase+'?view=login',{method:'POST',redirect:'manual',
      headers:{Cookie:cookie,'Content-Type':'application/x-www-form-urlencoded'},
      body:new URLSearchParams({action:'login',csrf,email:qaEmail,password:memberPassword})});
    assert.equal(login.status,303,'Member web sign-in failed');
    cookie=login.headers.get('set-cookie')?.split(';')[0] || cookie;
    for (const view of ['home','experiences','mine']) {
      const response=await fetch(webBase+'?view='+view,{headers:{Cookie:cookie}});
      assert.equal(response.status,200,`Member ${view} unavailable`);
      assert.ok((await response.text()).includes('QA Waterfront Founding Brunch'),`Brunch absent from ${view}`);
    }
    const profile=await fetch(webBase+'?view=profile',{headers:{Cookie:cookie}});
    assert.equal(profile.status,200,'Member profile unavailable');
    const profileHtml=await profile.text();
    const logoutCsrf=profileHtml.match(/name="csrf" value="([a-f0-9]{64})"/)?.[1];
    assert.ok(logoutCsrf,'Member profile CSRF missing');
    const logout=await fetch(webBase+'?view=profile',{method:'POST',redirect:'manual',
      headers:{Cookie:cookie,'Content-Type':'application/x-www-form-urlencoded'},
      body:new URLSearchParams({action:'logout',csrf:logoutCsrf})});
    assert.equal(logout.status,303,'Member web sign-out failed');
    console.log('QA member web: sign-in, Home, Discover, My Events, Profile and sign-out passed.');
  }
  if (process.argv.includes('--run')) {
    const memberPassword=process.env.WF_QA_MEMBER_PASSWORD || '';
    assert.ok(memberPassword.length>=8,'QA password missing');
    assert.equal((members.members || []).length,1,'Live QA mutation requires an otherwise empty pre-launch member base');
    assert.equal(qaMembers.length,1,'Live QA mutation requires exactly one dedicated QA member');
    const qa=qaMembers.find(member=>member.email===qaEmail);
    assert.ok(qa,'Verified QA member is not in administrator review');
    const title='QA Waterfront Founding Brunch · Jan 13';
    assert.ok(!events.some(item=>item.title===title),'QA launch brunch already exists; inspect it before repeating a live run');
    if (state.capacities && !qa.county) await checked(await api('member-county',{member:qa.id,county:'Broward'}),200,'County assignment');
    if (qa.status!=='active') await checked(await api('member-status',{member:qa.id,status:'active'}),200,'QA membership approval');
    console.log('QA member verified and approved. Continuing with private test credentials.');
    const memberLogin=await checked(await fetch(base+'login',{method:'POST',headers:{'Content-Type':'application/json'},
      body:JSON.stringify({email:qaEmail,password:memberPassword})}),200,'Member API sign-in');
    const memberApi=(action,data,params={})=>fetch(base+encodeURIComponent(action)+'&'+new URLSearchParams(params),{
      method:data===undefined?'GET':'POST',headers:{'X-Waterfront-Session':'Bearer '+memberLogin.token,'Content-Type':'application/json'},
      body:data===undefined?undefined:JSON.stringify(data),
    });
    try {
      const brunch={title,description:'QA launch brunch only. No ticket sales, venue booking or admission charge.',category:'solo',
        location:'QA venue — not confirmed',capacity:40,starts:'2027-01-13T10:00',ends:'2027-01-13T13:00',deadline:'2027-01-12T18:00'};
      await checked(await api('new-experience',brunch),200,'Create January QA draft');
      let updated=await checked(await api('operations'),200,'Read January QA draft');
      const event=updated.experiences.find(item=>item.title===title);
      assert.ok(event && event.status==='draft','January QA draft not found');
      console.log('January Wednesday brunch created as a draft.');
      await checked(await api('publish-experience',{experience:event.id}),200,'Publish QA brunch');
      const memberHome=await checked(await memberApi('home'),200,'Member discovers QA brunch');
      assert.ok(memberHome.experiences.some(item=>item.id===event.id),'QA brunch missing from member Discover');
      const rsvp=await checked(await memberApi('reserve',{experience:event.id}),200,'Member RSVP');
      assert.equal(rsvp.status,'confirmed');
      const earlyRoster=await checked(await api('roster',undefined,{experience:event.id}),200,'Admin roster');
      const earlySeat=earlyRoster.attendees.find(item=>item.name==='QA Waterfront Brunch');
      assert.ok(earlySeat,'Confirmed member missing from QA roster');
      await checked(await api('check-in',{experience:event.id,reservation:earlySeat.id}),409,'Early check-in must remain closed');
      console.log('January brunch is discoverable; RSVP confirmed; early check-in correctly blocked.');

      const now=Date.now();
      const start=new Date(now+45*60000), end=new Date(start.getTime()+3*3600000), deadline=new Date(now+20*60000);
      const arrivalTitle='QA Waterfront Arrival Window '+new Date().toISOString().slice(0,16);
      await checked(await api('new-experience',{title:arrivalTitle,description:'Short-lived QA check-in simulation; no charge.',
        category:'solo',location:'QA only',capacity:2,starts:eastern(start),ends:eastern(end),deadline:eastern(deadline)}),200,'Create arrival fixture');
      updated=await checked(await api('operations'),200,'Read arrival fixture');
      const arrival=updated.experiences.find(item=>item.title===arrivalTitle);
      assert.ok(arrival && arrival.status==='draft');
      await checked(await api('publish-experience',{experience:arrival.id}),200,'Publish arrival fixture');
      assert.equal((await checked(await memberApi('reserve',{experience:arrival.id}),200,'Arrival RSVP')).status,'confirmed');
      const roster=await checked(await api('roster',undefined,{experience:arrival.id}),200,'Arrival roster');
      const seat=roster.attendees.find(item=>item.name==='QA Waterfront Brunch');
      assert.ok(seat,'Arrival reservation absent');
      await checked(await api('check-in',{experience:arrival.id,reservation:seat.id}),200,'Arrival check-in');
      await checked(await api('check-in',{experience:arrival.id,reservation:seat.id}),409,'Duplicate arrival must be blocked');
      const recorded=await checked(await api('roster',undefined,{experience:arrival.id}),200,'Recorded arrival');
      assert.ok(recorded.attendees.find(item=>item.id===seat.id)?.checked_in_at,'Check-in timestamp absent');
      await checked(await api('cancel-experience',{experience:arrival.id}),200,'Cancel short-lived fixture');
      await checked(await api('archive-experience',{experience:arrival.id}),200,'Archive short-lived fixture');
      console.log(JSON.stringify({brunchEventId:event.id,brunchStatus:'published QA',arrivalEventId:arrival.id,
        arrivalStatus:'cancelled and archived',checks:'RSVP, roster, early block, arrival, duplicate block'}));
    } finally {
      await checked(await memberApi('logout',{}),200,'Member logout');
    }
  }
} finally {
  const logout = await api('logout',{});
  assert.equal(logout.status,200,'QA session logout failed');
}
