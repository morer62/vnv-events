import { test } from 'node:test';
import assert from 'node:assert/strict';
import { activityFilter, apiUrl, bottomTabsForRole, drawerForRole, easternInput, eventRsvp, experienceDate, navigationLabel, profileDate, profileInitials, request, tabsForRole } from '../src/client.mjs';

test('profile monograms and membership dates respect Unicode and Eastern time', () => {
  assert.equal(profileInitials('Ágata Díaz'),'ÁD');
  assert.equal(profileInitials(''),'WM');
  assert.equal(profileDate(Date.parse('2027-01-02T04:59:59Z') / 1000),'Jan 1, 2027');
});
test('native navigation is scoped to Level 1, Level 4 and Level 5', () => {
  assert.deepEqual(tabsForRole('admin'), ['Home','Experiences','Partners','Members','Check-in','Profile']);
  assert.deepEqual(tabsForRole('staff'), ['Home','Experiences','Check-in','Profile']);
  assert.deepEqual(tabsForRole('member',true), ['Home','Discover','My Events','Memories','Profile']);
  assert.ok(!tabsForRole('staff').includes('Members'));
});
test('drawer and bottom tabs match available screens after approval or expiry', () => {
  assert.deepEqual(bottomTabsForRole('admin'), ['Home','Experiences','Members','Check-in','Profile']);
  assert.deepEqual(bottomTabsForRole('staff'), ['Home','Experiences','Check-in','Profile']);
  assert.deepEqual(bottomTabsForRole('member'), ['Home','Discover','My Events','Profile']);
  assert.deepEqual(bottomTabsForRole('member',false), ['Home','Profile']);
  assert.deepEqual(drawerForRole('member',true,false), [['My club',['Home','Profile']]]);
  assert.deepEqual(tabsForRole('member',true,false), ['Home','Profile']);
  assert.equal(navigationLabel('Profile','member',false,true),'Membership');
  for (const role of ['admin','staff','member']) {
    const enabled = tabsForRole(role,true);
    const allowed = role==='member' ? [...enabled,'Notifications'] : enabled;
    assert.ok(drawerForRole(role,true).flatMap(([,items])=>items).every(item=>allowed.includes(item)));
    assert.ok(bottomTabsForRole(role).every(item=>enabled.includes(item)));
  }
});
test('experience card matches RSVP status and does not offer duplicate booking', () => {
  const event = { method:'free', deadline: 100, starts_at: 200 };
  assert.deepEqual(eventRsvp(event,null,50), {label:'RSVP',canReserve:true});
  assert.deepEqual(eventRsvp(event,{status:'invited'},120), {label:'Accept invitation',canReserve:true});
  assert.deepEqual(eventRsvp(event,{status:'confirmed'},50), {label:'RSVP confirmed'});
  assert.deepEqual(eventRsvp(event,{status:'waitlist'},50), {label:'On the waiting list'});
  assert.deepEqual(eventRsvp(event,{status:'confirmed',checked_in_at:190},205), {label:'Arrival recorded'});
  assert.deepEqual(eventRsvp(event,{status:'cancelled'},50), {label:'RSVP',canReserve:true});
  assert.deepEqual(eventRsvp(event,null,100), {label:'RSVP is closed'});
  const manual = { ...event, method: 'manual' };
  assert.deepEqual(eventRsvp(manual,null,50), {label:'Complimentary tickets are issued by the club team.'});
  assert.deepEqual(eventRsvp(manual,{status:'confirmed',complimentary:1},50), {label:'Complimentary ticket confirmed'});
});

test('activity category filter supports multiple selected categories and none', () => {
  const list = [{ category: 'solo' }, { category: 'family' }, { category: 'mom-kids' }];
  assert.deepEqual(activityFilter(list, ['solo', 'mom-kids']), [list[0], list[2]]);
  assert.deepEqual(activityFilter(list, []), []);
});
test('event times render in Eastern Time on any client', () => {
  assert.match(experienceDate(Date.parse('2026-12-04T15:30:00Z') / 1000), /10:30 AM ET/);
});
test('event edit fields preserve Eastern local time', () => {
  assert.equal(easternInput(Date.parse('2026-12-05T18:30:00Z') / 1000), '2026-12-05T13:30');
});
test('API credentials are sent only as authorization headers', async () => {
  const old = globalThis.fetch;
  globalThis.fetch = async (url, init) => {
    assert.equal(url, apiUrl('mark'));
    assert.equal(init.headers.Authorization, 'Bearer local-fixture-token');
    assert.equal(init.headers['X-Waterfront-Session'], 'Bearer local-fixture-token');
    assert.equal(init.method, 'POST');
    assert.equal(JSON.parse(init.body).checked, true);
    assert.ok(!url.includes('local-fixture-token'));
    return new Response(JSON.stringify({ message: 'Saved.' }), { headers: { 'Content-Type': 'application/json' } });
  };
  try { assert.deepEqual(await request('mark', { token:'local-fixture-token', data:{ checked:true } }), { message:'Saved.' }); }
  finally { globalThis.fetch = old; }
});
test('private photo uploads use multipart without exposing credentials or guessing a boundary', async () => {
  const old = globalThis.fetch;
  const form = new FormData();
  form.append('photo', new Blob(['local test data']), 'fixture.jpg');
  globalThis.fetch = async (url, init) => {
    assert.equal(url, apiUrl('photo-upload'));
    assert.equal(init.headers.Authorization, 'Bearer fixture-token');
    assert.equal(init.headers['X-Waterfront-Session'], 'Bearer fixture-token');
    assert.ok(!Object.hasOwn(init.headers,'Content-Type'));
    assert.equal(init.body,form);
    return new Response(JSON.stringify({ message:'Pending review.' }),{headers:{'Content-Type':'application/json'}});
  };
  try { assert.deepEqual(await request('photo-upload',{token:'fixture-token',form}),{message:'Pending review.'}); }
  finally { globalThis.fetch = old; }
});
test('gallery IDs are URL-encoded without query injection', () => {
  const url = new URL(apiUrl('gallery',{experience:'test&action=other'}));
  assert.equal(url.searchParams.getAll('action').length,1);
  assert.equal(url.searchParams.get('experience'),'test&action=other');
});
