// Disposable loopback backend for Android emulator visual QA. Never points at production.
import assert from 'node:assert/strict';
import { execFileSync, spawn } from 'node:child_process';
import { mkdtemp, readFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const port = 8098;
const origin = `http://127.0.0.1:${port}`;
const dir = await mkdtemp(join(tmpdir(), 'waterfront-native-qa-'));
const env = { ...process.env, WATERFRONT_ENV:'local', WATERFRONT_URL:origin,
  WATERFRONT_DSN:'sqlite:' + join(dir,'native.sqlite'), WATERFRONT_CAPTURE_DIR:dir };
execFileSync('php', ['bin/club.php','migrate'], { env, windowsHide:true });
const server = spawn('php', ['-S',`127.0.0.1:${port}`,'-t','public'], { env, windowsHide:true, stdio:'ignore' });
const password = 'WaterfrontQA2026';
const email = 'admin-native@example.test';
async function post(action, data, token) {
  const headers = { 'Content-Type':'application/json' };
  if (token) headers.Authorization = `Bearer ${token}`;
  return fetch(`${origin}/api.php?action=${action}`, { method:'POST', headers, body:JSON.stringify(data) });
}
try {
  for (let i=0; i<30; i++) {
    try { if ((await fetch(origin)).ok) break; } catch { await new Promise(resolve => setTimeout(resolve,100)); }
  }
  assert.equal((await post('signup',{email,name:'Visual QA Admin',password,county:'Broward',adult_terms:true})).status,200);
  const mail = JSON.parse((await readFile(join(dir,'mail.jsonl'),'utf8')).trim());
  assert.equal((await post('verify',{token:new URL(mail.url).searchParams.get('token')})).status,200);
  execFileSync('php',['bin/club.php','grant','admin',email],{env,windowsHide:true});
  console.log(`Native local QA ready on port ${port}. Disposable login: ${email} / ${password}`);
  await new Promise(resolve => { process.once('SIGINT',resolve); process.once('SIGTERM',resolve); });
} finally { server.kill(); }
