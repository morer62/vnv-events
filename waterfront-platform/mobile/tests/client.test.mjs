import { test } from 'node:test';
import assert from 'node:assert/strict';
import { activityFilter, apiUrl, experienceDate, request } from '../src/client.mjs';

test('activity category filter supports multiple selected categories and none', () => {
  const list = [{ category: 'solo' }, { category: 'family' }, { category: 'mom-kids' }];
  assert.deepEqual(activityFilter(list, ['solo', 'mom-kids']), [list[0], list[2]]);
  assert.deepEqual(activityFilter(list, []), []);
});
test('event times render in Eastern Time on any client', () => {
  assert.match(experienceDate(Date.parse('2026-12-04T15:30:00Z') / 1000), /10:30 AM ET/);
});
test('API credentials are sent only as authorization headers', async () => {
  const old = globalThis.fetch;
  globalThis.fetch = async (url, init) => {
    assert.equal(url, apiUrl('mark'));
    assert.equal(init.headers.Authorization, 'Bearer local-fixture-token');
    assert.equal(init.method, 'POST');
    assert.equal(JSON.parse(init.body).checked, true);
    assert.ok(!url.includes('local-fixture-token'));
    return new Response(JSON.stringify({ message: 'Saved.' }), { headers: { 'Content-Type': 'application/json' } });
  };
  try { assert.deepEqual(await request('mark', { token:'local-fixture-token', data:{ checked:true } }), { message:'Saved.' }); }
  finally { globalThis.fetch = old; }
});
