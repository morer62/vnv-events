import {test} from 'node:test';
import assert from 'node:assert/strict';
import {panelTabs,panelSource,destination,homeUrl,panelUrl} from '../src/panel.mjs';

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

test('bottom navigation accepts only authorized panel destinations', () => {
  const links=panelTabs(JSON.stringify({home:'?view=home',profile:'?view=profile',settings:'?view=settings',
    crm:'https://example.org',users:'?view=operations&section=users&redirect=evil'}));
  assert.deepEqual(links.map(t=>t.label),['Home','Profile & Membership']);
  assert.deepEqual(panelTabs('not JSON'),[]);
  assert.deepEqual(panelTabs('{"home":"https://example.org"}'),[]);
  assert.equal(panelTabs('{"home":"?view=home","week":"?view=week"}')[1].label,'This Week');
});
