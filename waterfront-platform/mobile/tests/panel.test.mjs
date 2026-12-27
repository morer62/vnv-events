import {test} from 'node:test';
import assert from 'node:assert/strict';
import {panelTabs,panelSource,destination,homeUrl,panelUrl,isPanelMessage} from '../src/panel.mjs';

test('panel bootstrap uses headers only and does not send credentials to third parties', () => {
  const source=panelSource('fixture');
  assert.equal(source.uri,homeUrl);
  assert.equal(source.headers.Authorization,'Bearer fixture');
  assert.equal(source.headers['X-Waterfront-Panel'],'1');
  assert.ok(!source.uri.includes('fixture'));
  assert.equal(destination(homeUrl),'panel');
  assert.equal(destination(panelUrl+'?view=profile#private-connections'),'panel');
  assert.equal(destination('https://tickets.example.org/checkout'),'external');
  assert.equal(destination(panelUrl+'.evil.org?view=home'),'external');
  assert.equal(destination('javascript:alert(1)'),'blocked');
  assert.equal(destination('http://example.org'),'blocked');
  assert.equal(destination('file:///private'),'blocked');
});

test('Android bridge accepts only the exact panel origin on an active panel page', () => {
  const origin = new URL(panelUrl).origin;
  assert.equal(isPanelMessage(origin,homeUrl,'android'),true);
  assert.equal(isPanelMessage(origin+'/',homeUrl,'android'),true);
  assert.equal(isPanelMessage(origin,homeUrl,'ios'),false);
  assert.equal(destination(origin),'external');
  for (const platform of ['android','ios']) {
    assert.ok(isPanelMessage(homeUrl,homeUrl,platform));
    assert.ok(isPanelMessage(panelUrl+'?view=week',homeUrl,platform));
    for (const bad of [null,undefined,origin+'.invalid',origin+':444',origin+'/other',
      origin.replace('https:','http:'),origin+'@evil.invalid',origin+'?view=home',
      panelUrl+'?view=membership-pdf','javascript:alert(1)']) {
      assert.equal(isPanelMessage(bad,homeUrl,platform),false);
    }
    for (const page of [null,origin,origin+'/other','https://example.org',panelUrl+'?view=membership-pdf']) {
      assert.equal(isPanelMessage(homeUrl,page,platform),false);
      assert.equal(isPanelMessage(origin,page,platform),false);
    }
  }
});

test('bottom navigation accepts only authorized panel destinations', () => {
  const links=panelTabs(JSON.stringify({home:'?view=home',profile:'?view=profile',settings:'?view=settings',
    crm:'https://example.org',users:'?view=operations&section=users&redirect=evil'}));
  assert.deepEqual(links.map(t=>t.label),['Home','Profile','Settings']);
  assert.deepEqual(panelTabs('not JSON'),[]);
  assert.deepEqual(panelTabs('{"home":"https://example.org"}'),[]);
  assert.equal(panelTabs('{"home":"?view=home","week":"?view=week"}')[1].label,'This Week');
});

test('member, sponsor and administrator shortcuts remain distinct and cannot be rebound', () => {
  const member = {home:'?view=home',community:'?view=community',connections:'?view=connections',messages:'?view=messages',
    profile:'?view=profile',experiences:'?view=experiences',week:'?view=week'};
  const {week, ...common} = member;
  const sponsor = {...common,'hosted-experiences':'?view=hosted-experiences'};
  const admin = {home:'?view=home',users:'?view=operations&section=users&tab=team','club-chat':'?view=club-chat',
    membership:'?view=operations&section=membership',events:'?view=operations&section=events',
    crm:'?view=operations&section=crm'};
  const labels = data => panelTabs(JSON.stringify(data)).map(t=>t.label);
  assert.deepEqual(labels(member),['Home','Map','Connections','Messages']);
  assert.deepEqual(labels(sponsor),['Home','Map','Connections','Messages']);
  assert.deepEqual(labels(admin),['Overview','Users','Events','Messages']);
  assert.deepEqual(labels({home:member.home,'hosted-experiences':sponsor['hosted-experiences'],profile:member.profile}),['Home','Hosted','Profile']);
  assert.deepEqual(labels({home:member.home,community:member.community,messages:admin['club-chat'],users:admin.users,connections:member.connections}),['Overview','Users']);
  assert.deepEqual(labels({home:member.home,community:'?view=profile#private-connections',profile:'?view=profile#membership-billing'}),['Home']);
  assert.deepEqual(labels({home:member.home,profile:'?view=logout',community:'?view=profile',
    week:admin.users,events:'?view=operations&section=payment-settings',crm:admin.users,
    users:'?view=operations&section=users#other',constructor:'?view=home'}),['Home']);
});
